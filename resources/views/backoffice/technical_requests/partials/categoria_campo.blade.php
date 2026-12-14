{{-- A categoria do problema, para se poder analisar os pedidos: o escritório escolhe-a ao abrir o pedido
     e o técnico confirma ou corrige ao fechar. Opcional. --}}
@php($categoria = old('tipo_avaria', $technicalRequest->tipo_avaria ?? null))
<div class="form-group mb-3">
    <label for="tipo_avaria" class="{{ ($canManageAll ?? true) ? '' : 'font-weight-bold d-block' }}">{{ __('Categoria do problema') }} <span class="text-muted font-weight-normal">({{ __('opcional') }})</span></label>
    <select name="tipo_avaria" id="tipo_avaria" class="form-control @error('tipo_avaria') is-invalid @enderror">
        <option value="">—</option>
        @foreach(\App\Models\TechnicalRequest::TIPOS_AVARIA as $valor => $rotulo)
            <option value="{{ $valor }}" @selected($categoria === $valor)>{{ __($rotulo) }}</option>
        @endforeach
    </select>
    @unless($canManageAll ?? true)
        <small class="text-muted">{{ __('Confirme ou corrija ao fechar o pedido.') }}</small>
    @endunless
</div>
