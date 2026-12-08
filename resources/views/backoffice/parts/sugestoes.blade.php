@extends('layouts.backoffice_master')

@section('head-meta')
<title>{{ config('app.name') }} - {{ __('Modelos nas observações') }}</title>
@endsection

@section('content')
<div class="row">@include('flash::message')</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-start">
            <div class="mb-2 mr-3">
                <h3 class="mb-1">{{ __('Modelos escritos nas observações') }}</h3>
                <p class="text-muted mb-0">
                    {{ __('Estas peças ainda não têm modelos marcados, mas o nome ou a descrição fala de um modelo (realçado a amarelo). Corrija o que for preciso e carregue em «Gravar os modelos». Só são gravadas as linhas com visto.') }}
                </p>
            </div>
            <a href="{{ route('backoffice.parts.index') }}" class="btn btn-outline-secondary mb-2">
                <i class="fas fa-arrow-left mr-1"></i>{{ __('Catálogo de Peças') }}
            </a>
        </div>
    </div>
</div>

@if($sugestoes->isEmpty())
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center text-muted py-5">
            <i class="fas fa-check-circle fa-2x mb-3 text-success"></i>
            <div>{{ __('Não há nada para rever: as peças com modelos escritos já estão todas marcadas.') }}</div>
        </div>
    </div>
@else
    <form id="sg-form" method="POST" action="{{ route('backoffice.parts.sugestoes.aplicar') }}">
        @csrf
        <input type="hidden" name="escolhas" id="sg-escolhas">

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex flex-wrap align-items-center mb-3" style="gap: .75rem">
                    <strong>{{ $sugestoes->count() === 1 ? __('1 peça') : __(':n peças', ['n' => $sugestoes->count()]) }}</strong>
                    <button type="button" class="btn btn-link btn-sm p-0" id="sg-todas">{{ __('Marcar todas') }}</button>
                    <button type="button" class="btn btn-link btn-sm p-0" id="sg-nenhuma">{{ __('Desmarcar todas') }}</button>
                    <button type="submit" class="btn btn-primary ml-auto"><i class="fas fa-save mr-1"></i>{{ __('Gravar os modelos') }}</button>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle sg-tabela">
                        <thead>
                            <tr>
                                <th style="width: 40px"></th>
                                <th>{{ __('Peça') }}</th>
                                <th>{{ __('Descrição') }}</th>
                                @foreach(\App\Models\Item::MODELOS as $chave => [$nomeModelo, $curto])
                                    <th class="text-center text-nowrap" title="{{ $nomeModelo }}">{{ $curto }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sugestoes as $item)
                                <tr data-id="{{ $item->id }}">
                                    <td><input type="checkbox" class="sg-usar" checked aria-label="{{ __('Gravar esta linha') }}"></td>
                                    <td>
                                        <strong>{{ $item->reference }}</strong>
                                        @unless($item->is_active)<span class="badge badge-secondary ml-1">{{ __('Inativa') }}</span>@endunless
                                        <div class="small">{{ \App\Support\ModelosNasObservacoes::realcar($item->name) }}</div>
                                    </td>
                                    <td class="small text-muted">{{ \App\Support\ModelosNasObservacoes::realcar($item->description) }}</td>
                                    @foreach(\App\Models\Item::MODELOS as $chave => [$nomeModelo])
                                        <td class="text-center">
                                            <input type="checkbox" class="sg-modelo" value="{{ $chave }}" aria-label="{{ $nomeModelo }}" @checked(in_array($chave, $item->sugeridos, true))>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="text-right">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i>{{ __('Gravar os modelos') }}</button>
                </div>
            </div>
        </div>
    </form>
@endif
@endsection

@section('foot-scripts')
<style>
    .sg-tabela mark { background: #fef08a; padding: 0 .1rem; border-radius: 3px; }
    .sg-tabela tr.sg-fora td { opacity: .45; }
    .sg-tabela input[type=checkbox] { width: 1.1rem; height: 1.1rem; cursor: pointer; }
</style>
<script>
$(function () {
    function pintar() { $('.sg-usar').each(function () { $(this).closest('tr').toggleClass('sg-fora', !this.checked); }); }
    $('#sg-todas').on('click', function () { $('.sg-usar').prop('checked', true); pintar(); });
    $('#sg-nenhuma').on('click', function () { $('.sg-usar').prop('checked', false); pintar(); });
    $(document).on('change', '.sg-usar', pintar);
    // Mexer num modelo de uma linha volta a pôr o visto nessa linha
    $(document).on('change', '.sg-modelo', function () { $(this).closest('tr').find('.sg-usar').prop('checked', true); pintar(); });

    // Tudo num só campo, para não esbarrar no limite de campos de um formulário grande
    $('#sg-form').on('submit', function () {
        var escolhas = {};
        $('.sg-tabela tbody tr').each(function () {
            if (!$(this).find('.sg-usar').is(':checked')) { return; }
            escolhas[$(this).data('id')] = $(this).find('.sg-modelo:checked').map(function () { return this.value; }).get();
        });
        $('#sg-escolhas').val(JSON.stringify(escolhas));
    });
});
</script>
@endsection
