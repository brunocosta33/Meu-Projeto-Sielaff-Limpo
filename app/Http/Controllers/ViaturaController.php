<?php

namespace App\Http\Controllers;

use App\Models\HrStaff;
use App\Models\User;
use App\Models\Viatura;
use App\Models\ViaturaRegisto;
use App\Support\PdfFotografias;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Viaturas (escritório): as viaturas dos técnicos e, para cada mês, o registo de cada uma —
 * os quilómetros totais, a checklist, alguma anomalia e as fotografias — com o PDF de cada registo e o do mês.
 */
class ViaturaController extends Controller
{
    public const DISCO = 'local';

    private function gere(): bool
    {
        $user = auth()->user();

        return $user && ($user->hasRole('admin') || $user->hasRole('administrator') || $user->hasRole('administrador'));
    }

    private function mesPedido(Request $request): Carbon
    {
        return $request->filled('mes') && preg_match('/^\d{4}-\d{2}$/', (string) $request->mes)
            ? Carbon::createFromFormat('Y-m-d', $request->mes . '-01')->startOfMonth()
            : now()->startOfMonth();
    }

    public function index(Request $request)
    {
        abort_unless($this->gere(), 403);
        $mes = $this->mesPedido($request);

        $viaturas = Viatura::with('tecnico')->orderByDesc('ativa')->orderBy('matricula')->get();
        $registos = ViaturaRegisto::with(['fotos', 'tecnico'])->whereDate('mes', $mes->toDateString())->get()->keyBy('viatura_id');
        // O registo anterior de cada viatura, para os quilómetros feitos no mês
        $anteriores = ViaturaRegisto::whereDate('mes', '<', $mes->toDateString())->orderByDesc('mes')->get()->unique('viatura_id')->keyBy('viatura_id');

        return view('backoffice.viaturas.index', [
            'mes' => $mes,
            'viaturas' => $viaturas,
            'registos' => $registos,
            'anteriores' => $anteriores,
            'pessoas' => $this->pessoas($viaturas),
        ]);
    }

    /**
     * A quem se pode atribuir uma viatura: os técnicos e os outros colaboradores (Recursos Humanos > Colaboradores),
     * e quem já tem uma viatura atribuída (para não se perder ao editar).
     */
    private function pessoas($viaturas): array
    {
        $tecnicos = User::whereNull('deleted_at')->whereHas('roles', fn ($q) => $q->where('name', 'user'))->orderBy('name')->get(['id', 'name'])
            ->map(fn ($u) => (object) ['id' => $u->id, 'name' => $u->name, 'funcao' => null]);
        $colaboradores = HrStaff::with('user')->where('ativo', true)->get()
            ->filter(fn ($s) => $s->user && !$tecnicos->contains('id', $s->user_id))
            ->map(fn ($s) => (object) ['id' => $s->user_id, 'name' => $s->user->name, 'funcao' => $s->funcao_label])
            ->unique('id');
        $listados = $tecnicos->pluck('id')->merge($colaboradores->pluck('id'));
        $outros = User::withTrashed()->whereIn('id', $viaturas->pluck('user_id')->filter())->whereNotIn('id', $listados)->get(['id', 'name'])
            ->map(fn ($u) => (object) ['id' => $u->id, 'name' => $u->name, 'funcao' => null]);

        return ['Técnicos' => $tecnicos, 'Colaboradores' => $colaboradores->concat($outros)->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values()];
    }

    public function store(Request $request)
    {
        abort_unless($this->gere(), 403);
        $viatura = Viatura::create($this->dadosViatura($request));
        flash(__('Viatura :matricula registada.', ['matricula' => $viatura->matricula]))->success();

        return back();
    }

    public function update(Request $request, Viatura $viatura)
    {
        abort_unless($this->gere(), 403);
        $viatura->update($this->dadosViatura($request, $viatura));
        flash(__('Viatura :matricula atualizada.', ['matricula' => $viatura->matricula]))->success();

        return back();
    }

    private function dadosViatura(Request $request, ?Viatura $viatura = null): array
    {
        $request->merge(['matricula' => mb_strtoupper(trim((string) $request->matricula))]);
        $dados = $request->validate([
            'matricula' => ['required', 'string', 'max:20', Rule::unique('viaturas', 'matricula')->ignore($viatura?->id)],
            'modelo' => ['nullable', 'string', 'max:100'],
            'user_id' => ['nullable', 'exists:users,id'],
            'ativa' => ['nullable', 'boolean'],
            'observacoes' => ['nullable', 'string', 'max:1000'],
        ], ['matricula.unique' => __('Já existe uma viatura com essa matrícula.')]);
        $dados['ativa'] = $request->boolean('ativa', true);

        return $dados;
    }

    /** Todos os registos de uma viatura, mês a mês. */
    public function historico(Viatura $viatura)
    {
        abort_unless($this->gere() || (int) $viatura->user_id === (int) auth()->id(), 403);
        $registos = $viatura->registos()->with(['fotos', 'tecnico'])->get();

        return view('backoffice.viaturas.historico', [
            'viatura' => $viatura->load('tecnico'),
            'registos' => $registos,
            'gere' => $this->gere(),
        ]);
    }

    /** O PDF de um registo (o técnico também pode tirar o dele). */
    public function pdf(ViaturaRegisto $registo)
    {
        $registo->load(['viatura', 'fotos', 'tecnico']);
        abort_unless($this->gere() || (int) $registo->viatura->user_id === (int) auth()->id(), 403);
        @ini_set('memory_limit', '512M');
        @set_time_limit(180);

        $pdf = PdfFotografias::gerarSeccoes([$this->seccao($registo)], $this->logo(), __('Página :n de :total'));
        $nome = Str::slug('viatura ' . $registo->viatura->matricula . ' ' . $registo->mes->format('Y-m')) . '.pdf';

        return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="' . $nome . '"']);
    }

    /** O PDF do mês: uma página (ou mais, com as fotografias) por viatura com registo. */
    public function pdfMes(Request $request)
    {
        abort_unless($this->gere(), 403);
        $mes = $this->mesPedido($request);
        @ini_set('memory_limit', '1024M');
        @set_time_limit(300);

        $registos = ViaturaRegisto::with(['viatura', 'fotos', 'tecnico'])->whereDate('mes', $mes->toDateString())->get()
            ->sortBy(fn ($r) => $r->viatura->matricula);
        if ($registos->isEmpty()) {
            flash(__('Ainda não há registos neste mês.'))->warning();

            return back();
        }

        $pdf = PdfFotografias::gerarSeccoes($registos->map(fn ($r) => $this->seccao($r))->values()->all(), $this->logo(), __('Página :n de :total'));

        return response($pdf, 200, ['Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="viaturas-' . $mes->format('Y-m') . '.pdf"']);
    }

    /** Uma secção do PDF: a viatura e o mês, quem registou, os quilómetros, a checklist e as fotografias. */
    private function seccao(ViaturaRegisto $registo): array
    {
        $viatura = $registo->viatura;
        $anterior = $viatura->registoAntesDe($registo->mes);
        $mesNome = Str::ucfirst($registo->mes->translatedFormat('F Y'));
        $km = number_format($registo->km, 0, ',', ' ') . ' km'
            . ($anterior ? ' (' . __('+:n km neste mês', ['n' => number_format($registo->km - $anterior->km, 0, ',', ' ')]) . ')' : '');

        $linhas = [
            trim($viatura->matricula . ($viatura->modelo ? ' · ' . $viatura->modelo : '')),
            __('Registado por :nome em :data', ['nome' => $registo->tecnico->name ?? '—', 'data' => $registo->updated_at->format('d/m/Y H:i')]),
            __('Quilómetros totais') . ': ' . $km,
        ];
        foreach (ViaturaRegisto::PONTOS as $ponto => [$nome]) {
            if ($registo->pontoOk($ponto)) {
                $linhas[] = __($nome) . ': OK';
            }
        }
        $avisos = [];
        foreach ($registo->problemas() as $problema) {
            $avisos[] = __('Com problema') . ' — ' . $problema;
        }
        if (filled($registo->anomalia)) {
            $avisos[] = __('Anomalia') . ': ' . $registo->anomalia;
        }

        $imagens = [];
        if ($registo->foto_km_path && Storage::disk(self::DISCO)->exists($registo->foto_km_path)) {
            $imagens[] = PdfFotografias::imagem(Storage::disk(self::DISCO)->path($registo->foto_km_path));
        }
        foreach ($registo->fotos as $foto) {
            if (Storage::disk(self::DISCO)->exists($foto->path)) {
                $imagens[] = PdfFotografias::imagem(Storage::disk(self::DISCO)->path($foto->path));
            }
        }

        return [
            'titulo' => __('Viatura') . ' ' . $viatura->matricula . ' — ' . $mesNome,
            'linhas' => $linhas,
            'topo' => __('Viatura') . ' ' . $viatura->matricula . ' · ' . $mesNome,
            'imagens' => array_values(array_filter($imagens)),
            'avisos' => $avisos,
        ];
    }

    private function logo(): ?array
    {
        $logo = \App\Models\Base::logo();

        return $logo && $logo->url && $logo->file
            ? PdfFotografias::imagem(public_path(ltrim($logo->url, '/') . $logo->file), 600)
            : null;
    }
}
