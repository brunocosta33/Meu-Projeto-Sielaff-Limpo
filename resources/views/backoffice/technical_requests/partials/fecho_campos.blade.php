{{-- Ao fechar o pedido (opcional): o estado de limpeza da máquina, de 1 (muito mau) a 5 (muito bom).
     Só aparece com o estado "Concluído" (ver form_scripts). --}}
@php($limpeza = (int) old('estado_limpeza', $technicalRequest->estado_limpeza ?? 0))
<div class="form-group mt-3 mb-0" id="fecho_group">
    <label class="d-block">{{ __('Estado de limpeza da máquina') }} <span class="text-muted font-weight-normal">({{ __('opcional') }})</span></label>
    <div class="limpeza-escolha" role="radiogroup" aria-label="{{ __('Estado de limpeza da máquina') }}">
        <label class="limp-op" title="{{ __('Sem indicação') }}">
            <input type="radio" name="estado_limpeza" value="" @checked(!$limpeza)><span>—</span>
        </label>
        @foreach(\App\Models\TechnicalRequest::ESTADOS_LIMPEZA as $nivel => $rotulo)
            <label class="limp-op limp-{{ $nivel }}" title="{{ $nivel }} · {{ __($rotulo) }}">
                <input type="radio" name="estado_limpeza" value="{{ $nivel }}" @checked($limpeza === $nivel)>
                <span><b>{{ $nivel }}</b><small>{{ __($rotulo) }}</small></span>
            </label>
        @endforeach
    </div>
</div>

@once
<style>
    .limpeza-escolha { display: flex; flex-wrap: wrap; gap: .4rem; }
    .limpeza-escolha .limp-op { margin: 0; cursor: pointer; }
    .limpeza-escolha .limp-op input { position: absolute; opacity: 0; pointer-events: none; }
    .limpeza-escolha .limp-op span { display: flex; flex-direction: column; align-items: center; justify-content: center; min-width: 3.4rem; height: 3.1rem;
                                     padding: 0 .4rem; border-radius: 10px; border: 2px solid var(--c, #cbd5e1); color: var(--c, #64748b); background: #fff; line-height: 1.1; }
    .limpeza-escolha .limp-op b { font-size: 1.05rem; }
    .limpeza-escolha .limp-op small { font-size: .66rem; font-weight: 700; white-space: nowrap; }
    .limpeza-escolha .limp-op input:checked + span { background: var(--c, #64748b); color: #fff; }
    .limpeza-escolha .limp-op input:focus-visible + span { box-shadow: 0 0 0 3px rgba(31, 111, 209, .35); }
    .limpeza-escolha .limp-1 { --c: #dc2626; }
    .limpeza-escolha .limp-2 { --c: #ea580c; }
    .limpeza-escolha .limp-3 { --c: #d97706; }
    .limpeza-escolha .limp-4 { --c: #65a30d; }
    .limpeza-escolha .limp-5 { --c: #16a34a; }
</style>
@endonce
