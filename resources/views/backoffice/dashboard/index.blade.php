@extends('layouts.backoffice_master')

@section('head-meta')
<title>{{ str_replace('.', ' ', config('app.name')) }} - {{ __('Dashboard') }}</title>
@endsection



@push('styles')
<style>
    .today-row {
        background-color: #ffebee !important;
        color: #c62828 !important;
        font-weight: bold;
    }

    .dashboard-kpi-card {
        border: 0;
        border-radius: 18px;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.08);
        height: 100%;
        overflow: hidden;
        transition: transform 0.18s ease, box-shadow 0.18s ease;
        text-decoration: none !important;
    }

    .dashboard-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 16px 34px rgba(15, 23, 42, 0.12);
    }

    .dashboard-kpi-card .card-body {
        padding: 1.2rem 1.3rem;
    }

    .dashboard-kpi-card.kpi-assign {
        background: linear-gradient(135deg, #0f4c81 0%, #1f76c2 100%);
    }

    .dashboard-kpi-card.kpi-pending {
        background: linear-gradient(135deg, #a7281d 0%, #dc4c3f 100%);
    }

    .dashboard-kpi-card.kpi-scheduled {
        background: linear-gradient(135deg, #145da0 0%, #2f89d9 100%);
    }

    .dashboard-kpi-card.kpi-awaiting {
        background: linear-gradient(135deg, #a56200 0%, #e0a11b 100%);
    }

    .dashboard-kpi-card.kpi-done {
        background: linear-gradient(135deg, #1f6d3b 0%, #2ea95b 100%);
    }

    .dashboard-kpi-card.kpi-overdue {
        background: linear-gradient(135deg, #20242a 0%, #444b55 100%);
    }

    .dashboard-kpi-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        margin-bottom: 1rem;
    }

    .dashboard-kpi-label {
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        opacity: 0.82;
        margin-bottom: 0.3rem;
    }

    .dashboard-kpi-title {
        font-size: 1.15rem;
        font-weight: 700;
        line-height: 1.2;
        margin-bottom: 0;
    }

    .dashboard-kpi-icon {
        width: 46px;
        height: 46px;
        border-radius: 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: rgba(255, 255, 255, 0.18);
        font-size: 1.15rem;
    }

    .dashboard-kpi-value {
        font-size: 2.5rem;
        font-weight: 800;
        line-height: 1;
        margin-bottom: 0.35rem;
    }

    .dashboard-kpi-copy {
        opacity: 0.82;
        font-size: 0.9rem;
        margin-bottom: 0;
    }

    .dashboard-section-card {
        border: 0;
        border-radius: 18px;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.08);
    }

    .dashboard-section-card .card-header {
        border: 0;
        padding: 1rem 1.2rem;
    }

    .dashboard-section-subtitle {
        display: block;
        font-size: 0.88rem;
        opacity: 0.85;
        margin-top: 0.2rem;
    }

    .dashboard-mini-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 0.45rem;
    }

    .dashboard-agenda-item {
        border: 1px solid #e8edf3;
        border-radius: 14px;
        padding: 0.95rem 1rem;
        margin-bottom: 0.9rem;
        background: #fff;
    }

    .dashboard-priority-table th,
    .dashboard-priority-table td {
        vertical-align: middle;
    }

    .dashboard-priority-table td {
        padding: 1rem 0.85rem;
    }

    .dashboard-card-link {
        color: inherit;
        text-decoration: none;
    }

    .dashboard-card-link:hover {
        color: inherit;
        text-decoration: none;
    }

    .dashboard-kpi-hint {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: 0.65rem;
        font-size: 0.82rem;
        font-weight: 600;
        opacity: 0.9;
    }

    .dashboard-empty-state {
        padding: 2rem 1.25rem;
        color: #6c757d;
        text-align: center;
    }
</style>
@endpush

@section('head-scripts')
@endsection

@section('content')

@php
    $tarefasHoje = collect($proximosAgendamentos ?? [])->filter(function($agendamento) {
        if(isset($agendamento->data_limite) && \Carbon\Carbon::parse($agendamento->data_limite)->isToday()) {
            return true;
        }
        if(isset($agendamento->initial_date) && isset($agendamento->final_date) && $agendamento->repetir) {
            $start = $agendamento->initial_date instanceof \Carbon\Carbon ? $agendamento->initial_date->copy() : \Carbon\Carbon::parse($agendamento->initial_date);
            $end = $agendamento->final_date instanceof \Carbon\Carbon ? $agendamento->final_date->copy() : \Carbon\Carbon::parse($agendamento->final_date);
            $today = \Carbon\Carbon::today();
            if ($today->between($start, $end)) {
                // Verifica se é para hoje conforme o tipo de recorrência
                $period = strtolower($agendamento->period);
                if (in_array($period, ['diario','diária','diaria','daily','day'])) {
                    return true;
                } elseif (in_array($period, ['semanal','weekly','week'])) {
                    if (is_array($agendamento->days_of_week) && count($agendamento->days_of_week)) {
                        return in_array($today->dayOfWeek, $agendamento->days_of_week);
                    } else {
                        return $today->dayOfWeek === $start->dayOfWeek;
                    }
                } elseif (in_array($period, ['mensal','monthly','month'])) {
                    return $today->day === $start->day;
                }
            }
        }
        return false;
    });
@endphp

<div class="row">
    <div class="col" style="padding:0">
        @include('flash::message')
        @if($tarefasHoje->count())
            <div class="alert alert-warning d-flex align-items-center mt-2" style="font-size:1.1em;">
                <i class="fas fa-bell fa-2x me-3 text-danger"></i>
                <div>
                    <strong>{{ __('Atenção!') }}</strong> {{ __('Você tem') }} {{ $tarefasHoje->count() }} {{ $tarefasHoje->count() > 1 ? __('tarefas agendadas para hoje:') : __('tarefa agendada para hoje:') }}
                    <ul class="mb-0 ps-3">
                        @foreach($tarefasHoje as $tarefaHoje)
                            <li>
                                <span class="fw-bold @if($tarefaHoje->isOverdue ?? false) text-danger @endif">
                                    {{ $tarefaHoje->task->title ?? __('Tarefa') }}
                                    @if($tarefaHoje->repetir ?? false)
                                        <span class="badge bg-info ms-2">{{ __('Recorrente') }}</span>
                                    @endif
                                @if($tarefaHoje->isOverdue ?? false)
                                        <span class="badge bg-danger ms-2">{{ __('Atrasada') }}</span>
                                    @endif
                                </span>
                                @if($tarefaHoje->hora_limite)
                                    {{ __('às') }} <span class="text-primary">{{ \Carbon\Carbon::parse($tarefaHoje->hora_limite)->format('H:i') }}</span>
                                @endif
                                @if($tarefaHoje->description)
                                    <br><span class="text-muted">{{ $tarefaHoje->description }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
    </div>
</div>

<div class="row mb-4">
    @if($proximosAgendamentos->count())
        <div class="col-12 mb-3">
            <div class="alert alert-info shadow-sm d-flex align-items-center" style="font-size:1.1em;">
                <i class="fas fa-calendar-alt fa-2x me-3 text-primary"></i>
                <div>
                    <strong>{{ __('Próximos Agendamentos:') }}</strong>
                    <ul class="mb-0 ps-3">
                        @foreach($proximosAgendamentos as $agendamento)
                            @php
                                $isHoje = false;
                                if(isset($agendamento->data_limite) && \Carbon\Carbon::parse($agendamento->data_limite)->isToday()) {
                                    $isHoje = true;
                                } elseif(isset($agendamento->initial_date) && isset($agendamento->final_date) && $agendamento->repetir) {
                                    $start = $agendamento->initial_date instanceof \Carbon\Carbon ? $agendamento->initial_date->copy() : \Carbon\Carbon::parse($agendamento->initial_date);
                                    $end = $agendamento->final_date instanceof \Carbon\Carbon ? $agendamento->final_date->copy() : \Carbon\Carbon::parse($agendamento->final_date);
                                    $today = \Carbon\Carbon::today();
                                    if ($today->between($start, $end)) {
                                        $period = strtolower($agendamento->period);
                                        if (in_array($period, ['diario','diária','diaria','daily','day'])) {
                                            $isHoje = true;
                                        } elseif (in_array($period, ['semanal','weekly','week'])) {
                                            if (is_array($agendamento->days_of_week) && count($agendamento->days_of_week)) {
                                                $isHoje = in_array($today->dayOfWeek, $agendamento->days_of_week);
                                            } else {
                                                $isHoje = $today->dayOfWeek === $start->dayOfWeek;
                                            }
                                        } elseif (in_array($period, ['mensal','monthly','month'])) {
                                            $isHoje = $today->day === $start->day;
                                        }
                                    }
                                }
                            @endphp
                            @if(!$isHoje)
                            <li>
                                <span class="fw-bold">
                                    {{ $agendamento->task->title ?? __('Tarefa') }}
                                    @if($agendamento->repetir ?? false)
                                        <span class="badge bg-info ms-2">{{ __('Recorrente') }}</span>
                                    @endif
                                </span>
                                @if($agendamento->data_limite)
                                    {{ __('em') }} <span class="text-primary">{{ \Carbon\Carbon::parse($agendamento->data_limite)->format('d/m/Y') }}</span>
                                    {{ __('às') }} <span class="text-primary">{{ $agendamento->hora_limite ? \Carbon\Carbon::parse($agendamento->hora_limite)->format('H:i') : '-' }}</span>
                                @elseif($agendamento->initial_date)
                                    {{ __('a partir de') }} <span class="text-primary">{{ \Carbon\Carbon::parse($agendamento->initial_date)->format('d/m/Y') }}</span>
                                @endif
                                @if($agendamento->period)
                                    <span class="badge bg-secondary ms-2">{{ __(ucfirst($agendamento->period)) }}</span>
                                @endif
                            </li>
                            @endif
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif
@push('styles')
<style>
    /* Cartões compactos por baixo dos indicadores */
    .dashboard-compact .dashboard-section-card { font-size: .88rem; }
    .dashboard-compact .card-header { padding: .5rem .9rem; }
    .dashboard-compact .dashboard-section-subtitle { display: none; }
    .dashboard-compact .card-body { max-height: 300px; overflow-y: auto; }
    .dashboard-compact .card-body:not(.p-0) { padding: .6rem .9rem; }
    .dashboard-compact .card-footer { padding: .4rem .9rem; }
    .dashboard-compact .dashboard-agenda-item { padding-top: .35rem; padding-bottom: .35rem; }
</style>
@endpush
@if(!empty($hojeAmanha))
    @include('backoffice.dashboard.hoje_amanha')
@else
    @include('backoffice.partials.team_calendar', ['taskEvents' => $eventosCalendario, 'vistaInicial' => 'semana'])
@endif
    <div class="col-md-6 col-xl-3 mb-3">
        <a href="{{ route('backoffice.technical_requests.index', ['assigned_technician_id' => 'unassigned', 'estado' => ['pendente', 'agendado', 'aguarda_peca']]) }}" class="card text-white dashboard-kpi-card dashboard-card-link kpi-assign">
            <div class="card-body">
                <div class="dashboard-kpi-top">
                    <div>
                        <div class="dashboard-kpi-label">{{ __('Hotline') }}</div>
                        <h5 class="dashboard-kpi-title">{{ __('Pedidos por Atribuir') }}</h5>
                    </div>
                    <span class="dashboard-kpi-icon">
                        <i class="fas fa-user-plus"></i>
                    </span>
                </div>
                <div class="dashboard-kpi-value">{{ $totalPedidosPorAtribuir ?? '0' }}</div>
                <p class="dashboard-kpi-copy">{{ __('Pedidos ainda sem responsável definido.') }}</p>
                <span class="dashboard-kpi-hint"><i class="fas fa-arrow-right"></i> {{ __('Abrir pedidos sem responsável') }}</span>
            </div>
        </a>
    </div>
    <div class="col-md-6 col-xl-3 mb-3">
        <a href="{{ route('backoffice.technical_requests.index', ['estado' => ['pendente']]) }}" class="card text-white dashboard-kpi-card dashboard-card-link kpi-pending">
            <div class="card-body">
                <div class="dashboard-kpi-top">
                    <div>
                        <div class="dashboard-kpi-label">{{ __('Hotline') }}</div>
                        <h5 class="dashboard-kpi-title">{{ __('Pedidos Pendentes') }}</h5>
                    </div>
                    <span class="dashboard-kpi-icon">
                        <i class="fas fa-exclamation-circle"></i>
                    </span>
                </div>
                <div class="dashboard-kpi-value">{{ $totalPedidosPendentes ?? '0' }}</div>
                <p class="dashboard-kpi-copy">{{ __('Pedidos abertos que ainda precisam de seguimento.') }}</p>
                <span class="dashboard-kpi-hint"><i class="fas fa-arrow-right"></i> {{ __('Ver pedidos pendentes') }}</span>
            </div>
        </a>
    </div>
    <div class="col-md-6 col-xl-3 mb-3">
        <a href="{{ route('backoffice.technical_requests.index', ['estado' => ['agendado']]) }}" class="card text-white dashboard-kpi-card dashboard-card-link kpi-scheduled">
            <div class="card-body">
                <div class="dashboard-kpi-top">
                    <div>
                        <div class="dashboard-kpi-label">{{ __('Hotline') }}</div>
                        <h5 class="dashboard-kpi-title">{{ __('Pedidos Agendados') }}</h5>
                    </div>
                    <span class="dashboard-kpi-icon">
                        <i class="fas fa-calendar-check"></i>
                    </span>
                </div>
                <div class="dashboard-kpi-value">{{ $totalPedidosAgendados ?? '0' }}</div>
                <p class="dashboard-kpi-copy">{{ __('Intervenções já marcadas para acompanhamento.') }}</p>
                <span class="dashboard-kpi-hint"><i class="fas fa-arrow-right"></i> {{ __('Abrir pedidos agendados') }}</span>
            </div>
        </a>
    </div>
    <div class="col-md-6 col-xl-3 mb-3">
        <a href="{{ route('backoffice.technical_requests.index', ['estado' => ['aguarda_peca']]) }}" class="card text-white dashboard-kpi-card dashboard-card-link kpi-awaiting">
            <div class="card-body">
                <div class="dashboard-kpi-top">
                    <div>
                        <div class="dashboard-kpi-label">{{ __('Hotline') }}</div>
                        <h5 class="dashboard-kpi-title">{{ __('Aguarda Peça') }}</h5>
                    </div>
                    <span class="dashboard-kpi-icon">
                        <i class="fas fa-tools"></i>
                    </span>
                </div>
                <div class="dashboard-kpi-value">{{ $totalAguardaPeca ?? '0' }}</div>
                <p class="dashboard-kpi-copy">{{ __('Pedidos bloqueados à espera de material.') }}</p>
                <span class="dashboard-kpi-hint"><i class="fas fa-arrow-right"></i> {{ __('Ver pedidos à espera de peça') }}</span>
            </div>
        </a>
    </div>
    <div class="col-md-6 col-xl-3 mb-3">
        <a href="{{ route('backoffice.technical_requests.index', ['estado' => ['concluido'], 'concluido_em' => now()->format('Y-m-d')]) }}" class="card text-white dashboard-kpi-card dashboard-card-link kpi-done">
            <div class="card-body">
                <div class="dashboard-kpi-top">
                    <div>
                        <div class="dashboard-kpi-label">{{ __('Produtividade') }}</div>
                        <h5 class="dashboard-kpi-title">{{ __('Concluídos Hoje') }}</h5>
                    </div>
                    <span class="dashboard-kpi-icon">
                        <i class="fas fa-check-circle"></i>
                    </span>
                </div>
                <div class="dashboard-kpi-value">{{ $totalConcluidosHoje ?? '0' }}</div>
                <p class="dashboard-kpi-copy">{{ __('Esta semana') }}: {{ $totalConcluidosSemana ?? '0' }} {{ __('pedidos concluídos.') }}</p>
                <span class="dashboard-kpi-hint"><i class="fas fa-arrow-right"></i> {{ __('Abrir concluídos de hoje') }}</span>
            </div>
        </a>
    </div>
    <div class="col-md-6 col-xl-3 mb-3">
        <a href="{{ route('backoffice.task_schedules.minhas', ['filtro' => 'atrasadas']) }}" class="card text-white dashboard-kpi-card dashboard-card-link kpi-overdue">
            <div class="card-body">
                <div class="dashboard-kpi-top">
                    <div>
                        <div class="dashboard-kpi-label">{{ __('Agenda') }}</div>
                        <h5 class="dashboard-kpi-title">{{ __('Tarefas em Atraso') }}</h5>
                    </div>
                    <span class="dashboard-kpi-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </span>
                </div>
                <div class="dashboard-kpi-value">{{ $totalTarefasAtrasadas ?? '0' }}</div>
                <p class="dashboard-kpi-copy">{{ __('Tarefas vencidas que continuam por concluir.') }}</p>
                <span class="dashboard-kpi-hint"><i class="fas fa-arrow-right"></i> {{ __('Abrir a minha agenda') }}</span>
            </div>
        </a>
    </div>
</div>

{{-- Serviço dos técnicos hoje: por técnico, cliente, loja e avaria --}}
@if(($servicoHoje ?? collect())->isNotEmpty())
<style>
    .sv-grelha { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: .75rem; padding: .9rem; }
    .sv-tec { border: 1px solid #e3e9f1; border-top: 4px solid var(--c); border-radius: 12px; background: #fff; overflow: hidden; }
    .sv-tec-cab { display: flex; align-items: center; gap: .5rem; padding: .55rem .75rem; background: #f7f9fc; border-bottom: 1px solid #eef2f7; }
    .sv-bola { flex: 0 0 28px; height: 28px; border-radius: 50%; display: grid; place-items: center; background: var(--c); color: #fff; font-size: .68rem; font-weight: 800; }
    .sv-nome { font-weight: 800; color: #132238; flex: 1; }
    .sv-n { font-size: .75rem; font-weight: 700; color: #64748b; }
    .sv-aus { font-size: .7rem; font-weight: 800; padding: .1rem .5rem; border-radius: 999px; background: #fff4cc; color: #8a5a00; border: 1px solid #f0c36d; }
    .sv-pedido { display: block; padding: .5rem .75rem; border-bottom: 1px solid #f1f4f8; text-decoration: none !important; color: inherit; }
    .sv-pedido:last-child { border-bottom: 0; }
    .sv-pedido:hover { background: #f7faff; }
    .sv-loja { display: flex; align-items: center; flex-wrap: wrap; gap: .35rem; font-weight: 700; color: #132238; font-size: .86rem; }
    .sv-avaria { color: #475569; font-size: .8rem; margin-top: 2px; }
    /* Concluído: a verde */
    .sv-pedido.feito { background: #e8f6ee; border-left: 4px solid #198754; }
    .sv-pedido.feito:hover { background: #dcf1e5; }
    .sv-pedido.feito .sv-loja { color: #146c43; }
    .sv-pedido.feito .sv-avaria { color: #2f7a52; }
    .sv-ok { color: #198754; margin-left: auto; }
    .sv-vazio { padding: .7rem .75rem; color: #94a3b8; font-size: .82rem; }
</style>
<div class="row mt-2 mb-4">
    <div class="col-12">
        <div class="card dashboard-section-card">
            <div class="card-header bg-primary text-white">
                <strong>{{ __('Serviço dos técnicos hoje') }}</strong>
                <span class="dashboard-section-subtitle">{{ __('Cliente e loja de cada pedido marcado para hoje. Passe o rato por cima para ver a avaria.') }}</span>
            </div>
            <div class="sv-grelha">
                @foreach($servicoHoje as $tec)
                    <div class="sv-tec" style="--c: {{ $tec['cor'] }}">
                        <div class="sv-tec-cab">
                            <span class="sv-bola">{{ $tec['iniciais'] }}</span>
                            <span class="sv-nome">{{ $tec['nome'] }}</span>
                            @if($tec['ausencia'])<span class="sv-aus">{{ $tec['ausencia'] }}</span>@endif
                            @if($tec['pedidos']->count())<span class="sv-n">{{ $tec['pedidos']->count() }}</span>@endif
                        </div>
                        @forelse($tec['pedidos'] as $pedidoHoje)
                            <a href="{{ route('backoffice.technical_requests.show', $pedidoHoje->id) }}" class="sv-pedido {{ $pedidoHoje->isConcluido() ? 'feito' : '' }}"
                               title="{{ __('Avaria') }}: {{ \Illuminate\Support\Str::limit($pedidoHoje->descricao_problema ?: __('Sem descrição'), 200) }}">
                                <div class="sv-loja">
                                    @include('backoffice.partials.insignia', ['store' => $pedidoHoje->store])
                                    <span>{{ $pedidoHoje->store->codigo_loja ?? '' }} {{ $pedidoHoje->store->nome_loja ?? '—' }}</span>
                                    @if($pedidoHoje->isConcluido())<i class="fas fa-check-circle sv-ok" title="{{ __('Concluído') }}"></i>@endif
                                </div>
                            </a>
                        @empty
                            <div class="sv-vazio">{{ $tec['ausencia'] ? '' : __('Sem pedidos marcados hoje') }}</div>
                        @endforelse
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endif

{{-- Instalações nas próximas semanas: a pré-visita já está feita? (documento anexado na instalação ou pedido "Pré-Visita" na HotLine) --}}
@if(($instalacoesBreve ?? collect())->isNotEmpty())
@php
    $semPreVisita = $instalacoesBreve->filter(fn ($i) => $i->preVisitaInfo['estado'] === 'falta')->count();
@endphp
<div class="row mt-4 dashboard-compact">
    <div class="col-12">
        <div class="card dashboard-section-card">
            <div class="card-header bg-warning text-dark d-flex flex-wrap align-items-center justify-content-between" style="gap: .5rem">
                <div>
                    <strong><i class="fa fa-tools mr-1"></i>{{ __('Instalações nas próximas :n semanas', ['n' => intdiv($diasAvisoInstalacao, 7)]) }}</strong>
                    <span class="dashboard-section-subtitle">{{ __('Confirme que a pré-visita está feita antes de cada instalação.') }}</span>
                </div>
                @if($semPreVisita)
                    <span class="badge badge-danger" style="font-size: .85rem">{{ $semPreVisita === 1 ? __('1 sem pré-visita') : __(':n sem pré-visita', ['n' => $semPreVisita]) }}</span>
                @else
                    <span class="badge badge-success" style="font-size: .85rem"><i class="fa fa-check mr-1"></i>{{ __('Todas com pré-visita') }}</span>
                @endif
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-striped mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('Data') }}</th>
                                <th>{{ __('Loja') }}</th>
                                <th>{{ __('Equipa Técnica') }}</th>
                                <th>{{ __('Pré-Visita') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($instalacoesBreve as $instalacao)
                                @php
                                    $diaInstalacao = \Carbon\Carbon::parse($instalacao->scheduled_date);
                                    $faltamDias = (int) \Carbon\Carbon::today()->diffInDays($diaInstalacao, false);
                                    $pv = $instalacao->preVisitaInfo;
                                @endphp
                                <tr>
                                    <td class="text-nowrap align-middle">
                                        <strong>{{ $diaInstalacao->format('d/m') }}</strong> {{ ucfirst($diaInstalacao->translatedFormat('D')) }}
                                        <div class="small {{ $faltamDias <= 3 ? 'text-danger font-weight-bold' : 'text-muted' }}">
                                            {{ $faltamDias === 0 ? __('Hoje') : ($faltamDias === 1 ? __('Amanhã') : __('daqui a :n dias', ['n' => $faltamDias])) }}
                                        </div>
                                    </td>
                                    <td class="align-middle">
                                        <strong>{{ $instalacao->store->codigo_loja ?? '' }}</strong> {{ $instalacao->store->nome_loja ?? '—' }}
                                        @include('backoffice.partials.insignia', ['store' => $instalacao->store])
                                    </td>
                                    <td class="align-middle">{{ $instalacao->team->nome ?? '—' }}</td>
                                    <td class="align-middle text-nowrap">
                                        @if($pv['estado'] === 'feita')
                                            <span class="badge badge-success"><i class="fa fa-check-circle mr-1"></i>{{ __('Pré-visita feita') }}</span>
                                        @elseif($pv['estado'] === 'marcada')
                                            <span class="badge badge-primary"><i class="fa fa-calendar-check mr-1"></i>{{ __('Pré-visita marcada') }}</span>
                                        @elseif($pv['estado'] === 'por_marcar')
                                            <span class="badge badge-warning"><i class="fa fa-clock mr-1"></i>{{ __('Pré-visita por marcar') }}</span>
                                        @else
                                            <span class="badge badge-danger"><i class="fa fa-exclamation-triangle mr-1"></i>{{ __('Falta pré-visita') }}</span>
                                        @endif
                                        @if($pv['data'])
                                            <span class="small text-muted ml-1">{{ \Carbon\Carbon::parse($pv['data'])->format('d/m') }}</span>
                                        @endif
                                        @if($pv['origem'])
                                            <div class="small text-muted">{{ $pv['origem'] === 'documento' ? __('Documento anexado') : __('Pedido na HotLine') }}</div>
                                        @endif
                                    </td>
                                    <td class="align-middle text-right text-nowrap">
                                        @if($pv['origem'] === 'documento')
                                            <a href="{{ $pv['link'] }}" target="_blank" class="btn btn-sm btn-outline-success"><i class="fa fa-file mr-1"></i>{{ __('Ver documento') }}</a>
                                        @elseif($pv['origem'] === 'hotline')
                                            <a href="{{ $pv['link'] }}" class="btn btn-sm btn-outline-secondary">{{ __('Ver pedido') }}</a>
                                        @else
                                            <a href="{{ route('backoffice.installations.edit', $instalacao->id) }}#pre-visita" class="btn btn-sm btn-success" title="{{ __('Anexar o documento da pré-visita na instalação') }}">
                                                <i class="fa fa-paperclip mr-1"></i>{{ __('Anexar documento') }}
                                            </a>
                                            <a href="{{ route('backoffice.technical_requests.create', ['store_id' => $instalacao->store_id, 'tipo_servico' => 'pre_visita']) }}" class="btn btn-sm btn-outline-danger" title="{{ __('Criar um pedido de pré-visita na HotLine (para um técnico)') }}">
                                                <i class="fa fa-plus mr-1"></i>{{ __('Pedido HotLine') }}
                                            </a>
                                        @endif
                                        <a href="{{ route('backoffice.installations.show', $instalacao->id) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Ver instalação') }}"><i class="fa fa-eye"></i></a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

<div class="row mt-4 dashboard-compact">
    <div class="col-lg-7 mb-4">
            <div class="card dashboard-section-card">
                <div class="card-header bg-danger text-white">
                <strong>{{ __('Pedidos Prioritários') }}</strong>
                <span class="dashboard-section-subtitle">{{ __('Pedidos que merecem acompanhamento mais rápido pela prioridade, estado e antiguidade.') }}</span>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm table-striped mb-0 dashboard-priority-table">
                    <thead>
                        <tr>
                            <th>{{ __('Pedido') }}</th>
                            <th>{{ __('Estado') }}</th>
                            <th>{{ __('Responsável') }}</th>
                            <th>{{ __('Urgência') }}</th>
                            <th class="text-right">{{ __('Ação') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pedidosPrioritarios as $pedidoPrioritario)
                        <tr>
                            <td>
                                {{ $pedidoPrioritario->store->codigo_loja ?? '-' }} - {{ $pedidoPrioritario->store->nome_loja ?? '-' }}
                                <div class="small text-muted">{{ \Illuminate\Support\Str::limit($pedidoPrioritario->descricao_problema, 55) }}</div>
                                <div class="dashboard-mini-meta">
                                    <span class="badge badge-light">{{ __('Aberto') }} {{ \Carbon\Carbon::parse($pedidoPrioritario->data_pedido)->diffForHumans() }}</span>
                                    @if($pedidoPrioritario->data_agendamento)
                                        <span class="badge badge-info">{{ __('Agendado') }} {{ \Carbon\Carbon::parse($pedidoPrioritario->data_agendamento)->format('d/m H:i') }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <span class="badge
                                    @switch($pedidoPrioritario->estado)
                                        @case('pendente') bg-warning text-dark @break
                                        @case('agendado') bg-info text-white @break
                                        @case('aguarda_peca') bg-danger text-white @break
                                        @default bg-secondary
                                    @endswitch">
                                    {{ __(ucfirst(str_replace('_', ' ', $pedidoPrioritario->estado))) }}
                                </span>
                            </td>
                            <td>
                                @if($pedidoPrioritario->assignedTechnician)
                                    <div class="font-weight-bold">{{ $pedidoPrioritario->assignedTechnician->name ?? $pedidoPrioritario->assignedTechnician->email }}</div>
                                    <div class="small text-muted">{{ $pedidoPrioritario->assignedPersonTypeLabel() }}</div>
                                @else
                                    <span class="badge badge-light">{{ __('Por atribuir') }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge
                                    @switch($pedidoPrioritario->prioridade)
                                        @case('alta') bg-danger text-white @break
                                        @case('media') bg-warning text-dark @break
                                        @case('baixa') bg-info text-white @break
                                        @default bg-secondary
                                    @endswitch">
                                    {{ __(ucfirst($pedidoPrioritario->prioridade)) }}
                                </span>
                                <div class="small text-muted mt-1">{{ \Carbon\Carbon::parse($pedidoPrioritario->data_pedido)->format('d/m/Y H:i') }}</div>
                            </td>
                            <td class="text-right">
                                <a href="{{ route('backoffice.technical_requests.show', $pedidoPrioritario->id) }}" class="btn btn-outline-secondary btn-sm">
                                    {{ __('Abrir') }}
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="dashboard-empty-state">{{ __('Sem pedidos críticos neste momento.') }}</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white text-right">
                <a href="{{ route('backoffice.technical_requests.index') }}" class="btn btn-outline-secondary btn-sm">
                    {{ __('Ver todos os pedidos') }} <i class="fa fa-arrow-right ml-1"></i>
                </a>
            </div>
        </div>
    </div>
    <div class="col-lg-5 mb-4">
        <div class="card dashboard-section-card h-100">
            <div class="card-header bg-info text-white">
                <strong>{{ __('Agenda de Hoje e Próximos Dias') }}</strong>
                <span class="dashboard-section-subtitle">{{ __('Destaque para tarefas de hoje, amanhã e tarefas já em atraso.') }}</span>
            </div>
            <div class="card-body">
                @forelse($proximosAgendamentos->take(6) as $agendamento)
                    <div class="dashboard-agenda-item">
                        <div class="font-weight-bold">
                            {{ $agendamento->task->title ?? __('Tarefa') }}
                            @if($agendamento->isOverdue ?? false)
                                <span class="badge badge-danger ml-2">{{ __('Em atraso') }}</span>
                            @elseif(isset($agendamento->data_limite) && \Carbon\Carbon::parse($agendamento->data_limite)->isToday())
                                <span class="badge badge-warning ml-2">{{ __('Hoje') }}</span>
                            @elseif(isset($agendamento->data_limite) && \Carbon\Carbon::parse($agendamento->data_limite)->isTomorrow())
                                <span class="badge badge-info ml-2">{{ __('Amanhã') }}</span>
                            @endif
                        </div>
                        <div class="text-muted small mt-1">
                            @if($agendamento->data_limite)
                                {{ \Carbon\Carbon::parse($agendamento->data_limite)->format('d/m/Y') }}
                            @elseif($agendamento->initial_date)
                                {{ \Carbon\Carbon::parse($agendamento->initial_date)->format('d/m/Y') }}
                            @endif
                            @if($agendamento->hora_limite)
                                {{ __('às') }} {{ \Carbon\Carbon::parse($agendamento->hora_limite)->format('H:i') }}
                            @endif
                        </div>
                        @if($agendamento->description)
                            <div class="small text-muted mt-2">{{ \Illuminate\Support\Str::limit($agendamento->description, 90) }}</div>
                        @endif
                    </div>
                @empty
                    <div class="dashboard-empty-state">{{ __('Sem agendamentos próximos.') }}</div>
                @endforelse
            </div>
            <div class="card-footer bg-white text-right">
                <a href="{{ route('backoffice.task_schedules.minhas') }}" class="btn btn-outline-secondary btn-sm">
                    {{ __('Ver agenda completa') }} <i class="fa fa-arrow-right ml-1"></i>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@section('foot-scripts')
@endsection
