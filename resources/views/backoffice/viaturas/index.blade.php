@extends('layouts.backoffice_master')

@section('head-meta')
    <title>{{ config('app.name') }} - {{ __('Viaturas') }}</title>
@endsection

@section('content')
<style>
    .vt-card { border: 0; border-radius: 16px; box-shadow: 0 6px 18px rgba(15, 23, 42, .06); margin-bottom: 1rem; }
    .vt-mes { display: inline-flex; align-items: center; gap: .5rem; }
    .vt-mes h4 { margin: 0; font-weight: 800; color: #0f172a; }
    .vt-resumo { display: flex; flex-wrap: wrap; gap: .5rem; }
    .vt-resumo span { border-radius: 999px; padding: .3rem .8rem; font-weight: 700; font-size: .85rem; background: #f1f5f9; color: #334155; }
    .vt-resumo .falta { background: #fee2e2; color: #991b1b; }
    .vt-resumo .problema { background: #ffedd5; color: #9a3412; }
    .vt-resumo .feito { background: #dcfce7; color: #166534; }
    .vt-tabela th { font-size: .74rem; text-transform: uppercase; color: #64748b; border-top: 0; white-space: nowrap; }
    .vt-tabela td { vertical-align: middle; font-size: .9rem; }
    .vt-matricula { font-weight: 800; color: #0f172a; letter-spacing: .02em; white-space: nowrap; }
    .vt-km { font-weight: 800; color: #0f172a; white-space: nowrap; }
    .vt-feitos { color: #1f6fd1; font-weight: 700; font-size: .8rem; white-space: nowrap; }
    .vt-inativa td { opacity: .55; }
    @media (max-width: 767.98px) {
        .vt-tabela thead { display: none; }
        .vt-tabela tr { display: block; border: 1px solid #e6ecf3; border-radius: 12px; padding: .5rem .7rem; margin-bottom: .6rem; }
        .vt-tabela td { display: block; border: 0; padding: .2rem 0; }
    }
</style>

<div class="row">@include('flash::message')</div>

<div class="card vt-card">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: .6rem">
            <div class="vt-mes">
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('backoffice.viaturas.index', ['mes' => $mes->copy()->subMonth()->format('Y-m')]) }}"><i class="fa fa-chevron-left"></i></a>
                <h4><i class="fas fa-car text-primary"></i> {{ __('Viaturas') }} · {{ \Illuminate\Support\Str::ucfirst($mes->translatedFormat('F Y')) }}</h4>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('backoffice.viaturas.index', ['mes' => $mes->copy()->addMonth()->format('Y-m')]) }}"><i class="fa fa-chevron-right"></i></a>
            </div>
            <div class="d-flex flex-wrap" style="gap: .4rem">
                <a href="{{ route('backoffice.viaturas.pdf_mes', ['mes' => $mes->format('Y-m')]) }}" target="_blank" class="btn btn-outline-danger"><i class="fas fa-file-pdf"></i> {{ __('PDF do mês') }}</a>
                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#vt-viatura" data-nova><i class="fas fa-plus"></i> {{ __('Nova viatura') }}</button>
            </div>
        </div>

        {{-- A partir do dia 25, no mês atual: quem ainda não fez o registo mensal --}}
        @if($mes->isSameMonth(now()) && ($emFalta = \App\Models\Viatura::emFaltaNoMes())->isNotEmpty())
            <div class="mb-3" style="padding: .7rem 1rem; border-radius: 12px; background: #fee2e2; border: 1px solid #fca5a5; color: #991b1b">
                <div style="font-weight: 800"><i class="fas fa-exclamation-circle"></i>
                    {{ trans_choice('{1} Falta o registo deste mês a :n viatura.|[2,*] Falta o registo deste mês a :n viaturas.', $emFalta->count(), ['n' => $emFalta->count()]) }}
                    {{ \App\Models\Viatura::prazoDoMes() }}
                </div>
                <div style="font-size: .88rem; margin-top: .25rem">
                    {{ $emFalta->map(fn ($v) => $v->matricula . ' — ' . ($v->tecnico->name ?? '?'))->implode(' · ') }}
                </div>
            </div>
        @endif

        @php($ativas = $viaturas->where('ativa', true))
        @php($comRegisto = $ativas->filter(fn ($v) => $registos->has($v->id)))
        <div class="vt-resumo mb-3">
            <span>{{ trans_choice('{0} sem viaturas|{1} :n viatura|[2,*] :n viaturas', $ativas->count(), ['n' => $ativas->count()]) }}</span>
            <span class="feito"><i class="fas fa-check"></i> {{ trans_choice('{0} nenhum registo|{1} :n registo feito|[2,*] :n registos feitos', $comRegisto->count(), ['n' => $comRegisto->count()]) }}</span>
            @if($ativas->count() - $comRegisto->count())
                <span class="falta"><i class="fas fa-exclamation-circle"></i> {{ trans_choice('{1} :n em falta|[2,*] :n em falta', $ativas->count() - $comRegisto->count(), ['n' => $ativas->count() - $comRegisto->count()]) }}</span>
            @endif
            @if($n = $comRegisto->filter(fn ($v) => $registos[$v->id]->temProblemas())->count())
                <span class="problema"><i class="fas fa-exclamation-triangle"></i> {{ trans_choice('{1} :n com problemas|[2,*] :n com problemas', $n, ['n' => $n]) }}</span>
            @endif
        </div>

        <div class="table-responsive">
            <table class="table vt-tabela mb-0">
                <thead>
                    <tr><th>{{ __('Viatura') }}</th><th>{{ __('Atribuída a') }}</th><th>{{ __('Quilómetros') }}</th><th>{{ __('Checklist') }}</th><th>{{ __('Anomalia') }}</th><th>{{ __('Fotografias') }}</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse($viaturas as $viatura)
                        <tr class="{{ $viatura->ativa ? '' : 'vt-inativa' }}">
                            <td>
                                <span class="vt-matricula">{{ $viatura->matricula }}</span>
                                @if($viatura->modelo)<div class="small text-muted">{{ $viatura->modelo }}</div>@endif
                                @if(!$viatura->ativa)<span class="badge badge-secondary">{{ __('Inativa') }}</span>@endif
                            </td>
                            <td>{{ $viatura->tecnico->name ?? '—' }}</td>
                            @if($registo = $registos->get($viatura->id))
                                <td>
                                    <span class="vt-km">{{ number_format($registo->km, 0, ',', ' ') }} km</span>
                                    @if($anterior = $anteriores->get($viatura->id))
                                        <div class="vt-feitos">{{ __('+:n km neste mês', ['n' => number_format($registo->km - $anterior->km, 0, ',', ' ')]) }}</div>
                                    @endif
                                    <div class="small text-muted">{{ $registo->updated_at->format('d/m/Y') }} · {{ $registo->tecnico->name ?? '' }}</div>
                                </td>
                                <td>@include('backoffice.viaturas.partials.checklist', ['registo' => $registo])</td>
                                <td class="small">{{ $registo->anomalia ? \Illuminate\Support\Str::limit($registo->anomalia, 80) : '—' }}</td>
                                <td>@include('backoffice.viaturas.partials.fotos', ['registo' => $registo])</td>
                            @elseif($viatura->ativa)
                                <td colspan="4"><span class="badge" style="background: #fee2e2; color: #991b1b"><i class="fas fa-exclamation-circle"></i> {{ __('Falta o registo deste mês') }}</span></td>
                            @else
                                <td colspan="4" class="text-muted small">—</td>
                            @endif
                            <td class="text-right text-nowrap">
                                @if($registo)
                                    <a href="{{ route('backoffice.viaturas.registo.pdf', $registo) }}" target="_blank" class="btn btn-sm btn-outline-danger" title="PDF"><i class="fas fa-file-pdf"></i></a>
                                @endif
                                <a href="{{ route('backoffice.viaturas.historico', $viatura) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Histórico') }}"><i class="fas fa-history"></i></a>
                                <button type="button" class="btn btn-sm btn-link text-secondary" title="{{ __('Editar') }}" data-toggle="modal" data-target="#vt-viatura"
                                        data-action="{{ route('backoffice.viaturas.update', $viatura) }}" data-matricula="{{ $viatura->matricula }}" data-modelo="{{ $viatura->modelo }}"
                                        data-tecnico="{{ $viatura->user_id }}" data-ativa="{{ $viatura->ativa ? 1 : 0 }}" data-obs="{{ $viatura->observacoes }}"><i class="fa fa-edit"></i></button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">{{ __('Ainda não há viaturas. Registe a primeira em «Nova viatura».') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Nova viatura / editar viatura --}}
<div class="modal fade" id="vt-viatura" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form method="POST" action="{{ route('backoffice.viaturas.store') }}" class="modal-content" id="vt-viatura-form" data-nova-action="{{ route('backoffice.viaturas.store') }}">
            @csrf
            <input type="hidden" name="_method" value="POST" id="vt-metodo">
            <div class="modal-header">
                <h5 class="modal-title" id="vt-titulo"><i class="fas fa-car text-primary"></i> {{ __('Nova viatura') }}</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                @if($errors->any())
                    <div class="alert alert-danger small py-2">@foreach($errors->all() as $erro)<div>{{ $erro }}</div>@endforeach</div>
                @endif
                <div class="form-row">
                    <div class="form-group col-sm-5">
                        <label class="small mb-1">{{ __('Matrícula') }}</label>
                        <input type="text" name="matricula" id="vt-matricula" class="form-control text-uppercase" maxlength="20" required placeholder="AA-00-BB" value="{{ old('matricula') }}">
                    </div>
                    <div class="form-group col-sm-7">
                        <label class="small mb-1">{{ __('Modelo') }} <span class="text-muted">({{ __('opcional') }})</span></label>
                        <input type="text" name="modelo" id="vt-modelo" class="form-control" maxlength="100" placeholder="Ex.: Renault Kangoo" value="{{ old('modelo') }}">
                    </div>
                </div>
                <div class="form-group">
                    <label class="small mb-1">{{ __('Atribuída a') }}</label>
                    <select name="user_id" id="vt-tecnico" class="form-control">
                        <option value="">{{ __('-- Ninguém --') }}</option>
                        @foreach($pessoas as $grupo => $lista)
                            @if($lista->isNotEmpty())
                                <optgroup label="{{ __($grupo) }}">
                                    @foreach($lista as $pessoa)
                                        <option value="{{ $pessoa->id }}" @selected(old('user_id') == $pessoa->id)>{{ $pessoa->name }}@if($pessoa->funcao) — {{ __($pessoa->funcao) }}@endif</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="small mb-1">{{ __('Observações') }} <span class="text-muted">({{ __('opcional') }})</span></label>
                    <textarea name="observacoes" id="vt-obs" class="form-control" rows="2">{{ old('observacoes') }}</textarea>
                </div>
                <div class="custom-control custom-checkbox">
                    <input type="hidden" name="ativa" value="0">
                    <input type="checkbox" name="ativa" value="1" class="custom-control-input" id="vt-ativa" checked>
                    <label class="custom-control-label" for="vt-ativa">{{ __('Em uso (os técnicos registam-na todos os meses)') }}</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">{{ __('Cancelar') }}</button>
                <button type="submit" class="btn btn-primary">{{ __('Gravar') }}</button>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (!window.jQuery) { return; }
        var textos = { nova: @json(__('Nova viatura')), editar: @json(__('Editar viatura')) };
        $('#vt-viatura').on('show.bs.modal', function (e) {
            var b = $(e.relatedTarget), f = document.getElementById('vt-viatura-form');
            if (!b.length) { return; }
            var nova = b.is('[data-nova]');
            f.action = nova ? f.dataset.novaAction : b.data('action');
            document.getElementById('vt-metodo').value = nova ? 'POST' : 'PUT';
            document.getElementById('vt-titulo').lastChild.textContent = ' ' + (nova ? textos.nova : textos.editar);
            document.getElementById('vt-matricula').value = nova ? '' : b.data('matricula');
            document.getElementById('vt-modelo').value = nova ? '' : (b.data('modelo') || '');
            document.getElementById('vt-tecnico').value = nova ? '' : (b.data('tecnico') || '');
            document.getElementById('vt-obs').value = nova ? '' : (b.data('obs') || '');
            document.getElementById('vt-ativa').checked = nova ? true : String(b.data('ativa')) === '1';
        });
        @if($errors->any()) $('#vt-viatura').modal('show'); @endif
    });
</script>
@endsection
