@extends('layouts.backoffice_master')

@section('head-meta')
    <title>{{ config('app.name') }} - {{ __('Viatura') }} {{ $viatura->matricula }}</title>
@endsection

@section('content')
<div class="row">@include('flash::message')</div>

<div class="card border-0 shadow-sm" style="border-radius: 16px">
    <div class="card-body">
        <a href="{{ $gere ? route('backoffice.viaturas.index') : route('backoffice.minha_viatura.index') }}" class="small text-muted"><i class="fas fa-arrow-left"></i> {{ $gere ? __('Viaturas') : __('A Minha Viatura') }}</a>
        <h4 class="mt-1" style="font-weight: 800"><i class="fas fa-car text-primary"></i> {{ $viatura->matricula }}
            @if($viatura->modelo)<small class="text-muted">{{ $viatura->modelo }}</small>@endif
        </h4>
        <p class="text-muted small mb-3">{{ __('Atribuída a') }}: <b>{{ $viatura->tecnico->name ?? '—' }}</b> · {{ trans_choice('{0} sem registos|{1} :n registo|[2,*] :n registos', $registos->count(), ['n' => $registos->count()]) }}</p>

        <div class="table-responsive">
            <table class="table" style="font-size: .9rem">
                <thead><tr><th>{{ __('Mês') }}</th><th>{{ __('Quilómetros') }}</th><th>{{ __('Checklist') }}</th><th>{{ __('Anomalia') }}</th><th>{{ __('Fotografias') }}</th><th></th></tr></thead>
                <tbody>
                    @forelse($registos as $i => $r)
                        <tr>
                            <td class="text-nowrap"><b>{{ \Illuminate\Support\Str::ucfirst($r->mes->translatedFormat('F Y')) }}</b><div class="small text-muted">{{ $r->updated_at->format('d/m/Y') }} · {{ $r->tecnico->name ?? '' }}</div></td>
                            <td class="text-nowrap"><b>{{ number_format($r->km, 0, ',', ' ') }} km</b>
                                @if($seguinte = $registos->get($i + 1))<div class="small" style="color: #1f6fd1; font-weight: 700">{{ __('+:n km neste mês', ['n' => number_format($r->km - $seguinte->km, 0, ',', ' ')]) }}</div>@endif
                            </td>
                            <td>@include('backoffice.viaturas.partials.checklist', ['registo' => $r])</td>
                            <td class="small">{{ $r->anomalia ?: '—' }}</td>
                            <td>@include('backoffice.viaturas.partials.fotos', ['registo' => $r])</td>
                            <td class="text-right"><a href="{{ route('backoffice.viaturas.registo.pdf', $r) }}" target="_blank" class="btn btn-sm btn-outline-danger"><i class="fas fa-file-pdf"></i> PDF</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">{{ __('Ainda não há registos desta viatura.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
