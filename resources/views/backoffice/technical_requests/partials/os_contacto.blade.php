{{-- O nº da ordem de serviço e o nº da call do cliente, e o contacto na loja: a hotline preenche ao abrir (opcional);
     o técnico vê, e toca no telefone para ligar. --}}
@if($canManageAll ?? true)
    <div class="form-group mb-3">
        <label for="os_cliente">{{ __('Nº da OS do cliente') }} <span class="text-muted font-weight-normal">({{ __('opcional') }})</span></label>
        <input type="text" name="os_cliente" id="os_cliente" maxlength="60" value="{{ old('os_cliente', $technicalRequest->os_cliente ?? '') }}"
               class="form-control @error('os_cliente') is-invalid @enderror" placeholder="{{ __('Ex.: nº da ordem de serviço da Lidl ou da Sonae') }}">
    </div>
    <div class="form-group mb-3">
        <label for="call_cliente">{{ __('Nº da call') }} <span class="text-muted font-weight-normal">({{ __('opcional') }})</span></label>
        <input type="text" name="call_cliente" id="call_cliente" maxlength="60" value="{{ old('call_cliente', $technicalRequest->call_cliente ?? '') }}"
               class="form-control @error('call_cliente') is-invalid @enderror" placeholder="{{ __('Ex.: nº da call da Lidl ou da Sonae') }}">
    </div>
    <div class="form-group mb-3">
        <label class="d-block mb-1">{{ __('Contacto na loja') }} <span class="text-muted font-weight-normal">({{ __('opcional') }})</span></label>
        <div class="form-row">
            <div class="col-sm-7 mb-2 mb-sm-0">
                <input type="text" name="contacto_nome" maxlength="100" value="{{ old('contacto_nome', $technicalRequest->contacto_nome ?? '') }}"
                       class="form-control @error('contacto_nome') is-invalid @enderror" placeholder="{{ __('Nome da pessoa') }}" aria-label="{{ __('Nome da pessoa') }}">
            </div>
            <div class="col-sm-5">
                <input type="tel" name="contacto_telefone" maxlength="40" value="{{ old('contacto_telefone', $technicalRequest->contacto_telefone ?? '') }}"
                       class="form-control @error('contacto_telefone') is-invalid @enderror" placeholder="{{ __('Telefone') }}" aria-label="{{ __('Telefone') }}">
            </div>
        </div>
    </div>
@else
    @if($technicalRequest->os_cliente ?? null)
        <div class="mb-3">
            <label class="font-weight-bold d-block">{{ __('Nº da OS do cliente') }}</label>
            <div class="text-muted">{{ $technicalRequest->os_cliente }}</div>
        </div>
    @endif
    @if($technicalRequest->call_cliente ?? null)
        <div class="mb-3">
            <label class="font-weight-bold d-block">{{ __('Nº da call') }}</label>
            <div class="text-muted">{{ $technicalRequest->call_cliente }}</div>
        </div>
    @endif
    @if(($technicalRequest->contacto_nome ?? null) || ($technicalRequest->contacto_telefone ?? null))
        <div class="mb-3">
            <label class="font-weight-bold d-block">{{ __('Contacto na loja') }}</label>
            <div class="text-muted">
                {{ $technicalRequest->contacto_nome }}
                @if($technicalRequest->contacto_telefone)
                    · <a href="tel:{{ preg_replace('/[^0-9+]/', '', $technicalRequest->contacto_telefone) }}"><i class="fas fa-phone-alt"></i> {{ $technicalRequest->contacto_telefone }}</a>
                @endif
            </div>
        </div>
    @endif
@endif
