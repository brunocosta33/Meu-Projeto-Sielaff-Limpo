@extends('layouts.backoffice_master')

@section('head-meta')
<title>{{ config('app.name') }} - {{ __('Catálogo de Peças') }}</title>
@endsection

@section('content')
<div class="row">@include('flash::message')</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-start">
            <div class="mb-3">
                <h3 class="mb-1">{{ __('Catálogo de Peças') }}</h3>
                <p class="text-muted mb-0">{{ __('Pesquise pelo código, pelo nome ou pela descrição (em português, alemão ou inglês).') }}</p>
            </div>
            @if($podeEditar)
                <div class="mb-3 d-flex flex-wrap" style="gap: .5rem">
                    <a href="{{ route('backoffice.parts.sugestoes') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-magic mr-1"></i>{{ __('Modelos nas observações') }}
                    </a>
                    <a href="{{ route('backoffice.stock.items.create') }}" class="btn btn-outline-primary">
                        <i class="fas fa-plus mr-1"></i>{{ __('Nova peça') }}
                    </a>
                </div>
            @endif
        </div>

        <form id="pc-form" method="GET" action="{{ route('backoffice.parts.index') }}" role="search">
            <div class="input-group input-group-lg">
                <input type="search" name="q" id="pc-q" class="form-control" value="{{ $texto }}"
                       placeholder="{{ __('Ex.: 6997051500 ou cabo motor') }}" aria-label="{{ __('Pesquisar peças') }}"
                       autocomplete="off" autocapitalize="off" spellcheck="false" enterkeyhint="search">
                <div class="input-group-append">
                    <button type="submit" class="btn btn-primary" title="{{ __('Pesquisar') }}">
                        <i class="fas fa-search"></i><span class="d-none d-sm-inline ml-1">{{ __('Pesquisar') }}</span>
                    </button>
                </div>
            </div>
            <input type="hidden" name="modelo" id="pc-modelo" value="{{ $modelo }}">
            <div class="pc-chips mt-3" role="group" aria-label="{{ __('Modelo da máquina') }}">
                <button type="button" class="btn btn-sm pc-chip {{ $modelo === '' ? 'btn-primary' : 'btn-outline-secondary' }}" data-modelo="">{{ __('Todos') }}</button>
                @foreach(\App\Models\Item::MODELOS as $chave => [$nomeModelo, $curto])
                    <button type="button" class="btn btn-sm pc-chip {{ $modelo === $chave ? 'btn-primary' : 'btn-outline-secondary' }}" data-modelo="{{ $chave }}" title="{{ $nomeModelo }}">{{ $curto }}</button>
                @endforeach
                @if($podeEditar)
                    <button type="button" class="btn btn-sm pc-chip pc-chip-sem {{ $modelo === 'sem' ? 'btn-primary' : 'btn-outline-secondary' }}" data-modelo="sem">
                        {{ __('Sem modelo') }} (<span class="pc-n">{{ $semModeloTotal }}</span>)
                    </button>
                @endif
            </div>
            @if($podeEditar)
                <div class="custom-control custom-checkbox mt-2">
                    <input type="checkbox" class="custom-control-input" id="pc-sem-foto" name="sem_foto" value="1" @checked($semFoto)>
                    <label class="custom-control-label" for="pc-sem-foto">{{ __('Só peças sem fotografia') }} ({{ $semFotoTotal }})</label>
                </div>
            @endif
        </form>
    </div>
</div>

<div id="pc-aviso" class="alert pc-aviso" role="status" hidden></div>

<div id="pc-resultados">
    @include('backoffice.parts.partials.lista')
</div>

@if($podeEditar)
    {{-- Aparece quando se escolhem peças: marcar ou retirar um modelo em todas de uma vez --}}
    <div id="pc-barra" class="pc-barra" hidden>
        <strong id="pc-barra-n"></strong>
        <button type="button" class="btn btn-link btn-sm p-0" id="pc-sel-todas" hidden></button>
        <div class="pc-barra-acoes">
            <select id="pc-barra-modelo" class="custom-select custom-select-sm" aria-label="{{ __('Modelo da máquina') }}">
                @foreach(\App\Models\Item::MODELOS as $chave => [$nomeModelo])
                    <option value="{{ $chave }}">{{ $nomeModelo }}</option>
                @endforeach
            </select>
            <button type="button" class="btn btn-sm btn-primary" data-acao="acrescentar"><i class="fas fa-plus mr-1"></i>{{ __('Marcar') }}</button>
            <button type="button" class="btn btn-sm btn-outline-danger" data-acao="retirar"><i class="fas fa-minus mr-1"></i>{{ __('Retirar') }}</button>
            <button type="button" class="btn btn-sm btn-light" id="pc-sel-limpar">{{ __('Cancelar') }}</button>
        </div>
    </div>
@endif
@endsection

@section('foot-scripts')
{{-- A fotografia da peça, em grande --}}
<div class="modal fade" id="pc-foto-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="pc-foto-nome"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Fechar') }}">&times;</button>
            </div>
            <div class="modal-body text-center p-2" style="background: #0f172a">
                <img id="pc-foto-img" src="" alt="" style="max-width: 100%; max-height: 75vh; border-radius: 6px">
            </div>
            <div class="modal-footer">
                <a id="pc-foto-abrir" href="#" target="_blank" rel="noopener" class="btn btn-outline-primary">
                    <i class="fa fa-external-link-alt"></i> {{ __('Abrir em separado') }}
                </a>
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">{{ __('Fechar') }}</button>
            </div>
        </div>
    </div>
</div>

<style>
    .pc-cartoes { display: grid; grid-template-columns: 1fr; gap: .75rem; }
    @media (min-width: 992px) { .pc-cartoes { grid-template-columns: 1fr 1fr; } }
    @media (min-width: 1700px) { .pc-cartoes { grid-template-columns: 1fr 1fr 1fr; } }
    .pc-cartao { display: flex; align-items: flex-start; gap: .9rem; background: #fff; border-radius: 10px;
                 box-shadow: 0 1px 3px rgba(15, 23, 42, .08); padding: .9rem; min-width: 0; }
    .pc-foto { flex: 0 0 auto; display: inline-flex; align-items: center; justify-content: center; width: 96px; height: 96px;
               border-radius: 10px; overflow: hidden; border: 1px solid #e2e8f0; background: #fff; }
    .pc-foto img { width: 100%; height: 100%; object-fit: contain; }
    a.pc-foto:hover { border-color: #94a3b8; }
    .pc-foto.vazia { background: #f8fafc; border-style: dashed; color: #cbd5e1; font-size: 1.4rem; }
    .pc-info { flex: 1 1 auto; min-width: 0; }
    .pc-topo { display: flex; align-items: center; flex-wrap: wrap; gap: .35rem; }
    .pc-codigo { font-weight: 700; font-size: 1.1rem; letter-spacing: .02em; font-variant-numeric: tabular-nums; }
    .pc-copiar { padding: .1rem .45rem; color: #64748b; }
    .pc-editar { margin-left: auto; }
    .pc-nome { font-weight: 600; color: #1e293b; margin-top: .15rem; overflow-wrap: anywhere; }
    .pc-desc { font-size: .85rem; color: #64748b; margin-top: .25rem; overflow-wrap: anywhere; }
    .pc-local { font-size: .85rem; color: #475569; margin-top: .25rem; }
    #pc-resultados.pc-a-carregar { opacity: .5; }
    .pc-chips { display: flex; flex-wrap: wrap; gap: .4rem; }
    .pc-chip { border-radius: 999px; padding: .3rem .9rem; }
    .pc-mods { display: flex; flex-wrap: wrap; gap: .3rem; margin-top: .35rem; }
    .pc-mod { font-size: .75rem; font-weight: 600; padding: .1rem .55rem; border-radius: 999px; background: #e2e8f0; color: #334155; }
    .pc-mod-eco { background: #dcfce7; color: #166534; }
    .pc-mod-sc2020 { background: #dbeafe; color: #1e40af; }
    .pc-mod-sc2020xl { background: #e0e7ff; color: #3730a3; }
    .pc-mod-sort { background: #ffedd5; color: #9a3412; }
    .pc-mod-todos { background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; }
    .pc-mod-sem { background: transparent; color: #94a3b8; border: 1px dashed #cbd5e1; font-weight: 400; }
    .pc-sel-caixa { flex: 0 0 auto; padding-left: 1.5rem; margin-right: -.4rem; align-self: center; }
    .pc-cartao.pc-escolhido { box-shadow: 0 0 0 2px #3490dc; }
    .pc-barra { position: sticky; bottom: 0; z-index: 20; display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1rem;
                margin-top: .75rem; padding: .75rem 1rem; background: #fff; border-radius: 10px; box-shadow: 0 -2px 12px rgba(15, 23, 42, .15); }
    .pc-barra-acoes { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; margin-left: auto; }
    .pc-barra-acoes .custom-select { width: auto; }
    @media (max-width: 575.98px) {
        .pc-cartao { padding: .75rem; gap: .75rem; }
        .pc-foto { width: 76px; height: 76px; }
    }
</style>

<script>
$(function () {
    var $form = $('#pc-form'), $q = $('#pc-q'), $res = $('#pc-resultados'), espera = null, pedido = 0;

    function comParcial(url) { return url + (url.indexOf('?') >= 0 ? '&' : '?') + 'parcial=1'; }

    // Pesquisa enquanto escreve (e o endereço fica com a pesquisa, para "Voltar" e atualizar a página)
    function pesquisar() {
        var params = $form.serialize().replace(/(^|&)q=(&|$)/, '$1').replace(/&$/, '');
        var url = $form.attr('action') + (params ? '?' + params : '');
        var meu = ++pedido;
        if (window.history && history.replaceState) { history.replaceState(null, '', url); }
        $res.addClass('pc-a-carregar');
        $.get(comParcial(url)).done(function (html) {
            if (meu === pedido) { $res.html(html); limparSelecao(); }
        }).always(function () {
            if (meu === pedido) { $res.removeClass('pc-a-carregar'); }
        });
    }
    $q.on('input', function () { clearTimeout(espera); espera = setTimeout(pesquisar, 300); });

    // Botões de modelo (Todos / ECO / 2020 / ...)
    $form.on('click', '.pc-chip', function () {
        $('#pc-modelo').val($(this).data('modelo'));
        $form.find('.pc-chip').removeClass('btn-primary').addClass('btn-outline-secondary');
        $(this).removeClass('btn-outline-secondary').addClass('btn-primary');
        pesquisar();
    });
    $('#pc-sem-foto').on('change', pesquisar);
    $form.on('submit', function (e) { e.preventDefault(); clearTimeout(espera); pesquisar(); $q.trigger('blur'); });

    // Ver mais peças
    $res.on('click', '.pc-mais-btn', function (e) {
        e.preventDefault();
        var $b = $(this).addClass('disabled');
        $.get(comParcial($b.attr('href'))).done(function (html) {
            var $novo = $('<div>').html(html);
            $('#pc-cartoes').append($novo.find('.pc-cartao'));
            $('#pc-mais').replaceWith($novo.find('#pc-mais'));
            if (todas) { $('.pc-sel').prop('checked', true).closest('.pc-cartao').addClass('pc-escolhido'); }
        }).fail(function () { $b.removeClass('disabled'); });
    });

    // Escolher peças e marcar/retirar um modelo em todas de uma vez (só para quem gere o catálogo)
    var $barra = $('#pc-barra'), escolhidas = {}, todas = false;
    var T = {
        escolhidas: @json(__(':n peças escolhidas')), uma: @json(__('1 peça escolhida')),
        todas: @json(__('Todas as :n peças desta pesquisa')), escolherTodas: @json(__('Escolher todas desta pesquisa (:n)')),
        erro: @json(__('Não foi possível gravar. Tente outra vez.'))
    };
    function totalPesquisa() { return parseInt($('#pc-info').data('total'), 10) || 0; }
    function atualizarBarra() {
        var n = todas ? totalPesquisa() : Object.keys(escolhidas).length;
        if (!$barra.length) { return; }
        $barra.prop('hidden', n === 0);
        $('#pc-barra-n').text(todas ? T.todas.replace(':n', n) : (n === 1 ? T.uma : T.escolhidas.replace(':n', n)));
        $('#pc-sel-todas').prop('hidden', todas || totalPesquisa() <= n).text(T.escolherTodas.replace(':n', totalPesquisa()));
        $('.pc-sel').each(function () { $(this).closest('.pc-cartao').toggleClass('pc-escolhido', this.checked); });
    }
    function limparSelecao() {
        escolhidas = {}; todas = false;
        $('.pc-sel').prop('checked', false);
        atualizarBarra();
    }
    $res.on('change', '.pc-sel', function () {
        if (todas) {
            todas = false; escolhidas = {};
            $('.pc-sel:checked').each(function () { escolhidas[this.value] = true; });
        } else if (this.checked) {
            escolhidas[this.value] = true;
        } else {
            delete escolhidas[this.value];
        }
        atualizarBarra();
    });
    $('#pc-sel-todas').on('click', function () { todas = true; $('.pc-sel').prop('checked', true); atualizarBarra(); });
    $('#pc-sel-limpar').on('click', limparSelecao);
    function aviso(texto, tipo) {
        var $a = $('#pc-aviso').removeClass('alert-success alert-danger').addClass('alert-' + (tipo || 'success')).text(texto).prop('hidden', false);
        clearTimeout($a.data('t'));
        $a.data('t', setTimeout(function () { $a.prop('hidden', true); }, 5000));
    }
    $barra.on('click', '[data-acao]', function () {
        var $botoes = $barra.find('button').prop('disabled', true);
        var dados = { _token: $('meta[name="csrf-token"]').attr('content'), acao: $(this).data('acao'), modelo: $('#pc-barra-modelo').val() };
        if (todas) {
            dados.todas = 1;
            dados.filtro = { q: $q.val(), modelo: $('#pc-modelo').val(), sem_foto: $('#pc-sem-foto').is(':checked') ? 1 : 0 };
        } else {
            dados.ids = Object.keys(escolhidas);
        }
        $.post(@json(route('backoffice.parts.modelo')), dados).done(function (r) {
            aviso(r.mensagem);
            $('.pc-chip-sem .pc-n').text(r.semModelo);
            pesquisar();
        }).fail(function () { aviso(T.erro, 'danger'); }).always(function () { $botoes.prop('disabled', false); });
    });

    // Copiar o código
    function copiarAntigo(texto) {
        return new Promise(function (ok, falhou) {
            var t = document.createElement('textarea');
            t.value = texto; t.setAttribute('readonly', ''); t.style.position = 'fixed'; t.style.opacity = '0';
            document.body.appendChild(t); t.select();
            try { document.execCommand('copy') ? ok() : falhou(); } catch (erro) { falhou(); }
            document.body.removeChild(t);
        });
    }
    function copiar(texto) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(texto).catch(function () { return copiarAntigo(texto); });
        }
        return copiarAntigo(texto);
    }
    $res.on('click', '.pc-copiar', function () {
        var $b = $(this);
        copiar(String($b.data('codigo'))).then(function () {
            $b.html('<i class="fas fa-check text-success"></i> <small>{{ __('Copiado') }}</small>');
            setTimeout(function () { $b.html('<i class="far fa-copy"></i>'); }, 1500);
        }, function () {
            // Se o navegador não deixar copiar, fica o código selecionado para copiar à mão
            var codigo = $b.siblings('.pc-codigo')[0];
            if (codigo && window.getSelection) { window.getSelection().selectAllChildren(codigo); }
        });
    });

    // Fotografia em grande
    $('#pc-foto-modal').on('show.bs.modal', function (e) {
        var $a = $(e.relatedTarget);
        $('#pc-foto-img').attr({ src: $a.data('src'), alt: $a.data('nome') });
        $('#pc-foto-nome').text($a.data('nome'));
        $('#pc-foto-abrir').attr('href', $a.data('src'));
    });

    // No computador, o cursor já fica na caixa de pesquisa (no telemóvel não, para o teclado não tapar a lista)
    if (window.matchMedia && window.matchMedia('(pointer: fine)').matches && !$q.val()) { $q.trigger('focus'); }
});
</script>
@endsection
