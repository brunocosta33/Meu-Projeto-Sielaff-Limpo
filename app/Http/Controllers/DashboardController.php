<?php

namespace App\Http\Controllers;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\TechnicalRequest;



class DashboardController extends Controller
{    

    public function login(){  
      
        return view('backoffice.dashboard.index');
    }  

    public function index()
    {  
        $user = auth()->user();

        if ($user && $user->hasRole('user')) {
            return redirect()->route('backoffice.technical_requests.index');
        }

        if (!app()->getLocale()) {
            app()->setLocale('pt');        
        }

        // Gráfico de utilizadores por mês
        $users = User::select(DB::raw("COUNT(*) as count"), DB::raw("MONTHNAME(created_at) as month_name"))
                    ->orderBy(DB::raw("Month(created_at)"))
                    ->groupBy(DB::raw("Month(created_at)"), "month_name")
                    ->pluck('count', 'month_name');

        $labels = $users->keys();
        $data = $users->values();

        $hoje = Carbon::today();

        // Pedidos operacionais da Hotline
        $pedidosPendentes = TechnicalRequest::whereIn('estado', ['pendente', 'agendado'])
            ->with('store')
            ->orderByDesc('data_pedido')
            ->get();
        $totalPedidosPendentes = TechnicalRequest::where('estado', 'pendente')->count();
        $totalPedidosAgendados = TechnicalRequest::where('estado', 'agendado')->count();
        $totalPedidosPorAtribuir = TechnicalRequest::whereNull('assigned_technician_id')
            ->whereNotIn('estado', ['concluido', 'cancelado'])
            ->count();
        $totalAguardaPeca = TechnicalRequest::where('estado', 'aguarda_peca')->count();
        $totalConcluidosHoje = TechnicalRequest::where('estado', 'concluido')
            ->whereDate('data_resolucao', $hoje)
            ->count();
        $totalConcluidosSemana = TechnicalRequest::where('estado', 'concluido')
            ->whereBetween('data_resolucao', [$hoje->copy()->startOfWeek(), $hoje->copy()->endOfWeek()])
            ->count();
        $pedidosPrioritarios = TechnicalRequest::whereIn('estado', ['pendente', 'agendado', 'aguarda_peca'])
            ->with(['store', 'assignedTechnician'])
            ->orderByRaw("FIELD(prioridade, 'alta', 'media', 'baixa')")
            ->orderByRaw("FIELD(estado, 'pendente', 'aguarda_peca', 'agendado')")
            ->orderBy('data_pedido')
            ->limit(8)
            ->get();

        // Próximos agendamentos do usuário logado (próximos 7 dias)
        $user = auth()->user();
        $hoje = Carbon::today();
        $proximosAgendamentos = collect();
        $eventosCalendario = [];
        if ($user) {
            $proximosAgendamentos = $user->taskSchedules()
                ->where(function($q) use ($hoje) {
                    $q->where(function($w) use ($hoje) {
                        $w->whereNull('repetir')
                          ->orWhere('repetir', 0);
                    })->whereDate('data_limite', '>=', $hoje)
                    ->orWhere(function($w) use ($hoje) {
                        $w->where('repetir', 1)
                          ->whereNotNull('final_date')
                          ->whereDate('final_date', '>=', $hoje);
                    });
                })
                ->with(['task', 'users' => function($uq) use ($user) {
                    $uq->where('users.id', $user->id);
                }])
                ->orderBy('data_limite')
                ->get()
                ->filter(function($agendamento) use ($user) {
                    // Só mostra se o agendamento para o user NÃO está concluído
                    $pivot = $agendamento->users->first()?->pivot;
                    return !$pivot || $pivot->estado !== 'Concluída';
                })
                ->map(function($agendamento) {
                    // Marca como overdue se não concluída e data_limite passou
                    $hoje = Carbon::today();
                    $isOverdue = false;
                    if(isset($agendamento->data_limite) && $agendamento->data_limite < $hoje) {
                        $isOverdue = true;
                    }
                    $agendamento->isOverdue = $isOverdue;
                    return $agendamento;
                });

            // Prepara eventos para o calendário, incluindo recorrentes
            foreach ($proximosAgendamentos as $agendamento) {
                $cor = $agendamento->isOverdue ? '#c62828' : match(strtolower($agendamento->prioridade ?? '')) {
                    'alta' => '#e53935',
                    'média', 'media' => '#fbc02d',
                    'baixa' => '#43a047',
                    default => '#1976d2',
                };
                $hora = $agendamento->hora_limite ? (is_string($agendamento->hora_limite) ? $agendamento->hora_limite : $agendamento->hora_limite->format('H:i')) : null;
                $title = $agendamento->task->title ?? __('Tarefa');
                if ($hora) {
                    $title .= ' (' . $hora . ')';
                }

                // Se for recorrente, gerar eventos para cada dia do período
                if ($agendamento->repetir && $agendamento->period && $agendamento->initial_date && $agendamento->final_date) {
                    $start = $agendamento->initial_date instanceof \Carbon\Carbon ? $agendamento->initial_date->copy() : Carbon::parse($agendamento->initial_date);
                    $end = $agendamento->final_date instanceof \Carbon\Carbon ? $agendamento->final_date->copy() : Carbon::parse($agendamento->final_date);
                    $period = strtolower($agendamento->period);
                    $current = $start->copy();
                    while ($current->lte($end)) {
                        $addEvent = false;
                        if (in_array($period, ['diario','diária','diaria','daily','day'])) {
                            $addEvent = true;
                        } elseif (in_array($period, ['semanal','weekly','week'])) {
                            if (is_array($agendamento->days_of_week) && count($agendamento->days_of_week)) {
                                if (in_array($current->dayOfWeek, $agendamento->days_of_week)) {
                                    $addEvent = true;
                                }
                            } else {
                                if ($current->dayOfWeek === $start->dayOfWeek) {
                                    $addEvent = true;
                                }
                            }
                        } elseif (in_array($period, ['mensal','monthly','month'])) {
                            if ($current->day === $start->day) {
                                $addEvent = true;
                            }
                        }
                        if ($addEvent) {
                            $eventosCalendario[] = [
                                'title' => $title,
                                'start' => $current->format('Y-m-d'),
                                'color' => $cor,
                                'description' => $agendamento->description ?? '',
                                'prioridade' => $agendamento->prioridade ?? '',
                                'recorrencia' => $agendamento->period ?? '',
                            ];
                        }
                        $current->addDay();
                    }
                } else {
                    // Não recorrente: evento único
                    $dataEvento = $agendamento->data_limite ?? $agendamento->initial_date;
                    if ($dataEvento instanceof \Carbon\Carbon) {
                        $dataEvento = $dataEvento->format('Y-m-d');
                    } elseif (preg_match('/^\d{4}-\d{2}-\d{2}/', $dataEvento)) {
                        $dataEvento = substr($dataEvento, 0, 10);
                    }
                    $eventosCalendario[] = [
                        'title' => $title,
                        'start' => $dataEvento,
                        'color' => $cor,
                        'description' => $agendamento->description ?? '',
                        'prioridade' => $agendamento->prioridade ?? '',
                        'recorrencia' => $agendamento->period ?? '',
                    ];
                }
            }
        }
        // Tarefas em atraso: as mesmas que "Minhas Tarefas" marca como "Atrasada" (ativa, não concluída e data já passada)
        $totalTarefasAtrasadas = $user ? \App\Models\TaskSchedule::atrasadasDe($user)->count() : 0;

        // Instalações agendadas nos próximos 14 dias e a pré-visita de cada uma. Fica feita com o
        // documento da pré-visita anexado na instalação, ou com o pedido "Pré-Visita" da mesma loja na
        // HotLine (dos últimos 4 meses, não cancelado): concluído = feita, agendado = marcada, resto = por marcar.
        $diasAvisoInstalacao = 14;
        $instalacoesBreve = \App\Models\Installation::with(['store', 'team', 'preVisitaPdfs'])
            ->where('status', 'Agendado')
            ->where(fn ($q) => $q->where('tipo_servico', 'Instalação')->orWhereNull('tipo_servico'))
            ->whereBetween('scheduled_date', [Carbon::today()->toDateString(), Carbon::today()->addDays($diasAvisoInstalacao)->toDateString()])
            ->orderBy('scheduled_date')->orderBy('scheduled_time')
            ->get();
        $preVisitas = TechnicalRequest::where('tipo_servico', 'pre_visita')
            ->where('estado', '!=', 'cancelado')
            ->whereIn('store_id', $instalacoesBreve->pluck('store_id')->unique())
            ->whereRaw('COALESCE(data_pedido, created_at) >= ?', [Carbon::today()->subMonths(4)])
            ->get()
            ->groupBy('store_id');
        $ordemPreVisita = ['concluido' => 0, 'agendado' => 1];
        foreach ($instalacoesBreve as $instalacao) {
            $documento = $instalacao->preVisitaPdfs->sortBy('created_at')->first();
            $pedido = ($preVisitas->get($instalacao->store_id) ?? collect())
                ->sortBy(fn ($p) => [$ordemPreVisita[$p->estado] ?? 2, -strtotime((string) ($p->data_pedido ?? $p->created_at))])
                ->first();

            if ($documento) {
                $instalacao->preVisitaInfo = ['estado' => 'feita', 'data' => $documento->created_at, 'link' => asset('storage/' . $documento->file_path), 'origem' => 'documento'];
            } elseif ($pedido) {
                $estado = match ($pedido->estado) { 'concluido' => 'feita', 'agendado' => 'marcada', default => 'por_marcar' };
                $data = $estado === 'feita' ? ($pedido->data_resolucao ?? $pedido->data_agendamento ?? $pedido->data_pedido) : ($estado === 'marcada' ? $pedido->data_agendamento : null);
                $instalacao->preVisitaInfo = ['estado' => $estado, 'data' => $data, 'link' => route('backoffice.technical_requests.show', $pedido->id), 'origem' => 'hotline'];
            } else {
                $instalacao->preVisitaInfo = ['estado' => 'falta', 'data' => null, 'link' => null, 'origem' => null];
            }
        }

        // Serviço dos técnicos hoje: por técnico, os pedidos do dia (cliente, loja e avaria) e se está ausente
        $tecnicosHoje = User::whereHas('role', fn ($q) => $q->where('name', 'user'))
            ->whereNull('deleted_at')->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $pedidosHoje = TechnicalRequest::with('store')
            ->doQuadroEntre(Carbon::today()->startOfDay(), Carbon::today()->endOfDay())
            ->whereIn('assigned_technician_id', $tecnicosHoje->pluck('id'))
            ->where('estado', '!=', 'cancelado')
            ->orderBy('data_agendamento')
            ->get()
            ->groupBy('assigned_technician_id');
        $ausentesHoje = \App\Services\AusenciasDaSemana::paraUtilizadores($tecnicosHoje->pluck('id'), Carbon::today(), Carbon::today());
        $feriadoHoje = \App\Services\AusenciasDaSemana::feriados(Carbon::today(), Carbon::today())[Carbon::today()->toDateString()] ?? null;
        $servicoHoje = $tecnicosHoje->values()->map(fn ($t, $i) => [
            'nome' => $t->name,
            'iniciais' => \App\Services\HotlineChecklist::iniciais($t->name),
            'cor' => \App\Services\HotlineRotation::PIQUETE_COLORS[$i % count(\App\Services\HotlineRotation::PIQUETE_COLORS)],
            'ausencia' => collect($ausentesHoje[$t->id . '_' . Carbon::today()->toDateString()] ?? [])->pluck('rotulo')->first() ?? $feriadoHoje,
            'pedidos' => $pedidosHoje->get($t->id, collect()),
        ]);

        // "Hoje e amanhã" (no lugar do calendário, para quem tem acesso ao RH): quem está na Hotline e no
        // Piquete, quem ficou sem substituto, quem está ausente e se é feriado. O calendário completo fica em RH.
        $hojeAmanha = null;
        if ($user && \App\Services\HrAccess::canAccess($user)) {
            $haDias = 2; // hoje e amanhã
            $haDe = Carbon::today();
            $haAte = Carbon::today()->addDays($haDias - 1);
            $haStaff = \App\Services\HotlineRotation::staffFor('todos');
            $haCores = \App\Services\HotlineRotation::colorMap($haStaff);
            $haCorDoUser = $haStaff->mapWithKeys(fn ($s) => [$s->user_id => $haCores[$s->id] ?? '#64748b']);
            $haTurnos = app(\App\Services\HotlineRotation::class)->shifts($haDe->copy(), $haAte->copy(), $haStaff)
                ->groupBy(fn ($s) => $s->date->toDateString());
            $haEquipa = \App\Models\HrStaff::with('user')->where('ativo', true)->get()->filter(fn ($s) => $s->user);
            $haAusencias = \App\Services\AusenciasDaSemana::paraUtilizadores($haEquipa->pluck('user_id'), $haDe, $haAte);
            $haFeriados = \App\Services\AusenciasDaSemana::feriados($haDe, $haAte);
            $haPessoa = fn ($nome, $cor) => ['nome' => $nome, 'iniciais' => \App\Services\HotlineChecklist::iniciais($nome), 'cor' => $cor];
            $hojeAmanha = collect(\Carbon\CarbonPeriod::create($haDe, $haAte)->toArray())->map(function ($dia) use ($haTurnos, $haEquipa, $haAusencias, $haFeriados, $haPessoa, $haCorDoUser) {
                $chave = $dia->toDateString();
                $turnos = $haTurnos->get($chave, collect());
                $deTurno = fn ($tipo) => $turnos->where('kind', $tipo)->filter(fn ($s) => $s->worker_id)->map(fn ($s) => $haPessoa($s->name, $haCorDoUser[$s->worker_id] ?? '#64748b') + [
                    'horas' => $s->hours,
                    'zona' => $tipo === 'piquete' ? $s->zona : null,
                    'substitui' => $s->worker_id !== $s->staff->user_id ? $s->titular : null,
                ])->values()->all();
                $ausentes = [];
                foreach ($haEquipa as $membro) {
                    foreach ($haAusencias[$membro->user_id . '_' . $chave] ?? [] as $marca) {
                        $ausentes[] = $haPessoa($membro->user->name, $haCorDoUser[$membro->user_id] ?? '#94a3b8') + [
                            'motivo' => $marca['rotulo'],
                            'detalhe' => $marca['diaInteiro'] ? null : $marca['detalhe'],
                        ];
                    }
                }
                $ausentes = collect($ausentes)->unique(fn ($x) => $x['nome'] . '|' . $x['motivo'])->values()->all();
                return [
                    'dia' => $dia,
                    'hotline' => $deTurno('hotline'),
                    'piquete' => $deTurno('piquete'),
                    'semSubstituto' => $turnos->filter(fn ($s) => !$s->worker_id)->map(fn ($s) => ['nome' => $s->titular, 'horas' => $s->hours])->values()->all(),
                    'ausentes' => $ausentes,
                    'feriado' => $haFeriados[$chave] ?? null,
                ];
            });
        }

    return view('backoffice.dashboard.index', compact(
        'labels',
        'data',
        'pedidosPendentes',
        'pedidosPrioritarios',
        'proximosAgendamentos',
        'eventosCalendario',
        'totalPedidosPendentes',
        'totalPedidosAgendados',
        'totalPedidosPorAtribuir',
        'totalAguardaPeca',
        'totalConcluidosHoje',
        'totalConcluidosSemana',
        'totalTarefasAtrasadas',
        'instalacoesBreve',
        'diasAvisoInstalacao',
        'servicoHoje',
        'hojeAmanha'
    ));
    }


}
