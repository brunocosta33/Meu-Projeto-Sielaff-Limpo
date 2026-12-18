<?php

namespace App\Http\Controllers;

use App\Models\HrStaff;
use App\Models\Store;
use App\Models\StoreMaintenance;
use App\Exports\StoreMaintenancesExport;
use App\Models\StoreMaintenanceFile;
use App\Models\StoreMaintenanceRecord;
use App\Models\TechnicalRequest;
use App\Models\User;
use App\Services\MaintenanceSync;
use App\Support\PdfFotografias;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use ZipArchive;

class StoreMaintenanceController extends Controller
{
    // Folhas de obra ficam no disco privado (só abrem com sessão iniciada)
    private const DISK = 'local';

    public function index(Request $request)
    {
        $year = (int) ($request->input('ano') ?: now()->year);
        $states = config('maintenance.states');

        $rows = $this->linhasDoAno($year);

        $temLojas = $rows->isNotEmpty();

        // Cada barra de contagens (estados, clientes, zonas, meses) mostra o que dão os outros
        // filtros escolhidos: ao escolher a Sonae, os estados, as zonas e os meses passam a ser só os da Sonae
        $semEste = fn (string $filtro) => $this->filtrar($rows, new Request($request->except($filtro)));

        // Quantas em cada mês, para a barra dos meses (com as dos contratos que começam no ano a seguir, no mês delas)
        $semMes = $semEste('mes');
        $meses = $semMes
            ->filter(fn ($r) => $r->due && ($r->status !== 'contrato_futuro' || $r->proximoAno))
            ->countBy(fn ($r) => (int) $r->due->month);
        // "Sem data neste ano": por definir e os contratos que só começam mais tarde (os do ano a seguir estão nos meses)
        $semData = $semMes->filter(fn ($r) => in_array($r->status, ['por_definir', 'contrato_futuro'], true) && !$r->proximoAno)->count();

        $counts = $semEste('estado')->countBy('status');
        $porCliente = $semEste('cliente');
        $clientes = $porCliente->countBy(fn ($r) => $r->store->clienteKey() ?? 'outros');
        $zonas = $semEste('zona')->countBy(fn ($r) => $r->store->zona ?: 'sem');

        $rows = $this->filtrar($rows, $request);

        // Um cabeçalho por grupo (em atraso, cada mês, sem data), com as contas desse grupo
        $grupos = $rows->groupBy('grupo')->map(fn ($doGrupo) => (object) [
            'label' => $doGrupo->first()->grupoLabel,
            'tipo' => $doGrupo->first()->grupoTipo,
            'total' => $doGrupo->count(),
            'feitas' => $doGrupo->filter(fn ($r) => $r->record)->count(),
            'atrasadas' => $doGrupo->where('status', 'atrasada')->count(),
            'zonas' => $doGrupo->countBy(fn ($r) => $r->store->zona ?: 'sem'),
        ]);

        $technicianUserIds = HrStaff::where('funcao', 'tecnico')->where('ativo', true)->pluck('user_id');

        return view('backoffice.maintenances.index', [
            'year' => $year,
            'rows' => $rows,
            'counts' => $counts,
            'meses' => $meses,
            'mesEscolhido' => $request->input('mes'),
            'semData' => $semData,
            'clientes' => $clientes,
            'zonas' => $zonas,
            'zonasConfig' => Store::ZONAS,
            'grupos' => $grupos,
            'clientesConfig' => config('maintenance.clients'),
            'total' => $counts->sum(),
            'totalClientes' => $porCliente->count(),
            'temLojas' => $temLojas,
            'states' => $states,
            'users' => User::whereNull('deleted_at')->orderBy('name')->get(['id', 'name'])
                ->sortByDesc(fn ($u) => $technicianUserIds->contains($u->id))->values(),
        ]);
    }

    /**
     * Uma linha por loja (não por manutenção): quem ainda não tem contrato aparece
     * na mesma, como "Por definir". Serve a página e as exportações.
     */
    private function linhasDoAno(int $year)
    {
        // Este ano e o seguinte: os contratos que só começam no ano a seguir já se podem passar ao técnico
        $anos = [$year, $year + 1];
        $maintenances = StoreMaintenance::with(['records' => fn ($q) => $q->whereIn('ano', $anos)->with(['technician', 'files'])])
            ->where('ativo', true)
            ->get()
            ->keyBy('store_id');

        // Os pedidos de manutenção passados aos técnicos nesses anos (o mais recente por loja e ano; os cancelados não contam)
        $pedidos = TechnicalRequest::with('assignedTechnician:id,name')
            ->whereNotNull('store_maintenance_id')
            ->whereIn('manutencao_ano', $anos)
            ->where('estado', '!=', 'cancelado')
            ->orderByDesc('id')
            ->get()
            ->unique(fn ($p) => $p->store_maintenance_id . '-' . $p->manutencao_ano)
            ->keyBy(fn ($p) => $p->store_maintenance_id . '-' . $p->manutencao_ano);

        return Store::with(['machines' => fn ($q) => $q->whereNull('deleted_at')->orderBy('serial_number')])
            ->orderBy('nome_loja')->get()->map(function (Store $store) use ($maintenances, $pedidos, $year) {
            $m = $maintenances->get($store->id);

            // A loja já está carregada: evita ir buscá-la outra vez por cada linha
            $m?->setRelation('store', $store);

            if (!$m || !$m->appliesTo($year)) {
                $inicio = $m?->data_contratada->year;
                // Começa no ano a seguir: aparece nos meses desse ano e já se pode passar ao técnico
                $proximoAno = $inicio === $year + 1;
                // Prazo do primeiro ano do contrato, para o que se mostra na página
                [$start, $end] = $m ? $m->window($inicio) : [null, null];

                return (object) [
                    'maintenance' => $m,
                    'store' => $store,
                    'record' => $proximoAno ? $m->records->firstWhere('ano', $inicio) : null,
                    // O contrato existe, mas só começa num ano à frente: não é "por definir"
                    'due' => $m ? $m->dueDate($inicio) : null,
                    'start' => $start,
                    'end' => $end,
                    'status' => $m ? 'contrato_futuro' : 'por_definir',
                    'pedido' => $proximoAno ? $pedidos->get($m->id . '-' . $inicio) : null,
                    // O ano a que se referem os botões da linha (passar ao técnico, marcar feita)
                    'ano' => $inicio,
                    'proximoAno' => $proximoAno,
                ];
            }

            $record = $m->records->firstWhere('ano', $year);
            [$start, $end] = $m->window($year);

            return (object) [
                'maintenance' => $m,
                'store' => $store,
                'record' => $record,
                'due' => $m->dueDate($year),
                'start' => $start,
                'end' => $end,
                'status' => $m->status($year, $record),
                'pedido' => $pedidos->get($m->id . '-' . $year),
                'ano' => $year,
                'proximoAno' => false,
            ];
        });
    }

    /** O ano que se está a ver, para a ordenação saber se o "mês corrente" conta. */
    private int $anoDaListagem;

    /** Os filtros da página, aplicados por igual na lista e nas exportações. */
    private function filtrar($rows, Request $request)
    {
        $this->anoDaListagem = (int) ($request->input('ano') ?: now()->year);

        if ($request->filled('cliente')) {
            $rows = $rows->filter(fn ($r) => ($r->store->clienteKey() ?? 'outros') === $request->cliente);
        }

        if ($request->filled('zona')) {
            $rows = $rows->filter(fn ($r) => ($r->store->zona ?: 'sem') === $request->zona);
        }

        if ($request->filled('mes')) {
            // Os contratos que começam no ano a seguir contam no mês deles (já se podem passar ao técnico)
            $rows = $request->mes === 'sem_data'
                ? $rows->filter(fn ($r) => in_array($r->status, ['por_definir', 'contrato_futuro'], true) && !$r->proximoAno)
                : $rows->filter(fn ($r) => $r->due && ($r->status !== 'contrato_futuro' || $r->proximoAno) && $r->due->month === (int) $request->mes);
        }

        if ($request->filled('q')) {
            $term = mb_strtolower(trim($request->q));
            $rows = $rows->filter(fn ($r) => str_contains(mb_strtolower(implode(' ', [
                $r->store->codigo_loja, $r->store->nome_loja, $r->store->insignia, $r->store->cidade, $r->store->regiao,
            ])), $term));
        }

        if ($request->filled('estado')) {
            $wanted = $request->estado === 'feita' ? ['feita', 'feita_fora'] : [$request->estado];
            $rows = $rows->whereIn('status', $wanted);
        }

        /**
         * A ordem da lista, em grupos (cada um com o seu cabeçalho na página):
         *  1. "Em atraso", seja de que mês for — é o que não pode esperar;
         *  2. "O mês passou": as do Lidl cujo mês já passou mas que ainda estão dentro do limite;
         *  3. um grupo por mês: o corrente primeiro, e daí para a frente até ao fim do ano;
         *  4. os meses do ano a seguir, com os contratos que só começam nesse ano (já se podem passar ao técnico);
         *  5. os meses deste ano que já passaram;
         *  6. no fim, quem não tem data este ano.
         * Dentro de cada grupo: primeiro as que faltam fazer, por zona (Norte, Centro, Sul);
         * depois as feitas, também por zona. Dentro da zona, o estado e o nome da loja.
         */
        $order = array_flip(array_keys(config('maintenance.states')));
        $zonas = array_flip(array_keys(Store::ZONAS));
        $esteAno = $this->anoDaListagem === now()->year;
        $mesAtual = now()->month;

        foreach ($rows as $r) {
            // Os contratos que só começam noutro ano não entram no calendário deste;
            // os que começam no ano a seguir aparecem nos meses desse ano, depois dos deste
            if (!$r->due || ($r->status === 'contrato_futuro' && !$r->proximoAno)) {
                [$r->grupo, $r->grupoTipo, $r->grupoLabel, $r->grupoOrdem] = ['sem', 'sem', __('Sem data neste ano'), '3-00'];
            } elseif ($r->proximoAno) {
                $r->grupo = 'p' . $r->due->month;
                $r->grupoTipo = 'mes';
                $r->grupoLabel = \Illuminate\Support\Str::ucfirst($r->due->translatedFormat('F')) . ' ' . $r->due->year;
                $r->grupoOrdem = sprintf('2-%02d', ($esteAno ? 12 - $mesAtual : 11) + $r->due->month);
            } elseif ($r->status === 'atrasada') {
                [$r->grupo, $r->grupoTipo, $r->grupoLabel, $r->grupoOrdem] = ['atraso', 'atraso', __('Em atraso'), '0-00'];
            } elseif ($r->status === 'janela' && $r->due->lt(now()->startOfMonth())) {
                [$r->grupo, $r->grupoTipo, $r->grupoLabel, $r->grupoOrdem] = ['passou', 'passou', __('O mês já passou, mas ainda dentro do limite'), '1-00'];
            } else {
                // Este ano: do mês corrente até dezembro; os meses que já passaram vão para depois dos do ano a seguir
                $distancia = !$esteAno ? $r->due->month - 1
                    : ($r->due->month >= $mesAtual ? $r->due->month - $mesAtual : 24 - $mesAtual + $r->due->month);
                $r->grupo = 'm' . $r->due->month;
                $r->grupoTipo = $esteAno && $r->due->month === $mesAtual ? 'agora' : 'mes';
                $r->grupoLabel = \Illuminate\Support\Str::ucfirst($r->due->translatedFormat('F')) . ' ' . $this->anoDaListagem;
                $r->grupoOrdem = sprintf('2-%02d', $distancia);
            }
        }

        return $rows->sortBy(fn ($r) => sprintf(
            '%s-%d-%d-%02d-%s',
            $r->grupoOrdem,
            $r->record ? 1 : 0,
            $zonas[$r->store->zona] ?? 9,
            $order[$r->status] ?? 99,
            $r->store->nome_loja
        ))->values();
    }

    public function store(Request $request)
    {
        $this->mesParaData($request);

        $data = $request->validate([
            'store_id' => ['required', 'exists:stores,id', Rule::unique('store_maintenances', 'store_id')],
            'data_contratada' => ['required', 'date'],
            'observacoes' => ['nullable', 'string', 'max:1000'],
        ], [
            'store_id.unique' => __('Essa loja já tem manutenção anual registada.'),
            'store_id.required' => __('Escolha a loja.'),
        ]);

        $maintenance = StoreMaintenance::create($data);
        flash(__('Manutenção anual da loja :loja registada.', ['loja' => $maintenance->store->codigo_loja]))->success();

        return back();
    }

    public function update(Request $request, $id)
    {
        $maintenance = StoreMaintenance::with('store')->findOrFail($id);
        $this->mesParaData($request);
        $data = $request->validate([
            'data_contratada' => ['required', 'date'],
            'observacoes' => ['nullable', 'string', 'max:1000'],
        ]);

        $maintenance->update($data);
        flash(__('Manutenção da loja :loja atualizada.', ['loja' => $maintenance->store->codigo_loja]))->success();

        return back();
    }

    /**
     * O campo é um mês (2026-11): guarda-se como o dia 1 desse mês, já que o que se
     * contrata é o mês. Uma data completa também passa para o dia 1.
     */
    private function mesParaData(Request $request): void
    {
        $valor = $request->input('data_contratada');

        if (is_string($valor) && preg_match('/^(\d{4}-\d{2})(-\d{2})?$/', $valor, $m)) {
            $request->merge(['data_contratada' => $m[1] . '-01']);
        }
    }

    public function destroy($id)
    {
        $maintenance = StoreMaintenance::with('store')->findOrFail($id);
        $maintenance->delete();
        flash(__('Manutenção anual da loja :loja removida (incluindo o histórico).', ['loja' => $maintenance->store->codigo_loja]))->success();

        return back();
    }

    /**
     * Passar uma ou várias manutenções a um técnico: cria um pedido "Manutenção" para cada uma,
     * que lhe aparece com os outros pedidos. Quando o fechar, a manutenção fica feita.
     */
    public function assign(Request $request)
    {
        $data = $request->validate([
            'ano' => ['required', 'integer', 'min:2000', 'max:2100'],
            'manutencoes' => ['required', 'array', 'max:300'],
            'manutencoes.*' => ['integer', 'exists:store_maintenances,id'],
            'user_id' => ['required', 'exists:users,id'],
            'dia' => ['nullable', 'date'],
            'observacoes' => ['nullable', 'string', 'max:1000'],
        ], [
            'manutencoes.required' => __('Escolha pelo menos uma loja.'),
            'user_id.required' => __('Escolha o técnico.'),
        ]);

        $manutencoes = StoreMaintenance::with('store')->whereIn('id', $data['manutencoes'])->get();
        $r = MaintenanceSync::passarAoTecnico($manutencoes, (int) $data['ano'], (int) $data['user_id'], $data['dia'] ?? null, $data['observacoes'] ?? null);
        $tecnico = User::find($data['user_id'])->name;

        if ($r['criados']) {
            flash(trans_choice(
                '{1} :n manutenção passada a :tecnico.|[2,*] :n manutenções passadas a :tecnico.',
                $r['criados'],
                ['n' => $r['criados'], 'tecnico' => $tecnico]
            ))->success();
        }
        if ($r['ja_passadas']) {
            flash(trans_choice(
                '{1} :n já tinha um pedido aberto e ficou como estava.|[2,*] :n já tinham um pedido aberto e ficaram como estavam.',
                $r['ja_passadas'],
                ['n' => $r['ja_passadas']]
            ))->warning();
        }
        if ($r['feitas']) {
            flash(trans_choice(
                '{1} :n já estava feita este ano.|[2,*] :n já estavam feitas este ano.',
                $r['feitas'],
                ['n' => $r['feitas']]
            ))->info();
        }

        return back();
    }

    /** Marcar a manutenção de um ano como feita. */
    public function markDone(Request $request, $id)
    {
        $maintenance = StoreMaintenance::with('store')->findOrFail($id);
        $data = $request->validate([
            'ano' => ['required', 'integer', 'min:2000', 'max:2100'],
            'data_realizada' => ['required', 'date', 'before_or_equal:today'],
            'user_id' => ['nullable', 'exists:users,id'],
            'observacoes' => ['nullable', 'string', 'max:1000'],
            'folhas' => ['nullable', 'array', 'max:10'],
            'folhas.*' => self::regraFicheiro(),
            'fotos' => ['nullable', 'array', 'max:20'],
            'fotos.*' => self::regraFicheiro(),
        ], [
            'data_realizada.before_or_equal' => __('A data em que foi feita não pode ser no futuro.'),
        ] + self::mensagensFicheiro());
        unset($data['folhas'], $data['fotos']);
        // Um contrato que só começa mais tarde: a manutenção é a do primeiro ano dele
        $data['ano'] = max((int) $data['ano'], (int) $maintenance->data_contratada->year);

        $record = StoreMaintenanceRecord::updateOrCreate(
            ['store_maintenance_id' => $maintenance->id, 'ano' => $data['ano']],
            $data + ['created_by' => auth()->id()]
        );
        $this->guardarFicheiros($request, $record, 'folhas', 'folha');
        $this->guardarFicheiros($request, $record, 'fotos', 'foto');

        // Se estava passada a um técnico, o pedido dele fecha também
        if ($pedido = MaintenanceSync::pedidoAberto($maintenance->id, (int) $data['ano'])) {
            $pedido->fill([
                'estado' => 'concluido',
                'data_resolucao' => Carbon::parse($data['data_realizada'])->endOfDay(),
                'assigned_technician_id' => $pedido->assigned_technician_id ?: ($data['user_id'] ?? null),
                'updated_by' => auth()->id(),
            ])->saveQuietly();
            $record->update(['technical_request_id' => $pedido->id]);
        }

        [$start, $end] = $maintenance->window((int) $data['ano']);
        $done = Carbon::parse($data['data_realizada']);
        if (!$done->between($start, $end)) {
            flash($maintenance->isFlexivel()
                ? __('Atenção: a data :data está fora do prazo (:inicio a :fim).', ['data' => $done->format('d/m/Y'), 'inicio' => $start->format('d/m/Y'), 'fim' => $end->format('d/m/Y')])
                : __('Atenção: a data :data está fora do mês contratado (:mes).', ['data' => $done->format('d/m/Y'), 'mes' => $start->translatedFormat('F \d\e Y')]))->warning();
        }
        flash(__('Manutenção :ano da loja :loja marcada como feita.', ['ano' => $data['ano'], 'loja' => $maintenance->store->codigo_loja]))->success();

        return back();
    }

    public function undo($recordId)
    {
        $record = StoreMaintenanceRecord::with(['maintenance.store', 'files'])->findOrFail($recordId);

        foreach ($record->files as $ficheiro) {
            Storage::disk(self::DISK)->delete(array_filter([$ficheiro->path, $ficheiro->thumb_path]));
        }

        $record->delete();

        // Se foi fechada por um pedido do técnico, o pedido volta a ficar aberto
        if ($record->technical_request_id && ($pedido = TechnicalRequest::find($record->technical_request_id)) && $pedido->estado === 'concluido') {
            $pedido->fill(['estado' => 'pendente', 'data_resolucao' => null, 'updated_by' => auth()->id()])->saveQuietly();
            flash(__('O pedido #:n do técnico voltou a ficar aberto.', ['n' => $pedido->id]))->info();
        }

        flash(__('Registo removido: a manutenção :ano da loja :loja volta a estar por fazer.', ['ano' => $record->ano, 'loja' => $record->maintenance->store->codigo_loja]))->success();

        return back();
    }

    /** A lista em Excel, com os mesmos filtros que estão à vista. */
    public function export(Request $request)
    {
        [$year, $linhas] = $this->paraExportar($request);

        return Excel::download(new StoreMaintenancesExport($linhas, $year), 'manutencoes-' . $year . '.xlsx');
    }

    /** A lista em Excel mais os anexos (folhas de serviço e fotografias), tudo num ZIP. */
    public function exportZip(Request $request)
    {
        [$year, $linhas] = $this->paraExportar($request);

        $zip = new ZipArchive();
        $caminho = storage_path('app/manutencoes-' . $year . '-' . uniqid() . '.zip');

        abort_unless($zip->open($caminho, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true, 500);

        $zip->addFromString(
            'manutencoes-' . $year . '.xlsx',
            Excel::raw(new StoreMaintenancesExport($linhas, $year), ExcelFormat::XLSX)
        );

        // Uma pasta por cliente e, dentro, uma por loja com a data em que foi feita:
        // as folhas de serviço, as fotografias e o PDF das fotografias (o que se envia ao cliente)
        @ini_set('memory_limit', '1024M');
        @set_time_limit(0);
        $inicio = microtime(true);
        $semPdf = [];
        foreach ($linhas as $linha) {
            $record = $linha->record;
            if (!$record || $record->files->isEmpty()) {
                continue;
            }
            $loja = $linha->store;
            $pasta = sprintf(
                '%s/%s (%s %s)',
                self::nomeSeguro(config('maintenance.clients.' . $loja->clienteKey() . '.label') ?? __('Outros')),
                self::nomeSeguro($loja->codigo_loja . ' - ' . $loja->nome_loja),
                __('feita'),
                $record->data_realizada->format('d-m-Y')
            );

            foreach ($record->files as $ficheiro) {
                $origem = Storage::disk(self::DISK)->path($ficheiro->path);
                if (is_file($origem)) {
                    $zip->addFile($origem, sprintf(
                        '%s/%s/%d-%s',
                        $pasta,
                        $ficheiro->tipo === 'foto' ? __('fotografias') : __('folhas de servico'),
                        $ficheiro->id,
                        self::nomeSeguro($ficheiro->nome)
                    ));
                }
            }

            if ($record->files->where('tipo', 'foto')->isNotEmpty()) {
                // Os PDFs demoram: os já feitos ficam guardados; se o tempo acabar, a próxima exportação completa
                $pdf = microtime(true) - $inicio < self::SEGUNDOS_PDFS_ZIP ? $this->pdfFotografias($record) : null;
                if ($pdf) {
                    $zip->addFile($pdf, $pasta . '/' . __('fotografias') . '.pdf');
                } else {
                    $semPdf[] = $pasta;
                }
            }
        }

        if ($semPdf) {
            $zip->addFromString(__('LEIA-ME') . '.txt', __('Estas lojas ainda não levam o PDF das fotografias (demorava demasiado de uma vez). Volte a exportar: os PDFs já feitos ficam guardados e a próxima exportação completa.')
                . "\r\n\r\n" . implode("\r\n", $semPdf) . "\r\n");
        }

        $zip->close();

        return response()->download($caminho, 'manutencoes-' . $year . '.zip')->deleteFileAfterSend();
    }

    /** Quanto tempo a exportação ZIP pode gastar a fazer PDFs de fotografias (o resto fica para a seguinte). */
    private const SEGUNDOS_PDFS_ZIP = 40;

    /**
     * O PDF das fotografias de uma manutenção feita (duas por página, com a loja, a data e o técnico no topo),
     * guardado em disco: só se volta a fazer quando as fotografias mudam. Null se nenhuma der para pôr em PDF.
     */
    private function pdfFotografias(StoreMaintenanceRecord $record): ?string
    {
        $record->loadMissing(['maintenance.store.machines', 'technician', 'files']);
        $fotos = $record->files->where('tipo', 'foto')->sortBy('id');
        if ($fotos->isEmpty()) {
            return null;
        }

        $guardado = 'manutencoes/pdf-fotografias/' . $record->id . '-' . md5($fotos->pluck('id')->implode(',') . '|' . $record->data_realizada) . '.pdf';
        if (Storage::disk(self::DISK)->exists($guardado)) {
            return Storage::disk(self::DISK)->path($guardado);
        }

        $imagens = [];
        $deFora = [];
        foreach ($fotos as $foto) {
            $imagem = Storage::disk(self::DISK)->exists($foto->path)
                ? PdfFotografias::imagem(Storage::disk(self::DISK)->path($foto->path))
                : null;
            $imagem ? $imagens[] = $imagem : $deFora[] = $foto->nome;
        }

        if (!$imagens) {
            return null;
        }

        $loja = $record->maintenance->store;
        $nomeLoja = trim($loja->codigo_loja . ' — ' . $loja->nome_loja . ($loja->cidade ? ' (' . $loja->cidade . ')' : ''));
        $titulo = __('Manutenção anual :ano', ['ano' => $record->ano]);
        $linhas = [
            $nomeLoja,
            __('Feita em :data', ['data' => $record->data_realizada->format('d/m/Y')])
                . ($record->technician ? ' · ' . __('Técnico') . ': ' . $record->technician->name : ''),
        ];
        $maquinas = $loja->machines->whereNull('deleted_at')->sortBy('serial_number')
            ->map(fn ($m) => trim($m->serial_number . ' ' . ($m->descricao ?: $m->modelo)))->filter()->implode(' · ');
        if ($maquinas !== '') {
            $linhas[] = __('Máquinas') . ': ' . $maquinas;
        }
        $avisos = $deFora ? [__('Não foi possível incluir (formato HEIC): :nomes', ['nomes' => implode(', ', $deFora)])] : [];

        $logo = \App\Models\Base::logo();
        $logoImagem = $logo && $logo->url && $logo->file
            ? PdfFotografias::imagem(public_path(ltrim($logo->url, '/') . $logo->file), 600)
            : null;

        $pdf = PdfFotografias::gerar(
            $titulo,
            $linhas,
            $titulo . ' · ' . $loja->codigo_loja . ' — ' . $loja->nome_loja,
            $imagens,
            $logoImagem,
            $avisos,
            __('Página :n de :total')
        );

        // As versões antigas deste PDF já não servem
        foreach (Storage::disk(self::DISK)->files('manutencoes/pdf-fotografias') as $antigo) {
            if (str_starts_with(basename($antigo), $record->id . '-')) {
                Storage::disk(self::DISK)->delete($antigo);
            }
        }
        Storage::disk(self::DISK)->put($guardado, $pdf);

        return Storage::disk(self::DISK)->path($guardado);
    }

    /** O ano e as linhas filtradas, para as duas exportações. */
    private function paraExportar(Request $request): array
    {
        $year = (int) ($request->input('ano') ?: now()->year);

        return [$year, $this->filtrar($this->linhasDoAno($year), $request)];
    }

    /** Nomes de pasta e de ficheiro que aguentam qualquer sistema. */
    private static function nomeSeguro(string $nome): string
    {
        $limpo = preg_replace('/[^\p{L}\p{N} ._-]+/u', '', $nome);

        return trim(preg_replace('/\s+/', ' ', $limpo)) ?: 'ficheiro';
    }

    /** Anexar ficheiros a uma manutenção já feita: folhas de serviço ou fotografias. */
    public function attachFiles(Request $request, $recordId)
    {
        $record = StoreMaintenanceRecord::with('maintenance.store')->findOrFail($recordId);

        $request->validate([
            'tipo' => ['required', Rule::in(array_keys(StoreMaintenanceFile::TIPOS))],
            'ficheiros' => ['required', 'array', 'max:20'],
            'ficheiros.*' => self::regraFicheiro(),
        ], self::mensagensFicheiro() + [
            'ficheiros.required' => __('Escolha os ficheiros a anexar.'),
        ]);

        $quantos = $this->guardarFicheiros($request, $record, 'ficheiros', $request->tipo);

        flash(trans_choice(
            '{1} :n ficheiro anexado à manutenção :ano da loja :loja.|[2,*] :n ficheiros anexados à manutenção :ano da loja :loja.',
            $quantos,
            ['n' => $quantos, 'ano' => $record->ano, 'loja' => $record->maintenance->store->codigo_loja]
        ))->success();

        return back();
    }

    /** Abrir um anexo no browser. */
    public function file($fileId)
    {
        $ficheiro = StoreMaintenanceFile::findOrFail($fileId);
        abort_unless(Storage::disk(self::DISK)->exists($ficheiro->path), 404);

        return Storage::disk(self::DISK)->response($ficheiro->path, $ficheiro->nome);
    }

    /**
     * As fotografias de uma manutenção feita, juntas num PDF (duas por página, com a loja, a data
     * e o técnico no topo), para enviar ao cliente. As que o servidor não sabe ler (HEIC) ficam de fora, com aviso.
     */
    public function photosPdf($recordId)
    {
        $record = StoreMaintenanceRecord::with(['maintenance.store.machines', 'technician', 'files'])->findOrFail($recordId);
        $fotos = $record->files->where('tipo', 'foto')->sortBy('id');
        abort_if($fotos->isEmpty(), 404);

        @ini_set('memory_limit', '512M');
        @set_time_limit(180);

        $caminho = $this->pdfFotografias($record);
        if (!$caminho) {
            flash(__('As fotografias desta manutenção estão num formato que não dá para pôr em PDF (HEIC). Abra-as uma a uma no site.'))->warning();

            return back();
        }

        $loja = $record->maintenance->store;
        $pdf = file_get_contents($caminho);
        $nome = \Illuminate\Support\Str::slug('manutencao ' . $record->ano . ' ' . $loja->codigo_loja . ' ' . $loja->nome_loja . ' fotografias') . '.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $nome . '"',
        ]);
    }

    /** A miniatura de uma fotografia (ou a própria imagem, se não houver). */
    public function thumb($fileId)
    {
        $ficheiro = StoreMaintenanceFile::findOrFail($fileId);
        $caminho = $ficheiro->thumb_path && Storage::disk(self::DISK)->exists($ficheiro->thumb_path)
            ? $ficheiro->thumb_path
            : $ficheiro->path;

        abort_unless(Storage::disk(self::DISK)->exists($caminho), 404);

        return Storage::disk(self::DISK)->response($caminho, $ficheiro->nome, ['Cache-Control' => 'private, max-age=86400']);
    }

    public function deleteFile($fileId)
    {
        $ficheiro = StoreMaintenanceFile::findOrFail($fileId);
        Storage::disk(self::DISK)->delete(array_filter([$ficheiro->path, $ficheiro->thumb_path]));
        $ficheiro->delete();

        flash(__('Anexo removido.'))->success();

        return back();
    }

    private static function regraFicheiro(): array
    {
        return ['file', 'mimes:pdf,jpg,jpeg,png,heic,heif,webp,doc,docx', 'max:32768'];
    }

    private static function mensagensFicheiro(): array
    {
        return [
            'folhas.*.mimes' => __('Os ficheiros têm de ser PDF, imagem ou Word.'),
            'fotos.*.mimes' => __('As fotografias têm de ser imagens (JPG, PNG ou HEIC).'),
            'ficheiros.*.mimes' => __('Os ficheiros têm de ser PDF, imagem ou Word.'),
            'folhas.*.max' => __('Cada ficheiro não pode ter mais de 32 MB.'),
            'fotos.*.max' => __('Cada ficheiro não pode ter mais de 32 MB.'),
            'ficheiros.*.max' => __('Cada ficheiro não pode ter mais de 32 MB.'),
        ];
    }

    private function criarMiniatura(string $caminho): ?string
    {
        return MaintenanceSync::miniatura($caminho);
    }

    /** Guarda os ficheiros de um campo e devolve quantos ficaram. */
    private function guardarFicheiros(Request $request, StoreMaintenanceRecord $record, string $campo, string $tipo): int
    {
        $guardados = 0;

        foreach ((array) $request->file($campo, []) as $file) {
            if (!$file) {
                continue;
            }

            $caminho = $file->store('maintenance_files', self::DISK);

            StoreMaintenanceFile::create([
                'record_id' => $record->id,
                'tipo' => $tipo,
                'path' => $caminho,
                'thumb_path' => $this->criarMiniatura($caminho),
                'nome' => $file->getClientOriginalName(),
                'tamanho' => $file->getSize(),
                'created_by' => auth()->id(),
            ]);

            $guardados++;
        }

        return $guardados;
    }
}
