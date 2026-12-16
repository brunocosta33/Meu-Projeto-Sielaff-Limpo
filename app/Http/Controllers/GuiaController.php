<?php

namespace App\Http\Controllers;

use App\Models\ConsumoPeca;
use App\Models\Guia;
use App\Models\GuiaFicheiro;
use App\Models\Item;
use App\Models\Store;
use App\Models\User;
use App\Services\GuiasConsumos;
use App\Services\SaidasDeStockExcel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Guias e consumos: cada técnico tem uma guia aberta (o PDF da guia e o Excel "Saída de stock").
 * O escritório cria as guias e vê todas; o técnico vê as dele e pode acrescentar ou corrigir peças na aberta.
 */
class GuiaController extends Controller
{
    private function gere(): bool
    {
        $user = auth()->user();

        return $user && ($user->hasRole('admin') || $user->hasRole('administrator') || $user->hasRole('administrador'));
    }

    private function podeVer(Guia $guia): void
    {
        abort_unless($this->gere() || (int) $guia->user_id === (int) auth()->id(), 403);
    }

    public function index()
    {
        // O técnico vai direto à guia aberta dele (as anteriores estão no fim dessa página)
        if (!$this->gere() && ($aberta = Guia::abertaDe(auth()->id()))) {
            return redirect()->route('backoffice.guias.show', $aberta);
        }

        $query = Guia::with(['tecnico', 'ficheiros'])->withCount('consumos')
            ->orderByRaw('fechada_em IS NOT NULL')->orderByDesc('id');

        if (!$this->gere()) {
            $query->where('user_id', auth()->id());
        }

        $guias = $query->get();

        return view('backoffice.guias.index', [
            'gere' => $this->gere(),
            'porTecnico' => $guias->groupBy('user_id')
                ->sortBy(fn ($g) => mb_strtolower($g->first()->tecnico->name ?? '')),
            'tecnicos' => $this->gere()
                ? User::whereNull('deleted_at')->whereHas('roles', fn ($q) => $q->where('name', 'user'))->orderBy('name')->get(['id', 'name'])
                : collect(),
            'semGuia' => $this->gere() ? $this->consumosSemGuia() : collect(),
        ]);
    }

    /** As peças gastas que ainda não estão em nenhuma guia (o técnico não tinha guia aberta). */
    private function consumosSemGuia()
    {
        return ConsumoPeca::whereNull('guia_id')
            ->with(['pedido.store', 'pedido.assignedTechnician', 'loja'])
            ->get()
            ->filter(fn ($c) => $c->data || !$c->technical_request_id || $c->pedido?->estado === 'concluido')
            ->values();
    }

    public function store(Request $request)
    {
        abort_unless($this->gere(), 403);

        $dados = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'codigo' => ['required', 'string', 'max:60'],
            'viatura' => ['nullable', 'string', 'max:30'],
            'observacoes' => ['nullable', 'string', 'max:1000'],
            'pdfs' => ['required', 'array', 'max:10'],
            'pdfs.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:32768'],
        ], [
            'pdfs.required' => __('Junte o PDF da guia.'),
            'pdfs.*.mimes' => __('A guia tem de ser um PDF (ou uma fotografia).'),
            'codigo.required' => __('Escreva o código da guia.'),
        ]);

        $guia = GuiasConsumos::abrirGuia(
            collect($dados)->only(['user_id', 'codigo', 'viatura', 'observacoes'])->all(),
            $request->file('pdfs', [])
        );

        flash(__('Guia :codigo criada para :tecnico. A guia anterior fechou e o Excel dela ficou gravado.', [
            'codigo' => $guia->codigo,
            'tecnico' => $guia->tecnico->name ?? '',
        ]))->success();

        return redirect()->route('backoffice.guias.show', $guia);
    }

    public function show(Guia $guia)
    {
        $this->podeVer($guia);
        $guia->load(['tecnico', 'ficheiros']);
        $podeMexer = $guia->isAberta() && ($this->gere() || (int) $guia->user_id === (int) auth()->id());

        return view('backoffice.guias.show', [
            'guia' => $guia,
            'linhas' => SaidasDeStockExcel::linhas($guia),
            'gere' => $this->gere(),
            'podeMexer' => $podeMexer,
            'lojas' => $podeMexer ? Store::orderBy('codigo_loja')->get(['id', 'codigo_loja', 'nome_loja', 'cidade']) : collect(),
            'outras' => Guia::where('user_id', $guia->user_id)->where('id', '!=', $guia->id)->orderByDesc('id')->get(),
        ]);
    }

    /** A folha "Saída de stock" sozinha, para mostrar à fiscalização no telemóvel. */
    public function folha(Guia $guia)
    {
        $this->podeVer($guia);
        $guia->load(['tecnico', 'ficheiros']);

        return view('backoffice.guias.folha', [
            'guia' => $guia,
            'linhas' => SaidasDeStockExcel::linhas($guia),
        ]);
    }

    /** Corrigir o código, a viatura ou as observações (só na guia aberta). */
    public function update(Request $request, Guia $guia)
    {
        abort_unless($this->gere() && $guia->isAberta(), 403);

        $guia->update($request->validate([
            'codigo' => ['required', 'string', 'max:60'],
            'viatura' => ['nullable', 'string', 'max:30'],
            'observacoes' => ['nullable', 'string', 'max:1000'],
        ]));
        flash(__('Guia atualizada.'))->success();

        return back();
    }

    public function addFiles(Request $request, Guia $guia)
    {
        abort_unless($this->gere(), 403);

        $request->validate([
            'pdfs' => ['required', 'array', 'max:10'],
            'pdfs.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:32768'],
        ], ['pdfs.*.mimes' => __('A guia tem de ser um PDF (ou uma fotografia).')]);

        foreach ($request->file('pdfs', []) as $pdf) {
            GuiasConsumos::guardarFicheiro($guia, $pdf);
        }
        flash(__('Ficheiro junto à guia.'))->success();

        return back();
    }

    public function file(GuiaFicheiro $ficheiro)
    {
        $this->podeVer($ficheiro->guia);
        abort_unless(Storage::disk(GuiasConsumos::DISCO)->exists($ficheiro->path), 404);

        return Storage::disk(GuiasConsumos::DISCO)->response($ficheiro->path, $ficheiro->nome);
    }

    public function deleteFile(GuiaFicheiro $ficheiro)
    {
        abort_unless($this->gere(), 403);
        Storage::disk(GuiasConsumos::DISCO)->delete($ficheiro->path);
        $ficheiro->delete();
        flash(__('Ficheiro removido da guia.'))->success();

        return back();
    }

    /** O Excel: o gravado quando a guia fechou; o da guia aberta faz-se agora, com as peças até este momento. */
    public function excel(Guia $guia)
    {
        $this->podeVer($guia);

        if (!$guia->isAberta() && $guia->excel_path && Storage::disk(GuiasConsumos::DISCO)->exists($guia->excel_path)) {
            return Storage::disk(GuiasConsumos::DISCO)->download($guia->excel_path, $guia->nomeFicheiroExcel());
        }

        return response(SaidasDeStockExcel::gerar($guia), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . addcslashes($guia->nomeFicheiroExcel(), '"') . '"; filename*=UTF-8\'\'' . rawurlencode($guia->nomeFicheiroExcel()),
        ]);
    }

    /** Uma peça posta à mão na guia (gasta fora de um pedido). */
    public function addLine(Request $request, Guia $guia)
    {
        abort_unless($guia->isAberta() && ($this->gere() || (int) $guia->user_id === (int) auth()->id()), 403);

        $dados = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'quantidade' => ['required', 'numeric', 'min:0.01', 'max:99999'],
            'store_id' => ['required', 'exists:stores,id'],
            'data' => ['required', 'date'],
        ], [
            'item_id.required' => __('Escolha a peça no catálogo.'),
            'store_id.required' => __('Escolha a loja.'),
        ]);
        $item = Item::findOrFail($dados['item_id']);

        ConsumoPeca::create([
            'guia_id' => $guia->id,
            'item_id' => $item->id,
            'referencia' => (string) $item->reference,
            'descricao' => (string) $item->name,
            'quantidade' => $dados['quantidade'],
            'user_id' => $guia->user_id,
            'store_id' => $dados['store_id'],
            'data' => $dados['data'],
            'created_by' => auth()->id(),
            'updated_by' => auth()->id(),
        ]);
        $aviso = \App\Services\StockConsumos::$aviso;
        $aviso ? flash($aviso)->warning()->important() : flash(__('Peça acrescentada à guia.'))->success();

        return back();
    }
}
