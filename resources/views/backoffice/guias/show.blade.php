@extends('layouts.backoffice_master')

@section('head-meta')
    <title>{{ config('app.name') }} - {{ __('Guia') }} {{ $guia->codigo }}</title>
@endsection

@section('content')
<style>
    .gs-card { border: 0; border-radius: 16px; box-shadow: 0 6px 18px rgba(15, 23, 42, .06); margin-bottom: 1rem; }
    .gs-titulo { font-weight: 800; color: #1e293b; }
    .gs-dados { display: flex; flex-wrap: wrap; gap: .3rem 1.4rem; color: #475569; font-size: .9rem; }
    .gs-dados b { color: #1e293b; }
    .gs-ficheiros { display: flex; flex-wrap: wrap; gap: .4rem; align-items: center; }
    .gs-botoes { display: flex; flex-wrap: wrap; gap: .4rem; }
    .gs-folha-fundo { background: #eef1f5; border-radius: 12px; padding: 1rem; }
    .gu-largar-pequena { padding: .55rem .8rem; max-width: 26rem; }
    .gu-largar-pequena > i { font-size: 1.4rem; }
    .gs-resultados .gs-res { display: flex; align-items: center; gap: .55rem; padding: .35rem .5rem; border: 1px solid #e6ecf3; border-radius: 8px;
                             background: #fff; margin-top: .3rem; cursor: pointer; }
    .gs-resultados .gs-res:hover { border-color: #1f6fd1; }
    .gs-resultados img, .gs-resultados .sem-foto { width: 36px; height: 36px; border-radius: 6px; object-fit: cover; background: #f1f5f9;
                                                  display: grid; place-items: center; color: #b6c2d1; flex: 0 0 36px; }
    .gs-escolhida { font-weight: 700; color: #1e3a5f; }
    @media (max-width: 575.98px) { .gs-folha-fundo { padding: .35rem; } }
</style>

<div class="row">@include('flash::message')</div>

<div class="card gs-card">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-start mb-2">
            <div class="mb-2">
                <a href="{{ route('backoffice.guias.index') }}" class="small text-muted"><i class="fas fa-arrow-left"></i> {{ $gere ? __('Guias e Consumos') : __('As minhas guias') }}</a>
                <h4 class="gs-titulo mt-1 mb-0">
                    <i class="fas fa-file-invoice text-primary"></i> {{ __('Guia') }} {{ $guia->codigo }}
                    @if($guia->isAberta())
                        <span class="badge badge-success align-middle">{{ __('Aberta') }}</span>
                    @else
                        <span class="badge badge-secondary align-middle">{{ __('Fechada') }}</span>
                    @endif
                </h4>
            </div>
            <div class="gs-botoes">
                <a href="{{ route('backoffice.guias.folha', $guia) }}" class="btn btn-primary">
                    <i class="fas fa-user-shield mr-1"></i> {{ __('Mostrar à fiscalização') }}
                </a>
                <a href="{{ route('backoffice.guias.excel', $guia) }}" class="btn btn-outline-success">
                    <i class="fas fa-file-excel mr-1"></i> {{ $guia->isAberta() ? __('Descarregar Excel') : __('Excel gravado') }}
                </a>
                @if($gere && $guia->isAberta())
                    <button type="button" class="btn btn-outline-secondary" data-toggle="modal" data-target="#gs-editar"><i class="fas fa-edit"></i> {{ __('Editar') }}</button>
                @endif
            </div>
        </div>

        <div class="gs-dados mb-3">
            <span>{{ __('Técnico') }}: <b>{{ $guia->tecnico->name ?? '—' }}</b></span>
            <span>{{ __('Viatura') }}: <b>{{ $guia->viatura ?: '—' }}</b></span>
            <span>{{ __('Aberta em') }}: <b>{{ $guia->created_at->format('d/m/Y') }}</b></span>
            @if(!$guia->isAberta())<span>{{ __('Fechada em') }}: <b>{{ $guia->fechada_em->format('d/m/Y H:i') }}</b></span>@endif
        </div>
        @if($guia->observacoes)<p class="small text-muted mb-3">{{ $guia->observacoes }}</p>@endif

        <div class="gs-ficheiros mb-2">
            @forelse($guia->ficheiros as $ficheiro)
                <span class="d-inline-flex align-items-center">
                    <a href="{{ route('backoffice.guias.ficheiro', $ficheiro) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-danger">
                        <i class="fas fa-file-pdf"></i> {{ \Illuminate\Support\Str::limit($ficheiro->nome, 32) }} <small class="text-muted">{{ $ficheiro->tamanhoLegivel() }}</small>
                    </a>
                    @if($gere)
                        <form method="POST" action="{{ route('backoffice.guias.ficheiro.delete', $ficheiro) }}" class="d-inline"
                              onsubmit="return confirm({{ json_encode(__('Remover este ficheiro da guia?')) }})">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-link text-muted px-1" title="{{ __('Remover') }}"><i class="fas fa-times"></i></button>
                        </form>
                    @endif
                </span>
            @empty
                <span class="small text-muted">{{ __('Sem PDF da guia.') }}</span>
            @endforelse
        </div>
        @if($gere)
            <form method="POST" action="{{ route('backoffice.guias.ficheiros.store', $guia) }}" enctype="multipart/form-data">
                @csrf
                @include('backoffice.guias.partials.largar_pdf', ['submeter' => true, 'classe' => 'gu-largar-pequena'])
            </form>
        @endif
    </div>
</div>

<div class="card gs-card">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: .5rem">
            <div>
                <h5 class="gs-titulo mb-0">{{ __('Folha de saída de stock') }}</h5>
                <div class="small text-muted">
                    @if($guia->isAberta())
                        {{ __('As peças dos pedidos concluídos entram sozinhas. Toque numa linha em branco para preencher, ou numa preenchida para corrigir.') }}
                    @else
                        {{ __('Esta guia fechou: a folha ficou gravada como estava.') }}
                    @endif
                </div>
            </div>
            @if($podeMexer)
                <button type="button" class="btn btn-success btn-sm" data-preencher><i class="fas fa-plus mr-1"></i> {{ __('Preencher linha') }}</button>
            @endif
        </div>
        <div class="gs-folha-fundo">
            @include('backoffice.guias.partials.folha', ['guia' => $guia, 'linhas' => $linhas, 'podeMexer' => $podeMexer])
        </div>
    </div>
</div>

@if($outras->isNotEmpty())
    <div class="card gs-card">
        <div class="card-body">
            <h6 class="gs-titulo mb-2">{{ __('Outras guias de :tecnico', ['tecnico' => $guia->tecnico->name ?? '']) }}</h6>
            @foreach($outras as $outra)
                <a href="{{ route('backoffice.guias.show', $outra) }}" class="btn btn-sm {{ $outra->isAberta() ? 'btn-outline-success' : 'btn-outline-secondary' }} mb-1">
                    {{ $outra->codigo }} · {{ $outra->created_at->format('d/m/Y') }}{{ $outra->isAberta() ? ' · ' . __('aberta') : '' }}
                </a>
            @endforeach
        </div>
    </div>
@endif

@if($gere && $guia->isAberta())
    <div class="modal fade" id="gs-editar" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <form method="POST" action="{{ route('backoffice.guias.update', $guia) }}" class="modal-content">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Editar guia') }}</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="small mb-1">{{ __('Código da guia') }}</label>
                        <input type="text" name="codigo" class="form-control" maxlength="60" required value="{{ $guia->codigo }}">
                    </div>
                    <div class="form-group">
                        <label class="small mb-1">{{ __('Viatura') }}</label>
                        <input type="text" name="viatura" class="form-control" maxlength="30" value="{{ $guia->viatura }}">
                    </div>
                    <div class="form-group mb-0">
                        <label class="small mb-1">{{ __('Observações') }}</label>
                        <textarea name="observacoes" class="form-control" rows="2">{{ $guia->observacoes }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">{{ __('Cancelar') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('Gravar') }}</button>
                </div>
            </form>
        </div>
    </div>
@endif

@if($podeMexer)
    {{-- Preencher uma linha da folha (peça gasta fora de um pedido) --}}
    <div class="modal fade" id="gs-preencher" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <form method="POST" action="{{ route('backoffice.guias.linhas.store', $guia) }}" class="modal-content" id="gs-preencher-form">
                @csrf
                <input type="hidden" name="item_id" id="gs-item" value="{{ old('item_id') }}">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus-circle text-success"></i> {{ __('Preencher linha') }}</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    @if($errors->any())
                        <div class="alert alert-danger small py-2">@foreach($errors->all() as $erro)<div>{{ $erro }}</div>@endforeach</div>
                    @endif
                    <div class="form-group">
                        <label class="small mb-1">{{ __('Data e hora') }}</label>
                        <input type="datetime-local" name="data" class="form-control" required value="{{ old('data', now()->format('Y-m-d\TH:i')) }}">
                    </div>
                    <div class="form-group">
                        <label class="small mb-1">{{ __('Loja') }}</label>
                        <select name="store_id" class="form-control selectpicker" data-live-search="true" title="{{ __('Escolha a loja') }}" required>
                            @foreach($lojas as $l)
                                <option value="{{ $l->id }}" @selected(old('store_id') == $l->id)>{{ $l->codigo_loja }} — {{ $l->nome_loja }}{{ $l->cidade ? ' (' . $l->cidade . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="small mb-1">{{ __('Peça') }}</label>
                        <input type="search" class="form-control" id="gs-procura" autocomplete="off" placeholder="{{ __('Procurar no Catálogo de Peças: código ou nome') }}">
                        <div class="small mt-1" id="gs-escolhida"></div>
                        <div class="gs-resultados" id="gs-resultados"></div>
                    </div>
                    <div class="form-group mb-0">
                        <label class="small mb-1">{{ __('Quantidade') }}</label>
                        <input type="number" name="quantidade" class="form-control" min="0.01" step="any" value="{{ old('quantidade', 1) }}" required style="max-width: 8rem">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">{{ __('Cancelar') }}</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> {{ __('Gravar linha') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Corrigir a quantidade de uma linha, ou tirá-la --}}
    <div class="modal fade" id="gs-corrigir" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-sm" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Corrigir linha') }}</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <form method="POST" id="gs-corrigir-form">
                    @csrf @method('PATCH')
                    <div class="modal-body">
                        <p class="font-weight-bold mb-2" id="gs-corrigir-peca"></p>
                        <label class="small mb-1">{{ __('Quantidade') }}</label>
                        <input type="number" name="quantidade" id="gs-corrigir-qtd" class="form-control" min="0.01" step="any" required>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="submit" form="gs-tirar-form" class="btn btn-outline-danger"
                                onclick="return confirm({{ json_encode(__('Tirar esta linha da folha?')) }})"><i class="fas fa-trash-alt"></i> {{ __('Tirar') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('Gravar') }}</button>
                    </div>
                </form>
                <form method="POST" id="gs-tirar-form">@csrf @method('DELETE')</form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (!window.jQuery) { return; }
            // Linha em branco (ou o botão) → preencher; linha preenchida → corrigir
            document.addEventListener('click', function (e) {
                var corrigir = e.target.closest('[data-corrigir]');
                if (corrigir) {
                    document.getElementById('gs-corrigir-form').action = corrigir.dataset.atualizar;
                    document.getElementById('gs-tirar-form').action = corrigir.dataset.apagar;
                    document.getElementById('gs-corrigir-peca').textContent = corrigir.dataset.descricao + (corrigir.dataset.pedido ? '  (' + corrigir.dataset.pedido + ')' : '');
                    document.getElementById('gs-corrigir-qtd').value = corrigir.dataset.quantidade;
                    $('#gs-corrigir').modal('show');
                    return;
                }
                if (e.target.closest('[data-preencher]')) { $('#gs-preencher').modal('show'); }
            });
            @if($errors->any()) $('#gs-preencher').modal('show'); @endif

            // Procurar a peça no catálogo
            var nada = @json(__('Nenhuma peça encontrada no catálogo.'));
            var falta = @json(__('Escolha a peça no catálogo.'));
            var procura = document.getElementById('gs-procura'), resultados = document.getElementById('gs-resultados');
            var escolhida = document.getElementById('gs-escolhida'), campo = document.getElementById('gs-item'), espera;
            procura.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); } });
            procura.addEventListener('input', function () {
                clearTimeout(espera);
                var texto = procura.value.trim();
                if (texto.length < 2) { resultados.innerHTML = ''; return; }
                espera = setTimeout(function () {
                    fetch(@json(route('backoffice.consumos.pecas')) + '?q=' + encodeURIComponent(texto), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                        .then(function (r) { return r.json(); })
                        .then(function (itens) {
                            if (procura.value.trim() !== texto) { return; }
                            resultados.innerHTML = '';
                            if (!itens.length) { resultados.textContent = nada; return; }
                            itens.forEach(function (item) {
                                var linha = document.createElement('div');
                                linha.className = 'gs-res';
                                linha.innerHTML = (item.foto ? '<img alt="">' : '<span class="sem-foto"><i class="fas fa-cog"></i></span>') + '<span><b></b> <span></span></span>';
                                if (item.foto) { linha.querySelector('img').src = item.foto; }
                                linha.querySelector('b').textContent = item.referencia;
                                linha.querySelector('span > span').textContent = '— ' + item.nome;
                                linha.onclick = function () {
                                    campo.value = item.id;
                                    escolhida.innerHTML = '<i class="fas fa-check text-success"></i> <span class="gs-escolhida"></span>';
                                    escolhida.querySelector('.gs-escolhida').textContent = item.referencia + ' — ' + item.nome;
                                    resultados.innerHTML = '';
                                    procura.value = '';
                                };
                                resultados.appendChild(linha);
                            });
                        }).catch(function () {});
                }, 250);
            });
            document.getElementById('gs-preencher-form').addEventListener('submit', function (e) {
                if (!campo.value) { e.preventDefault(); alert(falta); procura.focus(); }
            });
        });
    </script>
@endif
@endsection
