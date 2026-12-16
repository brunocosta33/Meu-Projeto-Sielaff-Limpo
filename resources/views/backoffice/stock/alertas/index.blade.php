@extends('layouts.backoffice_master')

@section('head-meta')
<title>{{ config('app.name') }} - {{ __('Alertas de stock') }}</title>
@endsection

@section('content')
<div class="row">@include('flash::message')</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body d-flex flex-column flex-lg-row justify-content-between align-items-lg-center" style="gap: .75rem">
        <div>
            <h3 class="mb-1">{{ __('Alertas de stock') }}</h3>
            <p class="text-muted mb-0">{{ __('Peças que os técnicos gastaram sem as terem no stock da carrinha. Ficam registadas na mesma; aqui vê-se o que falta acertar.') }}</p>
        </div>
        <div class="d-flex flex-wrap" style="gap: .5rem">
            @if($porVer)
                <form method="POST" action="{{ route('backoffice.stock.alertas.vistos') }}">
                    @csrf
                    <button class="btn btn-outline-success"><i class="fas fa-check-double mr-1"></i>{{ __('Marcar todos como vistos') }}</button>
                </form>
            @endif
            <a href="{{ route('backoffice.stock.technicians.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-truck-loading mr-1"></i>{{ __('Stock por técnico') }}
            </a>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="text-muted small">
                {{ trans_choice('{0} Nenhum alerta por ver.|{1} :n alerta por ver.|[2,*] :n alertas por ver.', $porVer, ['n' => $porVer]) }}
            </div>
            <a href="{{ route('backoffice.stock.alertas.index', $todos ? [] : ['todos' => 1]) }}" class="small">
                {{ $todos ? __('Ver só os últimos 30 dias') : __('Ver todos') }}
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size: .9rem">
                <thead>
                    <tr>
                        <th>{{ __('Data') }}</th>
                        <th>{{ __('Técnico') }}</th>
                        <th>{{ __('Peça') }}</th>
                        <th class="text-right">{{ __('Gastou') }}</th>
                        <th class="text-right">{{ __('Tinha') }}</th>
                        <th class="text-right">{{ __('Faltaram') }}</th>
                        <th>{{ __('Onde') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($alertas as $alerta)
                        <tr @if(!$alerta->visto_em) style="background: #fff7ed" @endif>
                            <td class="text-nowrap">{{ $alerta->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $alerta->tecnico->name ?? '—' }}</td>
                            <td>
                                <strong>{{ $alerta->item->reference ?? '—' }}</strong>
                                <div class="small text-muted">{{ $alerta->item->name ?? '' }}</div>
                            </td>
                            <td class="text-right">{{ $alerta->quantidade }}</td>
                            <td class="text-right">{{ $alerta->tinha }}</td>
                            <td class="text-right text-danger font-weight-bold">{{ $alerta->emFalta() }}</td>
                            <td class="text-nowrap">
                                @if($alerta->technical_request_id)
                                    <a href="{{ route('backoffice.technical_requests.show', $alerta->technical_request_id) }}">{{ $alerta->origem }}</a>
                                @else
                                    {{ $alerta->origem ?? '—' }}
                                @endif
                            </td>
                            <td class="text-right text-nowrap">
                                @if($alerta->visto_em)
                                    <span class="small text-muted" title="{{ $alerta->vistoPor->name ?? '' }}"><i class="fas fa-check"></i> {{ __('Visto') }} {{ $alerta->visto_em->format('d/m') }}</span>
                                @else
                                    <form method="POST" action="{{ route('backoffice.stock.alertas.visto', $alerta) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-success"><i class="fas fa-check mr-1"></i>{{ __('Visto') }}</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">{{ __('Não há alertas de stock.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $alertas->links() }}</div>
    </div>
</div>
@endsection
