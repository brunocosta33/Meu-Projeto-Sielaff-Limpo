<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Support\ModelosNasObservacoes;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Catálogo de Peças: consultar código, nome, descrição, fotografia e modelos compatíveis.
 * Serve no computador e no telemóvel. Os técnicos só consultam; quem gere o stock
 * vê também "Editar" (abre a ficha da peça e, ao gravar, volta à mesma pesquisa),
 * pode marcar modelos em várias peças de uma vez e rever os modelos escritos nas observações.
 */
class PartCatalogController extends Controller
{
    private const POR_PAGINA = 30;

    public function index(Request $request)
    {
        $podeEditar = $this->podeEditar($request);
        $filtros = $this->filtros($request->query(), $podeEditar);

        $itens = $this->consulta($filtros)
            ->paginate(self::POR_PAGINA)
            ->appends($request->except(['parcial', 'page']));

        $dados = $filtros + compact('itens', 'podeEditar') + [
            'voltar' => route('backoffice.parts.index', array_filter([
                'q' => $filtros['texto'],
                'modelo' => $filtros['modelo'],
                'sem_foto' => $filtros['semFoto'] ? 1 : null,
            ])),
        ];

        // Pesquisa enquanto escreve / "Ver mais peças": só a lista
        if ($request->boolean('parcial')) {
            return view('backoffice.parts.partials.lista', $dados);
        }

        return view('backoffice.parts.index', $dados + [
            'semFotoTotal' => $podeEditar ? Item::where('is_active', true)->whereNull('imagem_path')->count() : 0,
            'semModeloTotal' => $podeEditar ? Item::where('is_active', true)->whereNull('modelos')->count() : 0,
        ]);
    }

    /** Acrescentar ou retirar um modelo a várias peças (as escolhidas, ou todas as da pesquisa). */
    public function marcarModelo(Request $request)
    {
        abort_unless($this->podeEditar($request), 403);

        $dados = $request->validate([
            'acao' => ['required', Rule::in(['acrescentar', 'retirar'])],
            'modelo' => ['required', Rule::in(array_keys(Item::MODELOS))],
            'todas' => ['nullable', 'boolean'],
            'ids' => ['required_without:todas', 'array'],
            'ids.*' => ['integer'],
        ]);

        $itens = $request->boolean('todas')
            ? $this->consulta($this->filtros((array) $request->input('filtro', []), true))->get()
            : Item::whereIn('id', $dados['ids'])->get();

        $mudadas = 0;
        foreach ($itens as $item) {
            $atuais = Item::limparModelos($item->modelos) ?? [];
            $novos = $dados['acao'] === 'acrescentar'
                ? Item::limparModelos(array_merge($atuais, [$dados['modelo']]))
                : Item::limparModelos(array_diff($atuais, [$dados['modelo']]));
            if ($novos !== (Item::limparModelos($atuais))) {
                $item->update(['modelos' => $novos]);
                $mudadas++;
            }
        }

        $nome = Item::MODELOS[$dados['modelo']][0];
        $mensagem = $dados['acao'] === 'acrescentar'
            ? __(':n peças marcadas como compatíveis com :modelo.', ['n' => $mudadas, 'modelo' => $nome])
            : __(':modelo retirado de :n peças.', ['n' => $mudadas, 'modelo' => $nome]);

        return response()->json([
            'ok' => true,
            'mudadas' => $mudadas,
            'mensagem' => $mensagem,
            'semModelo' => Item::where('is_active', true)->whereNull('modelos')->count(),
        ]);
    }

    /** As peças ainda sem modelos em que o nome ou a descrição fala de um modelo, para confirmar. */
    public function sugestoes(Request $request)
    {
        abort_unless($this->podeEditar($request), 403);

        $sugestoes = Item::query()
            ->whereNull('modelos')
            ->orderBy('reference')
            ->get(['id', 'reference', 'name', 'description', 'is_active'])
            ->map(function (Item $item) {
                $item->sugeridos = ModelosNasObservacoes::detetar($item->name . "\n" . $item->description);

                return $item;
            })
            ->filter(fn (Item $item) => $item->sugeridos !== [])
            ->values();

        return view('backoffice.parts.sugestoes', compact('sugestoes'));
    }

    /** Grava os modelos confirmados na página de sugestões. Vem num só campo (JSON: {id: [modelos]}). */
    public function aplicarSugestoes(Request $request)
    {
        abort_unless($this->podeEditar($request), 403);

        $escolhas = json_decode((string) $request->input('escolhas'), true);
        abort_unless(is_array($escolhas), 422);

        $mudadas = 0;
        foreach (Item::whereIn('id', array_map('intval', array_keys($escolhas)))->whereNull('modelos')->get() as $item) {
            $modelos = Item::limparModelos($escolhas[$item->id] ?? []);
            if ($modelos) {
                $item->update(['modelos' => $modelos]);
                $mudadas++;
            }
        }

        flash(__('Modelos gravados em :n peças.', ['n' => $mudadas]))->success();

        return redirect()->route('backoffice.parts.sugestoes');
    }

    private function podeEditar(Request $request): bool
    {
        return !$request->user()->hasRole('user');
    }

    /** Os filtros da lista (q, modelo, sem_foto), a partir do endereço ou do pedido de marcar. */
    private function filtros(array $entrada, bool $podeEditar): array
    {
        $modelo = (string) ($entrada['modelo'] ?? '');
        if (!isset(Item::MODELOS[$modelo]) && !($modelo === 'sem' && $podeEditar)) {
            $modelo = '';
        }

        return [
            'texto' => trim((string) ($entrada['q'] ?? '')),
            'modelo' => $modelo,
            'semFoto' => $podeEditar && filter_var($entrada['sem_foto'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ];
    }

    private function consulta(array $filtros)
    {
        return Item::query()
            ->where('is_active', true)
            ->when($filtros['semFoto'], fn ($q) => $q->whereNull('imagem_path'))
            ->doModelo($filtros['modelo'] ?: null)
            ->pesquisa($filtros['texto'])
            ->orderBy('reference');
    }
}
