{{-- As visitas em que o pedido não ficou concluído (para o detalhe do pedido). --}}
@if($pedido->visitas->isNotEmpty())
    <div class="col-12 mt-3" id="visitas">
        <div class="technical-request-info-card text-card">
            <div class="technical-request-info-header">
                <i class="fas fa-redo"></i>
                {{ __('Visitas sem concluir') }}
            </div>
            <div class="technical-request-info-body">
                @foreach($pedido->visitas as $visita)
                    <div class="d-flex mb-2 p-2" style="gap: .7rem; border: 1px solid #fde68a; background: #fffbeb; border-radius: 10px">
                        <span class="font-weight-bold" style="color: #b45309; min-width: 2.2rem">{{ $loop->iteration }}.ª</span>
                        <div style="flex: 1">
                            <div class="small">
                                <b>{{ $visita->data->format('d/m/Y H:i') }}</b> · {{ $visita->tecnico->name ?? '—' }}
                                · <span class="badge" style="background: #f59e0b; color: #fff">{{ $visita->motivoLabel() }}</span>
                                @if($visita->voltar_em) · {{ __('voltar em :data', ['data' => $visita->voltar_em->format('d/m/Y H:i')]) }}@endif
                            </div>
                            <div style="white-space: pre-line">{{ $visita->trabalho }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endif
