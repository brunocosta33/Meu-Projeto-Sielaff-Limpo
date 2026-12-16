{{-- Peças usadas no pedido: procurar no Catálogo de Peças e pôr a quantidade. Só registo: não mexe no stock.
     Grava logo, sem o botão do formulário, e também depois de o pedido estar concluído. --}}
@php($podePecas = $podeGerir || (int) $pedido->assigned_technician_id === (int) auth()->id())
<div class="pecas-pedido" data-pecas
     data-procurar="{{ route('backoffice.consumos.pecas') }}"
     data-adicionar="{{ route('backoffice.technical_requests.pecas.store', $pedido->id) }}">
    @if($comTitulo ?? false)
        <label class="d-block">{{ __('Peças usadas') }} <span class="text-muted font-weight-normal">({{ __('opcional') }})</span></label>
    @endif
    <div data-pecas-lista>
        @include('backoffice.technical_requests.partials.pecas_lista', [
            'pedido' => $pedido,
            'consumos' => $pedido->consumos()->with('guia')->get(),
            'podePecas' => $podePecas,
        ])
    </div>
    @if($podePecas)
        <div class="pecas-procura">
            <i class="fas fa-search"></i>
            <input type="search" class="form-control" data-pecas-procura autocomplete="off"
                   placeholder="{{ __('Procurar no Catálogo de Peças: código ou nome') }}">
        </div>
        <div class="pecas-resultados" data-pecas-resultados></div>
    @endif
</div>

@once
<style>
    .pecas-pedido .pecas-linha { display: flex; flex-wrap: wrap; align-items: center; gap: .35rem .6rem; padding: .5rem .65rem; border: 1px solid #e6ecf3;
                                 border-radius: 10px; background: #fbfcfe; margin-bottom: .4rem; }
    .pecas-pedido .pecas-ref { font-weight: 800; color: #1e3a5f; font-size: .85rem; background: #eef4ff; border-radius: 6px; padding: .1rem .45rem; }
    .pecas-pedido .pecas-nome { flex: 1 1 12rem; color: #1e293b; font-weight: 600; font-size: .9rem; }
    .pecas-pedido .pecas-qtd { width: 5.2rem; text-align: center; font-weight: 700; }
    .pecas-pedido .pecas-qtd-fixa { font-weight: 800; color: #1e293b; }
    .pecas-pedido .pecas-tirar { border: 0; background: none; color: #94a3b8; font-size: 1rem; padding: .15rem .35rem; border-radius: 6px; }
    .pecas-pedido .pecas-tirar:hover { color: #fff; background: #c62828; }
    .pecas-pedido .pecas-guia { font-size: .74rem; font-weight: 700; color: #15803d; background: #e8f7ee; border-radius: 999px; padding: .1rem .55rem;
                                text-decoration: none !important; }
    .pecas-pedido .pecas-guia.fechada { color: #64748b; background: #eef1f5; }
    .pecas-pedido .pecas-vazio { color: #94a3b8; font-size: .88rem; padding: .25rem 0 .5rem; }
    .pecas-pedido .pecas-nota { font-size: .8rem; color: #64748b; margin: .15rem 0 .5rem; }
    .pecas-pedido .pecas-nota.aviso { color: #b45309; }
    .pecas-pedido .pecas-procura { position: relative; margin-top: .35rem; }
    .pecas-pedido .pecas-procura i { position: absolute; left: .75rem; top: 50%; transform: translateY(-50%); color: #94a3b8; }
    .pecas-pedido .pecas-procura input { padding-left: 2.1rem; }
    .pecas-pedido .pecas-resultados { margin-top: .35rem; }
    .pecas-pedido .pecas-resultado { display: flex; align-items: center; gap: .6rem; padding: .45rem .55rem; border: 1px solid #e6ecf3; border-radius: 10px;
                                     margin-bottom: .35rem; background: #fff; flex-wrap: wrap; }
    .pecas-pedido .pecas-resultado img, .pecas-pedido .pecas-resultado .sem-foto { width: 46px; height: 46px; border-radius: 8px; object-fit: cover;
                                     flex: 0 0 46px; background: #f1f5f9; display: grid; place-items: center; color: #b6c2d1; }
    .pecas-pedido .pecas-resultado .txt { flex: 1 1 10rem; display: flex; flex-direction: column; line-height: 1.25; }
    .pecas-pedido .pecas-resultado .txt b { color: #1e3a5f; font-size: .85rem; }
    .pecas-pedido .pecas-resultado .txt span { color: #334155; font-size: .88rem; }
    .pecas-pedido .pecas-resultado .qtd { display: inline-flex; align-items: center; }
    .pecas-pedido .pecas-resultado .qtd button { width: 2rem; height: 2rem; border: 1px solid #cbd5e1; background: #fff; font-weight: 800; color: #334155; }
    .pecas-pedido .pecas-resultado .qtd button:first-child { border-radius: 8px 0 0 8px; }
    .pecas-pedido .pecas-resultado .qtd button:last-child { border-radius: 0 8px 8px 0; }
    .pecas-pedido .pecas-resultado .qtd input { width: 3.2rem; height: 2rem; border: 1px solid #cbd5e1; border-left: 0; border-right: 0; text-align: center;
                                                font-weight: 700; -moz-appearance: textfield; }
    .pecas-pedido .pecas-resultado .qtd input::-webkit-inner-spin-button { -webkit-appearance: none; }
</style>
<script>
    (function () {
        var textos = {
            juntar: @json(__('Juntar')),
            nada: @json(__('Nenhuma peça encontrada no catálogo.')),
            tirar: @json(__('Tirar esta peça do pedido?')),
            erro: @json(__('Não foi possível gravar. Tente outra vez.'))
        };

        function iniciar(caixa) {
            var lista = caixa.querySelector('[data-pecas-lista]');
            var procura = caixa.querySelector('[data-pecas-procura]');
            var resultados = caixa.querySelector('[data-pecas-resultados]');
            var token = (document.querySelector('meta[name="csrf-token"]') || {}).content;

            // Devolve true se gravou; se não, mostra a razão (por exemplo, sem stock da peça) e devolve false
            var gravar = function (url, metodo, dados) {
                return fetch(url, {
                    method: metodo,
                    credentials: 'same-origin',
                    headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: dados ? JSON.stringify(dados) : null
                }).then(function (r) {
                    return r.json().catch(function () { return {}; }).then(function (j) {
                        if (!r.ok) {
                            var erros = j && j.errors ? Object.keys(j.errors).map(function (k) { return j.errors[k][0]; }) : [];
                            throw new Error(erros[0] || textos.erro);
                        }
                        return j;
                    });
                }).then(function (j) {
                    if (typeof j.html === 'string') { lista.innerHTML = j.html; }
                    if (j.aviso) { alert(j.aviso); } // gravou, mas não havia a peça na carrinha
                    return true;
                }).catch(function (e) { alert(e.message || textos.erro); return false; });
            };

            // Mudar a quantidade ou tirar uma peça da lista
            lista.addEventListener('change', function (e) {
                var campo = e.target.closest('[data-quantidade]');
                if (campo && +campo.value > 0) {
                    gravar(campo.dataset.quantidade, 'PATCH', { quantidade: campo.value }).then(function (ok) {
                        if (!ok) { campo.value = campo.defaultValue; }
                    });
                }
            });
            lista.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && e.target.matches('[data-quantidade]')) { e.preventDefault(); e.target.blur(); }
            });
            lista.addEventListener('click', function (e) {
                var botao = e.target.closest('[data-tirar]');
                if (botao && confirm(textos.tirar)) { gravar(botao.dataset.tirar, 'DELETE'); }
            });

            if (!procura) { return; }

            var mostrar = function (itens) {
                resultados.innerHTML = '';
                if (!itens.length) {
                    resultados.innerHTML = '<div class="pecas-vazio"></div>';
                    resultados.firstChild.textContent = textos.nada;
                    return;
                }
                itens.forEach(function (item) {
                    var linha = document.createElement('div');
                    linha.className = 'pecas-resultado';
                    linha.innerHTML = (item.foto ? '<img alt="">' : '<span class="sem-foto"><i class="fas fa-cog"></i></span>')
                        + '<span class="txt"><b></b><span></span></span>'
                        + '<span class="qtd"><button type="button" data-menos>&minus;</button><input type="number" min="1" step="1" value="1"><button type="button" data-mais>+</button></span>'
                        + '<button type="button" class="btn btn-sm btn-primary" data-juntar><i class="fas fa-plus"></i> </button>';
                    if (item.foto) { linha.querySelector('img').src = item.foto; }
                    linha.querySelector('.txt b').textContent = item.referencia;
                    linha.querySelector('.txt span').textContent = item.nome;
                    linha.querySelector('[data-juntar]').appendChild(document.createTextNode(textos.juntar));
                    var qtd = linha.querySelector('input');
                    linha.querySelector('[data-menos]').onclick = function () { qtd.value = Math.max(1, (+qtd.value || 1) - 1); };
                    linha.querySelector('[data-mais]').onclick = function () { qtd.value = (+qtd.value || 0) + 1; };
                    qtd.addEventListener('keydown', function (e) {
                        if (e.key === 'Enter') { e.preventDefault(); linha.querySelector('[data-juntar]').click(); }
                    });
                    linha.querySelector('[data-juntar]').onclick = function () {
                        gravar(caixa.dataset.adicionar, 'POST', { item_id: item.id, quantidade: +qtd.value || 1 }).then(function (ok) {
                            if (ok) {
                                resultados.innerHTML = '';
                                procura.value = '';
                            }
                        });
                    };
                    resultados.appendChild(linha);
                });
            };

            var espera;
            procura.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); } });
            procura.addEventListener('input', function () {
                clearTimeout(espera);
                var texto = procura.value.trim();
                if (texto.length < 2) { resultados.innerHTML = ''; return; }
                espera = setTimeout(function () {
                    fetch(caixa.dataset.procurar + '?q=' + encodeURIComponent(texto), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                        .then(function (r) { return r.json(); })
                        .then(function (itens) { if (procura.value.trim() === texto) { mostrar(itens); } })
                        .catch(function () {});
                }, 250);
            });
        }

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-pecas]').forEach(iniciar);
        });
    })();
</script>
@endonce
