<?php

namespace App\Http\Controllers;

use App\Models\Viatura;
use App\Models\ViaturaFoto;
use App\Models\ViaturaRegisto;
use App\Support\Miniatura;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * "A Minha Viatura" (técnico, no telemóvel): uma vez por mês, os quilómetros totais e a checklist
 * (pneus, danos exteriores, luzes, avisos no painel), com fotografias e alguma anomalia a reportar.
 */
class MinhaViaturaController extends Controller
{
    private const DISCO = ViaturaController::DISCO;

    private function gere(): bool
    {
        $user = auth()->user();

        return $user && ($user->hasRole('admin') || $user->hasRole('administrator') || $user->hasRole('administrador'));
    }

    private function podeNaViatura(Viatura $viatura): bool
    {
        return $this->gere() || (int) $viatura->user_id === (int) auth()->id();
    }

    public function index()
    {
        $mes = now()->startOfMonth();
        $viaturas = Viatura::doTecnico(auth()->id());

        return view('backoffice.viaturas.minha', [
            'mes' => $mes,
            'viaturas' => $viaturas->map(fn ($v) => (object) [
                'viatura' => $v,
                'registo' => $v->registoDe($mes)?->load('fotos'),
                'anterior' => $v->registoAntesDe($mes),
                'historico' => $v->registos()->limit(6)->get(),
            ]),
        ]);
    }

    /** Gravar (ou corrigir) o registo deste mês. */
    public function store(Request $request, Viatura $viatura)
    {
        abort_unless($this->podeNaViatura($viatura), 403);
        $mes = now()->startOfMonth();
        $regraFoto = ['file', 'mimes:jpg,jpeg,png,webp,heic,heif', 'max:20480'];

        $dados = $request->validate([
            'km' => ['required', 'integer', 'min:0', 'max:9999999'],
            'checklist' => ['nullable', 'array'],
            'checklist.*.ok' => ['nullable', 'in:0,1'],
            'checklist.*.nota' => ['nullable', 'string', 'max:500'],
            'anomalia' => ['nullable', 'string', 'max:2000'],
            'foto_km' => array_merge(['nullable'], $regraFoto),
            'fotos' => ['nullable', 'array'],
            'fotos.*' => ['array', 'max:6'],
            'fotos.*.*' => $regraFoto,
        ], [
            'km.required' => __('Escreva os quilómetros totais da viatura.'),
            'foto_km.mimes' => __('A fotografia tem de ser uma imagem.'),
            'fotos.*.*.mimes' => __('A fotografia tem de ser uma imagem.'),
        ]);

        $anterior = $viatura->registoAntesDe($mes);
        if ($anterior && (int) $dados['km'] < $anterior->km) {
            throw ValidationException::withMessages(['km' => __('Os quilómetros não podem ser menos do que no último registo (:km km).', [
                'km' => number_format($anterior->km, 0, ',', ' '),
            ])]);
        }

        $checklist = [];
        foreach (array_keys(ViaturaRegisto::PONTOS) as $ponto) {
            $ok = ($dados['checklist'][$ponto]['ok'] ?? '1') !== '0';
            $checklist[$ponto] = ['ok' => $ok, 'nota' => $ok ? null : (trim((string) ($dados['checklist'][$ponto]['nota'] ?? '')) ?: null)];
        }

        $registo = ViaturaRegisto::firstOrNew(['viatura_id' => $viatura->id, 'mes' => $mes->toDateString()]);
        $registo->fill([
            'km' => (int) $dados['km'],
            'checklist' => $checklist,
            'anomalia' => trim((string) ($dados['anomalia'] ?? '')) ?: null,
            'user_id' => $registo->user_id && $this->gere() ? $registo->user_id : auth()->id(),
        ]);

        if ($request->hasFile('foto_km')) {
            Storage::disk(self::DISCO)->delete(array_filter([$registo->foto_km_path, $registo->foto_km_thumb]));
            [$caminho, $mini] = $this->guardarFoto($request->file('foto_km'));
            $registo->foto_km_path = $caminho;
            $registo->foto_km_thumb = $mini;
        }
        $registo->save();

        foreach ((array) $request->file('fotos', []) as $ponto => $ficheiros) {
            if (!array_key_exists($ponto, ViaturaRegisto::PONTOS) && $ponto !== 'anomalia') {
                continue;
            }
            foreach ((array) $ficheiros as $ficheiro) {
                [$caminho, $mini] = $this->guardarFoto($ficheiro);
                $registo->fotos()->create(['ponto' => $ponto, 'path' => $caminho, 'thumb_path' => $mini, 'nome' => $ficheiro->getClientOriginalName()]);
            }
        }

        flash(__('Registo de :mes gravado. Obrigado!', ['mes' => Str::ucfirst($mes->translatedFormat('F'))]))->success();

        return back();
    }

    /** Tirar uma fotografia do registo (só no mês do registo, ou pelo escritório). */
    public function apagarFoto(ViaturaFoto $foto)
    {
        $registo = $foto->registo->load('viatura');
        abort_unless($this->gere() || ((int) $registo->viatura->user_id === (int) auth()->id() && $registo->mes->isSameMonth(now())), 403);
        Storage::disk(self::DISCO)->delete(array_filter([$foto->path, $foto->thumb_path]));
        $foto->delete();
        flash(__('Fotografia retirada.'))->success();

        return back();
    }

    /** Abrir uma fotografia (com ?mini=1, a miniatura). */
    public function foto(Request $request, ViaturaFoto $foto)
    {
        $foto->load('registo.viatura');
        abort_unless($this->podeNaViatura($foto->registo->viatura), 403);

        return $this->servir($request->boolean('mini') && $foto->thumb_path ? $foto->thumb_path : $foto->path, $foto->nome);
    }

    public function fotoKm(Request $request, ViaturaRegisto $registo)
    {
        $registo->load('viatura');
        abort_unless($this->podeNaViatura($registo->viatura) && $registo->foto_km_path, 403);

        return $this->servir($request->boolean('mini') && $registo->foto_km_thumb ? $registo->foto_km_thumb : $registo->foto_km_path, 'conta-quilometros.jpg');
    }

    private function servir(string $caminho, string $nome)
    {
        abort_unless(Storage::disk(self::DISCO)->exists($caminho), 404);

        return Storage::disk(self::DISCO)->response($caminho, $nome, ['Cache-Control' => 'private, max-age=86400']);
    }

    private function guardarFoto(UploadedFile $ficheiro): array
    {
        $caminho = $ficheiro->storeAs('viaturas', Str::random(40) . '.' . strtolower($ficheiro->getClientOriginalExtension() ?: 'jpg'), self::DISCO);

        return [$caminho, Miniatura::criar($caminho, 'viaturas/miniaturas', 320, self::DISCO)];
    }
}
