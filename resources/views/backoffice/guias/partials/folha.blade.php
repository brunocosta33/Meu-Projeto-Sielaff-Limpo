{{-- A folha "Saída de stock" (Imp 002) igual ao impresso: o cabeçalho da Sielaff, a viatura e o código da guia,
     as peças gastas (as dos pedidos entram sozinhas) e as linhas em branco para preencher.
     Com $podeMexer, as linhas em branco abrem "Preencher linha" e as preenchidas "Corrigir linha". --}}
@php($podeMexer = $podeMexer ?? false)
@php($vazias = max(\App\Services\SaidasDeStockExcel::LINHAS_DA_FOLHA - $linhas->count(), $podeMexer ? 3 : 0))
<div class="imp002-palco" data-imp002-palco>
    <div class="imp002" data-imp002>
        <div class="imp002-cab">
            <img src="{{ asset('images/sielaff-imp002.jpg') }}" alt="Sielaff" class="imp002-logo">
            <div class="imp002-empresa">
                @foreach(\App\Services\SaidasDeStockExcel::EMPRESA as $linhaEmpresa)<div>{{ $linhaEmpresa }}</div>@endforeach
            </div>
        </div>

        <table class="imp002-grelha">
            <colgroup>
                <col style="width: 12.9%"><col style="width: 8.1%"><col style="width: 9.1%"><col style="width: 17.1%">
                <col style="width: 14%"><col style="width: 27.6%"><col style="width: 11.2%">
            </colgroup>
            <tr><td colspan="7" class="imp002-titulo">SAÍDA DE STOCK</td></tr>
            <tr>
                <td colspan="7" class="imp002-linha2">
                    <span>Viatura: <b>{{ $guia->viatura }}</b></span>
                    <span>Doc. AT a que se refere: <b>{{ $guia->codigo }}</b></span>
                </td>
            </tr>
            <tr class="imp002-cabecalho">
                <th>Data</th><th>Hora</th><th>Cód. Loja</th><th>Localidade</th><th>Cód. Produto</th><th>Descrição</th><th>Quantidade</th>
            </tr>
            @foreach($linhas as $linha)
                @php($quando = $linha->dataSaida())
                @php($loja = $linha->lojaSaida())
                @php($mexe = $podeMexer && $linha->editavel())
                <tr class="imp002-cheia {{ $mexe ? 'imp002-mexe' : '' }} {{ $podeMexer && !$linha->technical_request_id ? 'imp002-mao' : '' }}"
                    @if($mexe)
                        data-corrigir
                        data-descricao="{{ $linha->referencia }} — {{ $linha->descricao }}"
                        data-quantidade="{{ $linha->quantidadeLegivel() }}"
                        data-atualizar="{{ route('backoffice.consumos.update', $linha) }}"
                        data-apagar="{{ route('backoffice.consumos.destroy', $linha) }}"
                        title="{{ __('Corrigir esta linha') }}"
                    @endif
                    @if($linha->technical_request_id) data-pedido="#{{ $linha->technical_request_id }}" @endif>
                    <td>{{ $quando?->format('d-m-Y') }}</td>
                    <td>{{ $quando?->format('H:i') }}</td>
                    <td>{{ $loja?->codigo_loja }}</td>
                    <td>{{ $loja ? ($loja->cidade ?: $loja->nome_loja) : '' }}</td>
                    <td>{{ $linha->referencia }}</td>
                    <td class="imp002-desc">{{ $linha->descricao }}</td>
                    <td>{{ $linha->quantidadeLegivel() }}</td>
                </tr>
            @endforeach
            @for($i = 0; $i < $vazias; $i++)
                <tr class="imp002-vazia" @if($podeMexer) data-preencher title="{{ __('Preencher uma linha') }}" @endif>
                    <td>@if($podeMexer && $i === 0)<span class="imp002-mais"><i class="fas fa-plus"></i></span>@endif</td><td></td><td></td><td></td><td></td><td></td><td></td>
                </tr>
            @endfor
        </table>

        <div class="imp002-tecnico">Técnico: <span>{{ $guia->tecnico->name ?? '' }}</span></div>
        <div class="imp002-rodape">{{ \App\Services\SaidasDeStockExcel::IMPRESSO }}</div>
    </div>
</div>

@once
<style>
    .imp002-palco { overflow: hidden; }
    .imp002 { width: 700px; margin: 0 auto; background: #fff; color: #000; padding: 22px 26px 18px; box-shadow: 0 2px 14px rgba(15, 23, 42, .12);
              border: 1px solid #e5e7eb; font-family: 'Aptos Narrow', 'Arial Narrow', 'Helvetica Neue', Arial, sans-serif; font-size: 13.5px;
              transform-origin: top left; }
    .imp002-cab { display: flex; align-items: flex-start; margin-bottom: 14px; min-height: 76px; }
    .imp002-logo { width: 81px; height: 76px; object-fit: contain; flex: 0 0 81px; }
    .imp002-empresa { flex: 1; text-align: center; font-size: 11px; line-height: 1.35; padding-right: 81px; }
    .imp002-grelha { width: 100%; border-collapse: collapse; table-layout: fixed; }
    .imp002-grelha td, .imp002-grelha th { height: 21px; padding: 0 3px; text-align: center; vertical-align: middle; white-space: nowrap;
                                           overflow: hidden; text-overflow: ellipsis; font-weight: 400; }
    .imp002-titulo { font-size: 19px; font-weight: 700 !important; height: 27px !important; }
    .imp002-linha2 { height: 38px !important; text-align: left !important; font-size: 15px; }
    .imp002-linha2 span:first-child { display: inline-block; width: 44%; }
    .imp002-linha2 b { font-weight: 600; }
    .imp002-cabecalho th { border-top: 2px solid #000; border-bottom: 2px solid #000; border-left: 1px solid #000; border-right: 1px solid #000; }
    .imp002-cabecalho th:first-child { border-left: 2px solid #000; border-right: 2px solid #000; }
    .imp002-cabecalho th:last-child { border-right: 2px solid #000; }
    .imp002-cheia td, .imp002-vazia td { border: 1px solid #000; }
    .imp002-desc { font-size: 12.5px; }
    .imp002-tecnico { margin-top: 26px; font-size: 14px; }
    .imp002-tecnico span { display: inline-block; min-width: 260px; border-bottom: 1px solid #000; padding: 0 6px; }
    .imp002-rodape { margin-top: 18px; font-size: 10.5px; color: #333; }
    /* No site: as linhas em que se pode mexer */
    .imp002-mexe, .imp002-vazia[data-preencher] { cursor: pointer; }
    .imp002-mexe:hover td { background: #eef4ff; }
    .imp002-vazia[data-preencher]:hover td { background: #f3fbf6; }
    .imp002-mao td { color: #1e3a8a; }
    .imp002-mais { display: inline-grid; place-items: center; width: 18px; height: 18px; border-radius: 50%; background: #16a34a; color: #fff; font-size: 10px; }
    @media print { .imp002 { box-shadow: none; border: 0; } }
</style>
<script>
    // A folha tem a largura do impresso; num ecrã mais estreito (telemóvel) encolhe para caber toda
    (function () {
        function ajustar() {
            document.querySelectorAll('[data-imp002-palco]').forEach(function (palco) {
                var folha = palco.querySelector('[data-imp002]');
                folha.style.transform = '';
                var escala = Math.min(1, palco.clientWidth / folha.offsetWidth);
                folha.style.transform = escala < 1 ? 'scale(' + escala + ')' : '';
                palco.style.height = (folha.offsetHeight * escala) + 'px';
            });
        }
        window.addEventListener('load', ajustar);
        window.addEventListener('resize', ajustar);
        document.addEventListener('DOMContentLoaded', ajustar);
    })();
</script>
@endonce
