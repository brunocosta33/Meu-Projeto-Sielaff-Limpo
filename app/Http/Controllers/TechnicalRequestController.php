<?php

namespace App\Http\Controllers;

use App\Models\TechnicalRequest;
use App\Models\TechnicalRequestFile;
use App\Models\WarrantyCase;
use App\Services\HrAccess;
use Illuminate\Http\Request;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\TechnicalRequestsExport;
use App\Support\RegionResolver;

class TechnicalRequestController extends Controller
{
    public const ZONES = [
        'norte' => 'Norte',
        'centro' => 'Centro',
        'sul' => 'Sul',
    ];

    public const SERVICE_TYPES = [
        'software' => 'Software',
        'reparacao' => 'Assistência/Reparação',
        'manutencao' => 'Manutenção',
        'pre_visita' => 'Pré-Visita',
    ];

    public const PRIORITIES = [
        'baixa' => 'Baixa',
        'media' => 'Média',
        'alta' => 'Alta',
    ];

    public const STATUSES = [
        'pendente' => 'Pendente',
        'agendado' => 'Agendado',
        'concluido' => 'Concluído',
        'cancelado' => 'Cancelado',
        'aguarda_peca' => 'Aguarda Peça',
    ];

    private static function translatedLabels(array $labels): array
    {
        return array_map(fn ($label) => __($label), $labels);
    }

    public function index(Request $request)
    {
        $isAdmin = $this->isAdmin();
        $technicians = $this->getAssignableTechnicians();

        $query = TechnicalRequest::with(['store', 'machine', 'creator', 'editor', 'assignedTechnician', 'files', 'ultimaVisita'])
            ->withCount('visitas')
            ->orderByRaw("FIELD(estado, 'pendente', 'agendado', 'aguarda_peca', 'concluido', 'cancelado')")
            ->orderBy('data_pedido', 'desc');

        if (!$isAdmin) {
            // O técnico vê o dia de hoje e o que ficou por fechar de dias anteriores;
            // a semana toda está em "A Minha Semana"
            $query->where('assigned_technician_id', auth()->id())
                ->deHojeOuPorFechar();
        }

        if ($request->filled('q')) {
            $term = trim($request->q);

            $query->where(function ($q) use ($term) {
                $q->where('origem', 'like', '%' . $term . '%')
                    ->orWhere('descricao_problema', 'like', '%' . $term . '%')
                    ->orWhere('observacoes', 'like', '%' . $term . '%')
                    ->orWhere('os_cliente', 'like', '%' . $term . '%')
                    ->orWhere('call_cliente', 'like', '%' . $term . '%')
                    ->orWhere('contacto_nome', 'like', '%' . $term . '%')
                    ->orWhereHas('assignedTechnician', function ($technicianQuery) use ($term) {
                        $technicianQuery->where('name', 'like', '%' . $term . '%')
                            ->orWhere('email', 'like', '%' . $term . '%');
                    })
                    ->orWhereHas('store', function ($storeQuery) use ($term) {
                        $storeQuery->where('codigo_loja', 'like', '%' . $term . '%')
                            ->orWhere('nome_loja', 'like', '%' . $term . '%')
                            ->orWhere('insignia', 'like', '%' . $term . '%')
                            ->orWhere('cidade', 'like', '%' . $term . '%');
                    })
                    ->orWhereHas('machine', function ($machineQuery) use ($term) {
                        $machineQuery->where('serial_number', 'like', '%' . $term . '%');
                    });
            });
        }

        if ($request->filled('codigo_loja')) {
            $query->whereHas('store', function ($q) use ($request) {
                $q->where('codigo_loja', 'like', '%' . $request->codigo_loja . '%');
            });
        }

        if ($request->filled('prioridade')) {
            $query->where('prioridade', $request->prioridade);
        }

        if ($request->filled('zona')) {
            $query->where('zona', $request->zona);
        }

        if ($request->filled('tipo_servico')) {
            $query->where('tipo_servico', $request->tipo_servico);
        }

        // Categoria do problema ("sem": os que ainda não têm categoria)
        if ($request->filled('tipo_avaria')) {
            $request->tipo_avaria === 'sem'
                ? $query->whereNull('tipo_avaria')
                : $query->where('tipo_avaria', $request->tipo_avaria);
        }

        if ($isAdmin && $request->filled('assigned_technician_id')) {
            if ($request->assigned_technician_id === 'unassigned') {
                $query->whereNull('assigned_technician_id');
            } else {
                $query->where('assigned_technician_id', $request->assigned_technician_id);
            }
        }

        if ($request->filled('serial_number')) {
            $serialNumber = trim($request->serial_number);
            $query->whereHas('machine', function ($machineQuery) use ($serialNumber) {
                $machineQuery->where('serial_number', 'like', '%' . $serialNumber . '%');
            });
        }

        $this->applyDateFilters($query, $request);

        // Concluídos num dia (cartão "Concluídos Hoje" da dashboard): pela data em que ficaram resolvidos
        if ($request->filled('concluido_em') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->concluido_em)) {
            $query->whereDate('data_resolucao', $request->concluido_em);
        }

        // Totais por estado numa única contagem (sem carregar os pedidos e as relações)
        // (só o estado e o total: a contagem das visitas acrescenta colunas que não podem entrar no GROUP BY)
        $counts = (clone $query)->reorder()->toBase()
            ->select('estado')->selectRaw('COUNT(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');
        $stats = [
            'total' => (int) $counts->sum(),
            'pendente' => (int) ($counts['pendente'] ?? 0),
            'agendado' => (int) ($counts['agendado'] ?? 0),
            'aguarda_peca' => (int) ($counts['aguarda_peca'] ?? 0),
            'concluido' => (int) ($counts['concluido'] ?? 0),
        ];

        if ($request->filled('estado')) {
            $query->whereIn('estado', (array) $request->estado);
        }

        $requests = $query->paginate(48)->withQueryString();

        return view('backoffice.technical_requests.index', [
            'requests' => $requests,
            'stats' => $stats,
            'serviceTypes' => self::translatedLabels(self::SERVICE_TYPES),
            'priorities' => self::translatedLabels(self::PRIORITIES),
            'statuses' => self::translatedLabels(self::STATUSES),
            'zones' => self::translatedLabels(self::ZONES),
            'technicians' => $technicians,
            'canManageAll' => $isAdmin,
            'soHoje' => !$isAdmin,
        ]);
    }


    public function create()
    {
        abort_unless($this->isAdmin(), 403);

        $stores = Store::with(['machines' => function ($query) {
            $query->orderBy('serial_number');
        }])->orderBy('codigo_loja')->get();

        return view('backoffice.technical_requests.create', [
            'stores' => $stores,
            'serviceTypes' => self::translatedLabels(self::SERVICE_TYPES),
            'priorities' => self::translatedLabels(self::PRIORITIES),
            'statuses' => self::translatedLabels(self::STATUSES),
            'zones' => self::translatedLabels(self::ZONES),
            'technicians' => $this->getAssignableTechnicians(),
            'canManageAll' => true,
            'openRequestsByStore' => $this->openRequestsByStore(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($this->isAdmin(), 403);
        $this->validateFiles($request);

        $data = $this->validateTechnicalRequest($request);

        $data = $this->normalizeTechnicalRequestData($data);
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();

        $technicalRequest = TechnicalRequest::create($data);
        $this->storeFiles($request, $technicalRequest);

        return redirect()->route('backoffice.technical_requests.index')
            ->with('success', __('Pedido criado com sucesso!'));
    }

    public function show($id)
    {
        $request = TechnicalRequest::with([
            'visitas.tecnico',
            'machine',
            'creator',
            'editor',
            'assignedTechnician',
            'files',
            'store.machines',          // máquinas disponíveis da loja
            'machines.machine',        // máquinas associadas ao pedido
            'machines.parts.item',     // peças aplicadas
            'machines.parts.user'      // técnico que aplicou
        ])->findOrFail($id);

        $this->authorizeRequestAccess($request);

        // Fora da garantia: quem gere a área pode abrir um processo a partir deste pedido
        $canWarranty = HrAccess::canManageWarranty(auth()->user());

        return view('backoffice.technical_requests.show', [
            'request' => $request,
            'canManageAll' => $this->isAdmin(),
            'canWarranty' => $canWarranty,
            'warrantyCases' => $canWarranty
                ? WarrantyCase::where('technical_request_id', $request->id)->orderBy('id')->get()
                : collect(),
            'statuses' => self::translatedLabels(self::STATUSES),
            'priorities' => self::translatedLabels(self::PRIORITIES),
            'serviceTypes' => self::translatedLabels(self::SERVICE_TYPES),
        ]);
    }

    public function edit($id)
    {
        $technicalRequest = TechnicalRequest::with(['machine', 'creator', 'editor', 'assignedTechnician', 'files'])->findOrFail($id);
        $this->authorizeRequestAccess($technicalRequest);
        abort_unless($this->canEditTechnicalRequest($technicalRequest), 403);

        $stores = Store::with(['machines' => function ($query) {
            $query->orderBy('serial_number');
        }])->orderBy('codigo_loja')->get();

        // Pedido antigo de uma loja entretanto apagada: a loja continua na lista para não se perder ao gravar
        if ($technicalRequest->store_id && !$stores->contains('id', $technicalRequest->store_id)) {
            $apagada = Store::withTrashed()->find($technicalRequest->store_id);
            if ($apagada) {
                $stores->push($apagada->setRelation('machines', collect()));
            }
        }

        return view('backoffice.technical_requests.edit', [
            'technicalRequest' => $technicalRequest,
            'stores' => $stores,
            'serviceTypes' => self::translatedLabels(self::SERVICE_TYPES),
            'priorities' => self::translatedLabels(self::PRIORITIES),
            'statuses' => self::translatedLabels(self::STATUSES),
            'zones' => self::translatedLabels(self::ZONES),
            'technicians' => $this->getAssignableTechnicians(),
            'canManageAll' => $this->isAdmin(),
            'openRequestsByStore' => $this->openRequestsByStore($technicalRequest->id),
        ]);
    }

    public function update(Request $request, $id)
    {
        $req = TechnicalRequest::findOrFail($id);
        $this->authorizeRequestAccess($req);
        abort_unless($this->canEditTechnicalRequest($req), 403);
        $this->validateFiles($request);

        if ($this->isAdmin()) {
            $data = $this->validateTechnicalRequest($request);
            $data = $this->normalizeTechnicalRequestData($data);
            $data['updated_by'] = auth()->id();

            // Ao concluir, o dia marcado fica: o pedido continua no quadro da semana, a verde
            if ($data['estado'] === 'concluido' && empty($data['data_agendamento'])) {
                $data['data_agendamento'] = $req->data_agendamento;
            }

            if (
                (
                    !$request->exists('machine_id') ||
                    $request->input('machine_id') === null ||
                    $request->input('machine_id') === ''
                ) &&
                (string) $request->input('store_id') === (string) $req->store_id
            ) {
                $data['machine_id'] = $req->machine_id;
            }
        } else {
            $data = $request->validate([
                'estado' => 'required|in:' . implode(',', array_keys(self::STATUSES)),
                'data_agendamento' => 'nullable|required_if:estado,agendado|date',
                'data_resolucao' => 'nullable|required_if:estado,concluido|date',
                'observacoes' => 'nullable|string',
                'tipo_avaria' => 'nullable|in:' . implode(',', array_keys(TechnicalRequest::TIPOS_AVARIA)),
                'estado_limpeza' => 'nullable|integer|between:1,5',
            ]);

            $data['updated_by'] = auth()->id();
            $data['observacoes'] = $data['observacoes'] ?? null;
            // Ao concluir, o dia marcado fica: o pedido continua no quadro da semana, a verde
            $data['data_agendamento'] = match ($data['estado']) {
                'agendado' => $data['data_agendamento'] ?? $req->data_agendamento,
                'concluido' => $req->data_agendamento,
                default => null,
            };
            $data['data_resolucao'] = $data['estado'] === 'concluido'
                ? ($data['data_resolucao'] ?? Carbon::now()->toDateTimeString())
                : null;
        }

        $req->update($data);
        $this->storeFiles($request, $req);

        $returnUrl = $this->technicalRequestReturnUrl($request);

        return ($returnUrl
                ? redirect()->to($returnUrl)
                : redirect()->route('backoffice.technical_requests.index'))
            ->with('success', __('Pedido atualizado com sucesso!'));
    }

    public function deleteFile(Request $request, TechnicalRequestFile $file)
    {
        $this->authorizeRequestAccess($file->technicalRequest);
        abort_unless($this->canEditTechnicalRequest($file->technicalRequest), 403);

        Storage::disk('public')->delete($file->file_path);
        $file->delete();

        $returnUrl = $this->technicalRequestReturnUrl($request);

        return ($returnUrl ? redirect()->to($returnUrl) : back())
            ->with('success', __('Ficheiro apagado com sucesso!'));
    }

    public function delete(Request $request, $id)
    {
        abort_unless($this->isAdmin(), 403);

        $req = TechnicalRequest::findOrFail($id);
        $req->delete();

        // 🔎 Guardar filtros e página atuais para manter no redirect
        $queryParams = $request->except(['_token', '_method']);

        return redirect()
            ->route('backoffice.technical_requests.index', $queryParams)
            ->with('success', __('Pedido apagado com sucesso!'));
    }


    public function export()
    {
        abort_unless($this->isAdmin(), 403);

        return Excel::download(
            new TechnicalRequestsExport(null, request()->only([
                'q',
                'codigo_loja',
                'serial_number',
                'estado',
                'prioridade',
                'zona',
                'tipo_servico',
                'tipo_avaria',
                'assigned_technician_id',
                'open_only',
                'mes',
                'data_inicio',
                'data_fim',
                'concluido_em',
            ])),
            'pedidos_assistencia.xlsx'
        );
    }

    public function technicians(Request $request)
    {
        abort_unless($this->isAdmin(), 403);

        $statuses = array_keys(self::STATUSES);
        $technicians = $this->getAssignableTechnicians();
        $query = TechnicalRequest::with('assignedTechnician');
        $this->applyDateFilters($query, $request);
        $requests = $query->get();

        $technicianStats = $technicians
            ->map(function ($technician) use ($requests, $statuses) {
                $technicianRequests = $requests->where('assigned_technician_id', $technician->id);
                $stateCounts = collect($statuses)->mapWithKeys(function ($status) use ($technicianRequests) {
                    return [$status => $technicianRequests->where('estado', $status)->count()];
                });

                return [
                    'technician' => $technician,
                    'total' => $technicianRequests->count(),
                    'active_total' => $technicianRequests->whereNotIn('estado', TechnicalRequest::ESTADOS_FECHADOS)->count(),
                    'states' => $stateCounts,
                ];
            })
            ->filter(fn ($item) => $item['total'] > 0)
            ->values();

        $unassignedRequests = $requests->whereNull('assigned_technician_id');
        $unassignedStats = [
            'technician' => null,
            'label' => __('Por atribuir'),
            'email' => null,
            'total' => $unassignedRequests->count(),
            'states' => collect($statuses)->mapWithKeys(function ($status) use ($unassignedRequests) {
                return [$status => $unassignedRequests->where('estado', $status)->count()];
            }),
        ];

        $summary = [
            'technicians' => $technicianStats->count(),
            'assigned_requests' => $technicianStats->sum('total'),
            'unassigned_requests' => $unassignedStats['total'],
            'pending' => $technicianStats->sum(fn ($item) => $item['states']['pendente'] ?? 0),
            'scheduled' => $technicianStats->sum(fn ($item) => $item['states']['agendado'] ?? 0),
            'awaiting_part' => $technicianStats->sum(fn ($item) => $item['states']['aguarda_peca'] ?? 0),
            'completed' => $technicianStats->sum(fn ($item) => $item['states']['concluido'] ?? 0),
        ];

        return view('backoffice.technical_requests.technicians', [
            'technicianStats' => $technicianStats,
            'unassignedStats' => $unassignedStats,
            'statuses' => self::translatedLabels(self::STATUSES),
            'priorities' => self::translatedLabels(self::PRIORITIES),
            'zones' => self::translatedLabels(self::ZONES),
            'summary' => $summary,
        ]);
    }

    public function openByTechnician(Request $request, $id)
    {
        abort_unless($this->isAdmin(), 403);

        $technician = User::query()
            ->whereNull('deleted_at')
            ->findOrFail($id);

        $query = TechnicalRequest::with(['store', 'machine', 'machines.machine', 'assignedTechnician'])
            ->where('assigned_technician_id', $technician->id)
            ->whereNotIn('estado', TechnicalRequest::ESTADOS_FECHADOS)
            ->orderByRaw("FIELD(estado, 'pendente', 'agendado', 'aguarda_peca')")
            ->orderBy('data_pedido', 'desc');

        $this->applyDateFilters($query, $request);
        $statsQuery = clone $query;
        $selectedStatus = $this->selectedOpenStatus($request);

        if ($selectedStatus) {
            $query->where('estado', $selectedStatus);
        }

        return view('backoffice.technical_requests.open_by_technician', [
            'technician' => $technician,
            'requests' => $query->get(),
            'openStats' => $this->openStatusStats($statsQuery),
            'selectedStatus' => $selectedStatus,
            'statuses' => self::translatedLabels(self::STATUSES),
            'priorities' => self::translatedLabels(self::PRIORITIES),
            'zones' => self::translatedLabels(self::ZONES),
            'canExport' => true,
            'backRoute' => route('backoffice.technical_requests.technicians', $request->only(['mes', 'data_inicio', 'data_fim'])),
        ]);
    }

    public function byTechnicianStatus(Request $request, $id, string $estado)
    {
        abort_unless($this->isAdmin(), 403);
        abort_unless(array_key_exists($estado, self::STATUSES), 404);

        $technician = User::query()
            ->whereNull('deleted_at')
            ->findOrFail($id);

        $isConcluido = $estado === 'concluido';

        $query = TechnicalRequest::with(['store', 'machine', 'machines.machine', 'assignedTechnician'])
            ->where('assigned_technician_id', $technician->id)
            ->where('estado', $estado);

        if ($isConcluido) {
            $query->orderByDesc('data_resolucao')->orderByDesc('updated_at');
        } else {
            $query->orderBy('data_pedido', 'desc');
        }

        $this->applyDateFilters($query, $request);

        return view('backoffice.technical_requests.open_by_technician', [
            'technician' => $technician,
            'requests' => $query->get(),
            'statuses' => self::translatedLabels(self::STATUSES),
            'priorities' => self::translatedLabels(self::PRIORITIES),
            'zones' => self::translatedLabels(self::ZONES),
            'canExport' => true,
            'showMobileSummary' => false,
            'pageTitle' => __('Pedidos') . ' - ' . __(self::STATUSES[$estado]),
            'pageCopy' => __('Responsável') . ': ' . ($technician->name ?: $technician->email),
            'emptyMessage' => __('Não existem pedidos neste estado para este responsável.'),
            'backRoute' => route('backoffice.technical_requests.technicians', $request->only(['mes', 'data_inicio', 'data_fim'])),
            'dateLabel' => $isConcluido ? __('Resolução') : __('Pedido'),
            'dateField' => $isConcluido ? 'data_resolucao' : 'data_pedido',
        ]);
    }

    public function myOpenRequests(Request $request)
    {
        $technician = auth()->user();
        $soHoje = !$this->isAdmin();

        $query = TechnicalRequest::with(['store', 'machine', 'machines.machine', 'assignedTechnician'])
            ->where('assigned_technician_id', $technician->id)
            // Ao técnico mostra-se o dia de hoje e o que ficou por fechar; a semana está em "A Minha Semana"
            ->when($soHoje, fn ($q) => $q->deHojeOuPorFechar())
            ->whereNotIn('estado', TechnicalRequest::ESTADOS_FECHADOS)
            ->orderByRaw("FIELD(estado, 'pendente', 'agendado', 'aguarda_peca')")
            ->orderBy('data_pedido', 'desc');

        $this->applyDateFilters($query, $request);
        $statsQuery = clone $query;
        $selectedStatus = $this->selectedOpenStatus($request);

        if ($selectedStatus) {
            $query->where('estado', $selectedStatus);
        }

        return view('backoffice.technical_requests.open_by_technician', [
            'technician' => $technician,
            'requests' => $query->get(),
            'openStats' => $this->openStatusStats($statsQuery),
            'selectedStatus' => $selectedStatus,
            'statuses' => self::translatedLabels(self::STATUSES),
            'priorities' => self::translatedLabels(self::PRIORITIES),
            'zones' => self::translatedLabels(self::ZONES),
            'canExport' => false,
            'soHoje' => $soHoje,
            'backRoute' => route('backoffice.technical_requests.index', $request->only(['mes', 'data_inicio', 'data_fim'])),
        ]);
    }

    public function openAllTechnicians(Request $request)
    {
        return $this->openAllRequestsView($request, false);
    }

    public function openAllRequests(Request $request)
    {
        return $this->openAllRequestsView($request, true);
    }

    public function closedRequests(Request $request)
    {
        abort_unless($this->isAdmin(), 403);

        // Fechados: concluídos e cancelados. O cancelado não tem data de resolução, conta a da última alteração.
        $query = TechnicalRequest::with(['store', 'machine', 'machines.machine', 'assignedTechnician'])
            ->whereIn('estado', TechnicalRequest::ESTADOS_FECHADOS)
            ->orderByRaw('COALESCE(data_resolucao, updated_at) DESC')
            ->orderByDesc('updated_at');

        return view('backoffice.technical_requests.open_by_technician', [
            'requests' => $query->get(),
            'statuses' => self::translatedLabels(self::STATUSES),
            'priorities' => self::translatedLabels(self::PRIORITIES),
            'zones' => self::translatedLabels(self::ZONES),
            'canExport' => false,
            'showMobileSummary' => false,
            'pageTitle' => __('Pedidos fechados'),
            'pageCopy' => __('Todos os pedidos concluídos e cancelados, ordenados pela data de fecho mais recente.'),
            'emptyMessage' => __('Ainda não existem pedidos fechados.'),
            'backRoute' => route('backoffice.technical_requests.index'),
            'dateLabel' => __('Resolução'),
            'dateField' => 'data_resolucao',
            'dateFallback' => 'updated_at',
        ]);
    }

    private function openAllRequestsView(Request $request, bool $includeUnassigned)
    {
        abort_unless($this->isAdmin(), 403);

        $query = TechnicalRequest::with(['store', 'machine', 'machines.machine', 'assignedTechnician'])
            ->whereNotIn('estado', TechnicalRequest::ESTADOS_FECHADOS)
            ->orderByRaw("FIELD(estado, 'pendente', 'agendado', 'aguarda_peca')")
            ->orderBy('data_pedido', 'desc');

        if (!$includeUnassigned) {
            $query->whereNotNull('assigned_technician_id');
        }

        $this->applyDateFilters($query, $request);
        $requests = $query->get();
        $requestsByTechnician = $requests
            ->groupBy('assigned_technician_id')
            // Dentro de cada técnico, separado pelos dias em que está agendado; sem dia marcado no fim
            ->map(fn ($technicianRequests) => $technicianRequests
                ->sortBy(fn ($r) => $r->data_agendamento ? Carbon::parse($r->data_agendamento)->format('Y-m-d') : '9999-99-99')
                ->values())
            ->sortBy(function ($technicianRequests) {
                $technician = $technicianRequests->first()->assignedTechnician;

                return mb_strtolower($technician->name ?? $technician->email ?? '');
            });

        return view('backoffice.technical_requests.open_all_technicians', [
            'requests' => $requests,
            'requestsByTechnician' => $requestsByTechnician,
            'openSummary' => [
                'technicians' => $requests->whereNotNull('assigned_technician_id')->pluck('assigned_technician_id')->unique()->count(),
                'unassigned' => $requests->whereNull('assigned_technician_id')->count(),
                'pending' => $requests->where('estado', 'pendente')->count(),
                'scheduled' => $requests->where('estado', 'agendado')->count(),
                'awaiting_part' => $requests->where('estado', 'aguarda_peca')->count(),
            ],
            'statuses' => self::translatedLabels(self::STATUSES),
            'priorities' => self::translatedLabels(self::PRIORITIES),
            'zones' => self::translatedLabels(self::ZONES),
            'includeUnassigned' => $includeUnassigned,
            'technicians' => $includeUnassigned ? $this->getAssignableTechnicians() : collect(),
            'backRoute' => $includeUnassigned
                ? route('backoffice.technical_requests.index', $request->only(['mes', 'data_inicio', 'data_fim']))
                : route('backoffice.technical_requests.technicians', $request->only(['mes', 'data_inicio', 'data_fim'])),
        ]);
    }

    public function assignTechnician(Request $request, $id)
    {
        abort_unless($this->isAdmin(), 403);

        $data = $request->validate([
            'assigned_technician_id' => 'nullable|exists:users,id',
        ]);

        $technicalRequest = TechnicalRequest::findOrFail($id);
        $technicalRequest->update([
            'assigned_technician_id' => $data['assigned_technician_id'] ?? null,
            'updated_by' => auth()->id(),
        ]);

        return back()->with('success', __('Técnico do pedido atualizado com sucesso!'));
    }

    public function exportByTechnician($id)
    {
        abort_unless($this->isAdmin(), 403);

        $technician = User::query()
            ->whereNull('deleted_at')
            ->findOrFail($id);

        $filename = 'pedidos_' . str($technician->name ?: $technician->email)
            ->lower()
            ->slug('_')
            ->append('.xlsx')
            ->value();

        return Excel::download(
            new TechnicalRequestsExport($technician, request()->only([
                'q',
                'codigo_loja',
                'serial_number',
                'estado',
                'prioridade',
                'zona',
                'tipo_servico',
                'assigned_technician_id',
                'mes',
                'data_inicio',
                'data_fim',
            ])),
            $filename
        );
    }

    private function validateTechnicalRequest(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'store_id' => 'required|exists:stores,id',
            'machine_id' => [
                'nullable',
                Rule::exists('machines', 'id')->where(function ($query) use ($request) {
                    $query->where('store_id', $request->store_id);
                }),
            ],
            'assigned_technician_id' => 'nullable|exists:users,id',
            'origem' => 'required|string|max:255',
            'tipo_servico' => 'required|in:' . implode(',', array_keys(self::SERVICE_TYPES)),
            'descricao_problema' => 'nullable|string',
            'prioridade' => 'required|in:' . implode(',', array_keys(self::PRIORITIES)),
            'estado' => 'required|in:' . implode(',', array_keys(self::STATUSES)),
            'data_pedido' => 'required|date',
            'data_agendamento' => 'nullable|date',
            'data_resolucao' => 'nullable|date',
            'observacoes' => 'nullable|string',
            'tipo_avaria' => 'nullable|in:' . implode(',', array_keys(TechnicalRequest::TIPOS_AVARIA)),
            'estado_limpeza' => 'nullable|integer|between:1,5',
            'os_cliente' => 'nullable|string|max:60',
            'call_cliente' => 'nullable|string|max:60',
            'contacto_nome' => 'nullable|string|max:100',
            'contacto_telefone' => 'nullable|string|max:40',
        ]);

        $validator->after(function ($validator) use ($request) {
            if (
                $request->input('estado') !== 'concluido' ||
                !$request->filled('data_resolucao') ||
                !$request->filled('data_pedido')
            ) {
                return;
            }

            $dataPedido = Carbon::parse($request->input('data_pedido'))->startOfDay();
            $dataResolucao = Carbon::parse($request->input('data_resolucao'));

            if ($dataResolucao->lt($dataPedido)) {
                $validator->errors()->add(
                    'data_resolucao',
                    __('A data da resolução não pode ser anterior à data do pedido.')
                );
            }
        });

        return $validator->validate();
    }

    private function normalizeTechnicalRequestData(array $data): array
    {
        $data['data_agendamento'] = $data['data_agendamento'] ?? null;
        $data['data_resolucao'] = $data['data_resolucao'] ?? null;
        $data['machine_id'] = $data['machine_id'] ?? null;
        $data['assigned_technician_id'] = $data['assigned_technician_id'] ?? null;
        $data['zona'] = RegionResolver::fromStoreId(isset($data['store_id']) ? (int) $data['store_id'] : null);
        $data['descricao_problema'] = $data['descricao_problema'] ?? '';
        $data['observacoes'] = $data['observacoes'] ?? null;

        if (($data['estado'] ?? null) !== 'agendado') {
            $data['data_agendamento'] = null;
        }

        if (($data['estado'] ?? null) !== 'concluido') {
            $data['data_resolucao'] = null;
        } elseif (!empty($data['data_resolucao']) && strlen($data['data_resolucao']) === 10) {
            $data['data_resolucao'] = Carbon::parse($data['data_resolucao'])->endOfDay()->toDateTimeString();
        }

        return $data;
    }

    private function validateFiles(Request $request): void
    {
        if (!$request->hasFile('files')) {
            return;
        }

        $request->validate([
            'files.*' => 'file|mimes:pdf,jpg,jpeg,png,gif,webp|max:10240',
        ]);
    }

    private function storeFiles(Request $request, TechnicalRequest $technicalRequest): void
    {
        if (!$request->hasFile('files')) {
            return;
        }

        foreach ($request->file('files') as $file) {
            $path = $file->store('technical_request_files', 'public');

            $technicalRequest->files()->create([
                'file_path' => $path,
                'file_name' => $file->getClientOriginalName(),
            ]);
        }
    }

    private function openRequestsByStore(?int $excludeRequestId = null)
    {
        return TechnicalRequest::with(['assignedTechnician'])
            ->when($excludeRequestId, function ($query) use ($excludeRequestId) {
                $query->where('id', '!=', $excludeRequestId);
            })
            ->whereNotIn('estado', ['concluido', 'cancelado'])
            ->orderBy('data_pedido', 'desc')
            ->get()
            ->groupBy('store_id')
            ->map(function ($requests) {
                return $requests->map(function (TechnicalRequest $request) {
                    return [
                        'id' => $request->id,
                        'estado' => isset(self::STATUSES[$request->estado]) ? __(self::STATUSES[$request->estado]) : ucfirst(str_replace('_', ' ', $request->estado)),
                        'prioridade' => isset(self::PRIORITIES[$request->prioridade]) ? __(self::PRIORITIES[$request->prioridade]) : ucfirst($request->prioridade ?? ''),
                        'tecnico' => $request->assignedPersonLabel(),
                        'data_pedido' => $request->data_pedido ? Carbon::parse($request->data_pedido)->format('d/m/Y') : '-',
                        'descricao' => str($request->descricao_problema ?: __('Sem descrição.'))->limit(90)->value(),
                        'url' => route('backoffice.technical_requests.show', $request->id),
                    ];
                })->values();
            });
    }

    private function getAssignableTechnicians()
    {
        return User::query()
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    /** Quantos dias da semana se mostram no quadro: segunda a sábado. */
    private const DIAS_DA_SEMANA = 6;

    /**
     * Quadro da semana: um técnico por linha, um dia por coluna, os pedidos lá dentro.
     * Lê e escreve os campos que já existiam (assigned_technician_id e data_agendamento);
     * não mexe em mais nada do que está feito.
     */
    public function week(Request $request)
    {
        abort_unless($this->isAdmin(), 403);

        $inicio = $this->semanaDe($request)->startOfWeek();
        $fim = $inicio->copy()->addDays(self::DIAS_DA_SEMANA - 1);

        $agendados = TechnicalRequest::with(['store', 'machine', 'machines.machine', 'assignedTechnician'])
            ->doQuadroEntre($inicio->copy()->startOfDay(), $fim->copy()->endOfDay())
            ->get()
            ->sortBy(fn (TechnicalRequest $p) => $p->diaNoQuadro())
            ->values();

        // Só os técnicos (ativos): os pedidos de outras pessoas (software, coordenação) não entram no quadro
        $tecnicos = User::whereHas('role', fn ($q) => $q->where('name', 'user'))
            ->whereNull('deleted_at')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
        $doQuadro = fn (TechnicalRequest $p) => !$p->assigned_technician_id || $tecnicos->contains('id', $p->assigned_technician_id);

        $agendados = $agendados->filter($doQuadro)->values();

        // Chave técnico_dia, para a vista ir buscar a célula sem andar a filtrar
        $celulas = $agendados->groupBy(
            fn (TechnicalRequest $p) => ($p->assigned_technician_id ?? 0) . '_' . $p->diaNoQuadro()->toDateString()
        );

        // Os que ainda não têm dia, arrumados por técnico: o técnico já vem atribuído
        // dos Pedidos Abertos, aqui só falta dizer em que dia é que ele os faz
        $ordemTecnicos = $tecnicos->pluck('id')->push(0)->values()->flip();

        $fila = TechnicalRequest::with(['store', 'machine', 'machines.machine', 'assignedTechnician'])
            ->whereNull('data_agendamento')
            ->whereIn('estado', ['pendente', 'agendado', 'aguarda_peca'])
            ->get()
            ->filter($doQuadro)
            // Dentro de cada técnico, a mesma zona fica junta: é assim que se enche um dia
            ->sortBy(fn (TechnicalRequest $p) => sprintf(
                '%s-%d-%s',
                $p->zona ?: 'zzz',
                array_search($p->prioridade, ['alta', 'media', 'baixa'], true),
                $p->data_pedido?->format('Ymd') ?? ''
            ));

        // Quantos por zona: contam-se antes de filtrar, para os números não dançarem
        $zonasDaFila = $fila->countBy(fn (TechnicalRequest $p) => $p->zona ?: 'sem_zona');

        // O filtro vai no endereço: assim aguenta o recarregar depois de se marcar um pedido
        $zona = $request->input('zona');
        if ($zona) {
            $fila = $fila->filter(fn (TechnicalRequest $p) => ($p->zona ?: 'sem_zona') === $zona);
        }

        $porAgendar = $fila
            ->groupBy(fn (TechnicalRequest $p) => (int) ($p->assigned_technician_id ?? 0))
            ->sortBy(fn ($grupo, $tecnicoId) => $ordemTecnicos[$tecnicoId] ?? 999);

        // Férias, folgas, faltas e feriados (do RH): aparecem no quadrado do técnico nesse dia
        $ausencias = \App\Services\AusenciasDaSemana::paraUtilizadores($tecnicos->pluck('id'), $inicio, $fim);
        $feriados = \App\Services\AusenciasDaSemana::feriados($inicio, $fim);

        return view('backoffice.technical_requests.week', [
            'ausencias' => $ausencias,
            'feriados' => $feriados,
            'inicio' => $inicio,
            'fim' => $fim,
            'dias' => collect(\Carbon\CarbonPeriod::create($inicio, $fim)->toArray()),
            'tecnicos' => $tecnicos,
            'celulas' => $celulas,
            'semAgendar' => $agendados->whereNull('assigned_technician_id'),
            'porAgendar' => $porAgendar,
            'totalPorAgendar' => $fila->count(),
            'zonasDaFila' => $zonasDaFila,
            'zonaEscolhida' => $zona,
            'totalDaFila' => $zonasDaFila->sum(),
            'statuses' => self::translatedLabels(self::STATUSES),
            'priorities' => self::translatedLabels(self::PRIORITIES),
            'tipos' => self::translatedLabels(self::SERVICE_TYPES),
        ]);
    }

    /**
     * A semana do próprio técnico, para ver no telemóvel.
     * Só mostra: quem agenda é a coordenação, no quadro da semana.
     */
    public function myWeek(Request $request)
    {
        $eu = auth()->user();
        $inicio = $this->semanaDe($request)->startOfWeek();
        $fim = $inicio->copy()->addDays(self::DIAS_DA_SEMANA - 1);

        $pedidos = TechnicalRequest::with(['store', 'machine', 'machines.machine'])
            ->where('assigned_technician_id', $eu->id)
            ->doQuadroEntre($inicio->copy()->startOfDay(), $fim->copy()->endOfDay())
            ->get()
            ->sortBy(fn (TechnicalRequest $p) => $p->diaNoQuadro())
            ->groupBy(fn (TechnicalRequest $p) => $p->diaNoQuadro()->toDateString());

        // Os que já são dele mas ainda não têm dia marcado
        $semDia = TechnicalRequest::with(['store', 'machine'])
            ->where('assigned_technician_id', $eu->id)
            ->whereNull('data_agendamento')
            ->whereIn('estado', ['pendente', 'agendado', 'aguarda_peca'])
            ->orderByRaw("FIELD(prioridade, 'alta', 'media', 'baixa')")
            ->get();

        return view('backoffice.technical_requests.my_week', [
            'inicio' => $inicio,
            'fim' => $fim,
            'dias' => collect(\Carbon\CarbonPeriod::create($inicio, $fim)->toArray()),
            'pedidos' => $pedidos,
            'semDia' => $semDia,
            'total' => $pedidos->sum(fn ($g) => $g->count()),
        ]);
    }

    /** Pôr (ou tirar) um pedido num dia da semana de um técnico. */
    public function schedule(Request $request, $id)
    {
        abort_unless($this->isAdmin(), 403);

        $data = $request->validate([
            'dia' => ['nullable', 'date'],
            'technician_id' => ['nullable', 'exists:users,id'],
        ]);

        $pedido = TechnicalRequest::findOrFail($id);
        $dia = !empty($data['dia']) ? Carbon::parse($data['dia'])->startOfDay() : null;

        $pedido->data_agendamento = $dia;
        $pedido->updated_by = auth()->id();

        if (array_key_exists('technician_id', $data)) {
            $pedido->assigned_technician_id = $data['technician_id'] ?: null;
        }

        // Só mexe no estado entre pendente e agendado: concluído ou cancelado ficam como estão
        if ($dia && $pedido->estado === 'pendente') {
            $pedido->estado = 'agendado';
        } elseif (!$dia && $pedido->estado === 'agendado') {
            $pedido->estado = 'pendente';
        }

        $pedido->save();

        return back()->with('success', $dia
            ? __('Pedido #:n marcado para :dia.', ['n' => $pedido->id, 'dia' => $dia->translatedFormat('D, d/m')])
            : __('Pedido #:n voltou para "por agendar".', ['n' => $pedido->id]));
    }

    /** A semana que se está a ver (a do pedido, ou a de hoje). */
    private function semanaDe(Request $request): Carbon
    {
        try {
            return $request->filled('semana') ? Carbon::parse($request->semana) : Carbon::today();
        } catch (\Throwable $e) {
            return Carbon::today();
        }
    }

    private function applyDateFilters($query, Request $request): void
    {
        if ($request->filled('mes')) {
            $monthDate = Carbon::createFromFormat('Y-m', $request->mes);
            $query->whereBetween('data_pedido', [
                $monthDate->copy()->startOfMonth()->toDateString(),
                $monthDate->copy()->endOfMonth()->toDateString(),
            ]);
            return;
        }

        if ($request->filled('data_inicio')) {
            $query->whereDate('data_pedido', '>=', $request->data_inicio);
        }

        if ($request->filled('data_fim')) {
            $query->whereDate('data_pedido', '<=', $request->data_fim);
        }
    }

    private function selectedOpenStatus(Request $request): ?string
    {
        $status = $request->input('estado');

        if (!$status || in_array($status, TechnicalRequest::ESTADOS_FECHADOS, true) || !array_key_exists($status, self::STATUSES)) {
            return null;
        }

        return $status;
    }

    private function openStatusStats($query): array
    {
        $requests = $query->get(['estado']);

        return [
            'total' => $requests->count(),
            'pendente' => $requests->where('estado', 'pendente')->count(),
            'agendado' => $requests->where('estado', 'agendado')->count(),
            'aguarda_peca' => $requests->where('estado', 'aguarda_peca')->count(),
        ];
    }

    private function isAdmin(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return $user->hasRole('admin')
            || $user->hasRole('administrator')
            || $user->hasRole('administrador');
    }

    private function authorizeRequestAccess(TechnicalRequest $technicalRequest): void
    {
        if ($this->isAdmin()) {
            return;
        }

        abort_unless((int) $technicalRequest->assigned_technician_id === (int) auth()->id(), 403);
    }

    private function canEditTechnicalRequest(TechnicalRequest $technicalRequest): bool
    {
        return $this->isAdmin() || $technicalRequest->estado !== 'concluido';
    }

    private function technicalRequestReturnUrl(Request $request): ?string
    {
        $returnUrl = $request->input('return_url');

        if (!$returnUrl) {
            return null;
        }

        if (str_starts_with($returnUrl, '/backoffice/')) {
            return $returnUrl;
        }

        $urlParts = parse_url($returnUrl);
        $appParts = parse_url(url('/'));

        return ($urlParts['host'] ?? null) === ($appParts['host'] ?? null)
            && str_starts_with($urlParts['path'] ?? '', '/backoffice/')
            ? $returnUrl
            : null;
    }
}
