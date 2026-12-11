{{-- A lista das peças gastas num pedido (também é o que volta quando se acrescenta, muda ou tira uma peça). --}}
@forelse($consumos as $consumo)
    @php($mexe = $podePecas && $consumo->editavel())
    <div class="pecas-linha">
        <span class="pecas-ref">{{ $consumo->referencia }}</span>
        <span class="pecas-nome">{{ $consumo->descricao }}</span>
        @if($mexe)
            <input type="number" class="form-control form-control-sm pecas-qtd" min="0.01" step="any" value="{{ $consumo->quantidadeLegivel() }}"
                   data-quantidade="{{ route('backoffice.consumos.update', $consumo) }}" title="{{ __('Quantidade') }}" aria-label="{{ __('Quantidade') }}">
            <button type="button" class="pecas-tirar" data-tirar="{{ route('backoffice.consumos.destroy', $consumo) }}" title="{{ __('Tirar esta peça') }}">
                <i class="fas fa-trash-alt"></i>
            </button>
        @else
            <span class="pecas-qtd-fixa">&times; {{ $consumo->quantidadeLegivel() }}</span>
        @endif
        @if($consumo->guia)
            <a href="{{ route('backoffice.guias.show', $consumo->guia) }}" class="pecas-guia {{ $consumo->guia->isAberta() ? '' : 'fechada' }}"
               title="{{ $consumo->guia->isAberta() ? __('Está na guia aberta do técnico') : __('Está numa guia já fechada: o Excel dessa guia ficou gravado') }}">
                <i class="fas fa-file-invoice"></i> {{ $consumo->guia->codigo }}@if(!$consumo->guia->isAberta()) · {{ __('fechada') }}@endif
            </a>
        @endif
    </div>
@empty
    <div class="pecas-vazio">{{ __('Ainda não há peças registadas neste pedido.') }}</div>
@endforelse

@if($consumos->isNotEmpty())
    @if($pedido->estado !== 'concluido')
        <div class="pecas-nota"><i class="fas fa-info-circle"></i> {{ __('As peças entram na guia do técnico quando o pedido for concluído.') }}</div>
    @elseif($consumos->contains(fn ($c) => !$c->guia_id))
        <div class="pecas-nota aviso"><i class="fas fa-exclamation-circle"></i> {{ __('O técnico não tem guia aberta: estas peças entram na próxima guia dele.') }}</div>
    @endif
@endif
