@extends('layouts.backoffice_master')

@section('head-meta')
    <title>{{ config('app.name') }} - {{ $gere ? __('Guias e Consumos') : __('A Minha Guia') }}</title>
@endsection

@section('content')
<style>
    .gu-topo h4 { font-weight: 800; color: #1e293b; }
    .gu-topo p { max-width: 52rem; }
    .gu-tec { border: 0; border-radius: 16px; box-shadow: 0 6px 18px rgba(15, 23, 42, .06); margin-bottom: 1rem; }
    .gu-tec-nome { display: flex; align-items: center; gap: .6rem; font-weight: 800; color: #1e293b; font-size: 1.05rem; margin-bottom: .75rem; }
    .gu-bola { width: 34px; height: 34px; border-radius: 50%; display: grid; place-items: center; background: #1f6fd1; color: #fff; font-size: .78rem; font-weight: 800; }
    .gu-aberta { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .6rem; padding: .75rem .9rem; border-radius: 12px;
                 background: #f3fbf6; border: 1px solid #cdebd9; }
    .gu-codigo { font-weight: 800; font-size: 1.05rem; color: #14532d; }
    .gu-info { color: #64748b; font-size: .85rem; }
    .gu-acoes { display: flex; flex-wrap: wrap; gap: .35rem; }
    .gu-antigas { margin-top: .75rem; }
    .gu-antigas summary { cursor: pointer; color: #475569; font-weight: 700; font-size: .88rem; }
    .gu-antigas table { margin: .5rem 0 0; font-size: .86rem; }
    .gu-sem { border-left: 4px solid #f59e0b; }
</style>

<div class="row">@include('flash::message')</div>

<div class="card border-0 shadow-sm mb-3 gu-topo">
    <div class="card-body d-flex flex-wrap align-items-center justify-content-between">
        <div class="mb-2 mb-md-0">
            <h4 class="mb-1"><i class="fas fa-file-invoice text-primary"></i> {{ $gere ? __('Guias e Consumos') : __('A Minha Guia') }}</h4>
            <p class="text-muted small mb-0">
                {{ __('Cada técnico tem uma guia aberta: o PDF da guia e o Excel «Saída de stock», que se preenche sozinho com as peças gastas nos pedidos. Ao criar uma guia nova, a anterior fecha e o Excel dela fica gravado.') }}
            </p>
        </div>
        @if($gere)
            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#gu-nova"><i class="fas fa-plus mr-1"></i> {{ __('Nova guia') }}</button>
        @endif
    </div>
</div>

@if($gere && $semGuia->isNotEmpty())
    <div class="card border-0 shadow-sm mb-3 gu-sem">
        <div class="card-body py-3">
            <div class="font-weight-bold text-warning mb-1"><i class="fas fa-exclamation-circle"></i>
                {{ trans_choice('{1} :n peça gasta ainda sem guia|[2,*] :n peças gastas ainda sem guia', $semGuia->count(), ['n' => $semGuia->count()]) }}
            </div>
            <div class="small text-muted mb-2">{{ __('O técnico não tinha guia aberta quando o pedido foi concluído. Entram na próxima guia que criar para ele.') }}</div>
            @foreach($semGuia->groupBy(fn ($c) => $c->tecnicoId()) as $doTecnico)
                <div class="small">
                    <strong>{{ $doTecnico->first()->pedido?->assignedTechnician?->name ?? __('Sem técnico') }}</strong>:
                    @foreach($doTecnico as $consumo)
                        {{ $consumo->quantidadeLegivel() }}&times; {{ $consumo->referencia }}@if($consumo->pedido) (<a href="{{ route('backoffice.technical_requests.show', $consumo->technical_request_id) }}">#{{ $consumo->technical_request_id }}</a>)@endif{{ $loop->last ? '' : ' ·' }}
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
@endif

@forelse($porTecnico as $guias)
    @php($tecnico = $guias->first()->tecnico)
    @php($aberta = $guias->first(fn ($g) => $g->isAberta()))
    @php($antigas = $guias->reject(fn ($g) => $g->isAberta()))
    <div class="card gu-tec">
        <div class="card-body">
            <div class="gu-tec-nome">
                <span class="gu-bola">{{ \App\Services\HotlineChecklist::iniciais($tecnico->name ?? '?') }}</span>
                {{ $tecnico->name ?? __('Técnico apagado') }}
            </div>

            @if($aberta)
                <div class="gu-aberta">
                    <div>
                        <span class="badge badge-success mr-1">{{ __('Aberta') }}</span>
                        <a href="{{ route('backoffice.guias.show', $aberta) }}" class="gu-codigo">{{ $aberta->codigo }}</a>
                        <div class="gu-info">
                            {{ __('desde :data', ['data' => $aberta->created_at->format('d/m/Y')]) }}
                            @if($aberta->viatura) · {{ __('Viatura') }} {{ $aberta->viatura }}@endif
                            · {{ trans_choice('{0} ainda sem peças|{1} :n peça|[2,*] :n peças', $aberta->consumos_count, ['n' => $aberta->consumos_count]) }}
                        </div>
                    </div>
                    <div class="gu-acoes">
                        @foreach($aberta->ficheiros as $ficheiro)
                            <a href="{{ route('backoffice.guias.ficheiro', $ficheiro) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-danger" title="{{ $ficheiro->nome }}">
                                <i class="fas fa-file-pdf"></i> {{ __('Guia') }}{{ $aberta->ficheiros->count() > 1 ? ' ' . $loop->iteration : '' }}
                            </a>
                        @endforeach
                        <a href="{{ route('backoffice.guias.excel', $aberta) }}" class="btn btn-sm btn-outline-success"><i class="fas fa-file-excel"></i> {{ __('Excel') }}</a>
                        <a href="{{ route('backoffice.guias.show', $aberta) }}" class="btn btn-sm btn-primary">{{ __('Abrir') }} <i class="fas fa-arrow-right ml-1"></i></a>
                    </div>
                </div>
            @else
                <div class="text-muted small">{{ __('Sem guia aberta.') }}</div>
            @endif

            @if($antigas->isNotEmpty())
                <details class="gu-antigas">
                    <summary>{{ __('Guias anteriores') }} ({{ $antigas->count() }})</summary>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>{{ __('Guia') }}</th><th>{{ __('De') }}</th><th>{{ __('Até') }}</th><th>{{ __('Peças') }}</th><th class="text-right">{{ __('Ficheiros') }}</th></tr></thead>
                            <tbody>
                                @foreach($antigas as $guia)
                                    <tr>
                                        <td><a href="{{ route('backoffice.guias.show', $guia) }}" class="font-weight-bold">{{ $guia->codigo }}</a></td>
                                        <td>{{ $guia->created_at->format('d/m/Y') }}</td>
                                        <td>{{ $guia->fechada_em?->format('d/m/Y') }}</td>
                                        <td>{{ $guia->consumos_count }}</td>
                                        <td class="text-right text-nowrap">
                                            @foreach($guia->ficheiros as $ficheiro)
                                                <a href="{{ route('backoffice.guias.ficheiro', $ficheiro) }}" target="_blank" rel="noopener" class="btn btn-sm btn-link text-danger px-1" title="{{ $ficheiro->nome }}"><i class="fas fa-file-pdf"></i></a>
                                            @endforeach
                                            <a href="{{ route('backoffice.guias.excel', $guia) }}" class="btn btn-sm btn-link text-success px-1" title="{{ __('Excel gravado') }}"><i class="fas fa-file-excel"></i></a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            @endif
        </div>
    </div>
@empty
    <div class="card border-0 shadow-sm">
        <div class="card-body text-muted">
            {{ $gere ? __('Ainda não há guias. Crie a primeira em «Nova guia».') : __('Ainda não tem nenhuma guia. Fale com o escritório.') }}
        </div>
    </div>
@endforelse

@if($gere)
    <div class="modal fade" id="gu-nova" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <form method="POST" action="{{ route('backoffice.guias.store') }}" enctype="multipart/form-data" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-file-invoice text-primary"></i> {{ __('Nova guia') }}</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    @if($errors->any())
                        <div class="alert alert-danger small py-2">@foreach($errors->all() as $erro)<div>{{ $erro }}</div>@endforeach</div>
                    @endif
                    <div class="form-group">
                        <label class="small mb-1">{{ __('Técnico') }}</label>
                        <select name="user_id" class="form-control" required>
                            <option value="">{{ __('Escolha o técnico') }}</option>
                            @foreach($tecnicos as $t)
                                <option value="{{ $t->id }}" @selected(old('user_id') == $t->id)>{{ $t->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-sm-7">
                            <label class="small mb-1">{{ __('Código da guia') }}</label>
                            <input type="text" name="codigo" id="gu-codigo" class="form-control" maxlength="60" required value="{{ old('codigo') }}" placeholder="GGT 31.32">
                            <small class="form-text text-muted">{{ __('Vai para o Excel, em «Doc. AT a que se refere».') }}</small>
                        </div>
                        <div class="form-group col-sm-5">
                            <label class="small mb-1">{{ __('Viatura') }} <span class="text-muted">({{ __('opcional') }})</span></label>
                            <input type="text" name="viatura" class="form-control" maxlength="30" value="{{ old('viatura') }}" placeholder="AA-00-BB">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="small mb-1 d-block">{{ __('PDF da guia') }}</label>
                        @include('backoffice.guias.partials.largar_pdf', ['obrigatorio' => true, 'codigo' => '#gu-codigo'])
                    </div>
                    <div class="form-group mb-0">
                        <label class="small mb-1">{{ __('Observações') }} <span class="text-muted">({{ __('opcional') }})</span></label>
                        <textarea name="observacoes" class="form-control" rows="2">{{ old('observacoes') }}</textarea>
                    </div>
                    <p class="small text-muted mt-3 mb-0"><i class="fa fa-info-circle"></i>
                        {{ __('Se o técnico já tiver uma guia aberta, essa fecha e o Excel dela fica gravado tal como está. A nova começa com o Excel em branco.') }}</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">{{ __('Cancelar') }}</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> {{ __('Criar guia') }}</button>
                </div>
            </form>
        </div>
    </div>
    @if($errors->any())
        <script>document.addEventListener('DOMContentLoaded', function () { if (window.jQuery) { $('#gu-nova').modal('show'); } });</script>
    @endif
@endif
@endsection
