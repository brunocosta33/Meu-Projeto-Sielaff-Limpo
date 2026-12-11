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
    .gs-tabela { font-size: .9rem; }
    .gs-tabela th { font-size: .76rem; text-transform: uppercase; letter-spacing: .03em; color: #64748b; border-top: 0; white-space: nowrap; }
    .gs-tabela td { vertical-align: middle; }
    .gs-ref { font-weight: 800; color: #1e3a5f; }
    .gs-qtd-form { display: inline-flex; gap: .25rem; align-items: center; }
    .gs-qtd-form input { width: 5rem; text-align: center; font-weight: 700; }
    .gs-mao { background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 12px; padding: .9rem; }
    .gs-escolhida { font-weight: 700; color: #1e3a5f; }
    .gs-resultados .gs-res { display: flex; align-items: center; gap: .55rem; padding: .35rem .5rem; border: 1px solid #e6ecf3; border-radius: 8px;
                             background: #fff; margin-top: .3rem; cursor: pointer; }
    .gs-resultados .gs-res:hover { border-color: #1f6fd1; }
    /* No telemóvel, cada linha é um cartão (a tabela tem colunas a mais para o ecrã) */
    @media (max-width: 575.98px) {
        .gs-tabela thead { display: none; }
        .gs-tabela tr { display: block; border: 1px solid #e6ecf3; border-radius: 12px; padding: .45rem .7rem; margin-bottom: .55rem; background: #fbfcfe; }
        .gs-tabela td { display: flex; justify-content: space-between; align-items: center; gap: .8rem; border: 0; padding: .2rem 0; text-align: right; }
        .gs-tabela td::before { content: attr(data-label); font-size: .72rem; font-weight: 700; text-transform: uppercase; color: #94a3b8; text-align: left; }
        .gs-tabela td.gs-vazio { display: block; text-align: center; }
        .gs-tabela td.gs-vazio::before { content: none; }
    }
    .gs-resultados img, .gs-resultados .sem-foto { width: 36px; height: 36px; border-radius: 6px; object-fit: cover; background: #f1f5f9;
                                                  display: grid; place-items: center; color: #b6c2d1; flex: 0 0 36px; }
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
            <div class="d-flex flex-wrap" style="gap: .4rem">
                <a href="{{ route('backoffice.guias.excel', $guia) }}" class="btn btn-success">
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

        <div class="gs-ficheiros">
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
            @if($gere)
                <form method="POST" action="{{ route('backoffice.guias.ficheiros.store', $guia) }}" enctype="multipart/form-data" class="d-inline-flex align-items-center ml-1">
                    @csrf
                    <label class="btn btn-sm btn-outline-secondary mb-0">
                        <i class="fas fa-paperclip"></i> {{ __('Juntar PDF') }}
                        <input type="file" name="pdfs[]" accept=".pdf,image/*" multiple class="d-none" onchange="this.form.submit()">
                    </label>
                </form>
            @endif
        </div>
    </div>
</div>

<div class="card gs-card">
    <div class="card-body">
        <h5 class="gs-titulo mb-1">{{ __('Saída de stock') }}</h5>
        <p class="small text-muted mb-3">
            @if($guia->isAberta())
                {{ __('O que está no Excel desta guia. As peças entram quando o pedido é concluído; aqui pode corrigir a quantidade, tirar ou acrescentar à mão.') }}
            @else
                {{ __('Esta guia fechou: o Excel ficou gravado como estava e já não se mexe.') }}
            @endif
        </p>

        <div class="table-responsive">
            <table class="table gs-tabela">
                <thead>
                    <tr>
                        <th>{{ __('Data') }}</th><th>{{ __('Hora') }}</th><th>{{ __('Cód. Loja') }}</th><th>{{ __('Localidade') }}</th>
                        <th>{{ __('Cód. Produto') }}</th><th>{{ __('Descrição') }}</th><th>{{ __('Quantidade') }}</th><th>{{ __('Pedido') }}</th>
                        @if($podeMexer)<th></th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($linhas as $linha)
                        @php($quando = $linha->dataSaida())
                        @php($loja = $linha->lojaSaida())
                        <tr>
                            <td class="text-nowrap" data-label="{{ __('Data') }}">{{ $quando?->format('d-m-Y') }}</td>
                            <td data-label="{{ __('Hora') }}">{{ $quando?->format('H:i') }}</td>
                            <td data-label="{{ __('Cód. Loja') }}">{{ $loja?->codigo_loja }}</td>
                            <td data-label="{{ __('Localidade') }}">{{ $loja ? ($loja->cidade ?: $loja->nome_loja) : '' }}</td>
                            <td class="gs-ref" data-label="{{ __('Cód. Produto') }}">{{ $linha->referencia }}</td>
                            <td data-label="{{ __('Descrição') }}">{{ $linha->descricao }}</td>
                            <td data-label="{{ __('Quantidade') }}">
                                @if($podeMexer && $linha->editavel())
                                    <form method="POST" action="{{ route('backoffice.consumos.update', $linha) }}" class="gs-qtd-form">
                                        @csrf @method('PATCH')
                                        <input type="number" name="quantidade" min="0.01" step="any" value="{{ $linha->quantidadeLegivel() }}" class="form-control form-control-sm"
                                               onchange="this.form.submit()">
                                    </form>
                                @else
                                    <b>{{ $linha->quantidadeLegivel() }}</b>
                                @endif
                            </td>
                            <td data-label="{{ __('Pedido') }}">
                                @if($linha->technical_request_id)
                                    <a href="{{ route('backoffice.technical_requests.show', $linha->technical_request_id) }}">#{{ $linha->technical_request_id }}</a>
                                @else
                                    <span class="text-muted small">{{ __('à mão') }}</span>
                                @endif
                            </td>
                            @if($podeMexer)
                                <td class="text-right" data-label="">
                                    @if($linha->editavel())
                                        <form method="POST" action="{{ route('backoffice.consumos.destroy', $linha) }}" class="d-inline"
                                              onsubmit="return confirm({{ json_encode(__('Tirar esta linha do Excel?')) }})">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-link text-muted" title="{{ __('Tirar') }}"><i class="fas fa-trash-alt"></i></button>
                                        </form>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $podeMexer ? 9 : 8 }}" class="text-muted text-center py-4 gs-vazio">{{ __('Ainda não há peças nesta guia.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($podeMexer)
            <div class="gs-mao mt-2">
                <div class="font-weight-bold mb-2"><i class="fas fa-plus-circle text-primary"></i> {{ __('Acrescentar uma peça à mão') }}
                    <span class="small text-muted font-weight-normal">({{ __('gasta fora de um pedido') }})</span></div>
                <form method="POST" action="{{ route('backoffice.guias.linhas.store', $guia) }}" id="gs-mao-form">
                    @csrf
                    <input type="hidden" name="item_id" id="gs-item" value="{{ old('item_id') }}">
                    <div class="form-row">
                        <div class="form-group col-md-5">
                            <label class="small mb-1">{{ __('Peça') }}</label>
                            <input type="search" class="form-control" id="gs-procura" autocomplete="off" placeholder="{{ __('Procurar no Catálogo de Peças: código ou nome') }}">
                            <div class="small mt-1" id="gs-escolhida"></div>
                            <div class="gs-resultados" id="gs-resultados"></div>
                        </div>
                        <div class="form-group col-md-3">
                            <label class="small mb-1">{{ __('Loja') }}</label>
                            <select name="store_id" class="form-control selectpicker" data-live-search="true" title="{{ __('Escolha a loja') }}" required>
                                @foreach($lojas as $l)
                                    <option value="{{ $l->id }}" @selected(old('store_id') == $l->id)>{{ $l->codigo_loja }} — {{ $l->nome_loja }}{{ $l->cidade ? ' (' . $l->cidade . ')' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-2">
                            <label class="small mb-1">{{ __('Data e hora') }}</label>
                            <input type="datetime-local" name="data" class="form-control" required value="{{ old('data', now()->format('Y-m-d\TH:i')) }}">
                        </div>
                        <div class="form-group col-md-1">
                            <label class="small mb-1">{{ __('Quant.') }}</label>
                            <input type="number" name="quantidade" class="form-control" min="0.01" step="any" value="{{ old('quantidade', 1) }}" required>
                        </div>
                        <div class="form-group col-md-1 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary btn-block" title="{{ __('Acrescentar') }}"><i class="fas fa-plus"></i></button>
                        </div>
                    </div>
                    @if($errors->any())
                        <div class="text-danger small">@foreach($errors->all() as $erro)<div>{{ $erro }}</div>@endforeach</div>
                    @endif
                </form>
            </div>
        @endif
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
<script>
    (function () {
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
        document.getElementById('gs-mao-form').addEventListener('submit', function (e) {
            if (!campo.value) { e.preventDefault(); alert(falta); procura.focus(); }
        });
    })();
</script>
@endif
@endsection
