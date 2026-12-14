{{-- "Estive lá, falta voltar": registar a visita em que o pedido não ficou concluído
     (o que foi feito, porque é preciso voltar e, se já se souber, o dia). Fica fora do formulário do pedido. --}}
<div class="modal fade" id="visita-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form method="POST" action="{{ route('backoffice.technical_requests.visitas.store', $pedido->id) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-redo text-warning"></i> {{ __('Estive lá, falta voltar') }}</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">{{ __('Para quando o pedido não fica concluído: fica registado que esteve lá, o que fez e porque é preciso voltar.') }}</p>
                @if($errors->hasAny(['trabalho', 'motivo', 'data', 'voltar_em']))
                    <div class="alert alert-danger small py-2">@foreach($errors->only(['trabalho', 'motivo', 'data', 'voltar_em']) as $erro)<div>{{ $erro }}</div>@endforeach</div>
                @endif
                <div class="form-group">
                    <label class="small mb-1" for="visita-trabalho">{{ __('O que foi feito') }}</label>
                    <textarea name="trabalho" id="visita-trabalho" rows="3" class="form-control" required maxlength="2000"
                              placeholder="{{ __('Ex.: substituí o sensor; falta a placa do compactador') }}">{{ old('trabalho') }}</textarea>
                </div>
                <div class="form-group">
                    <label class="small mb-1 d-block">{{ __('Porque é preciso voltar') }}</label>
                    <div class="visita-motivos">
                        @foreach(\App\Models\VisitaPedido::MOTIVOS as $valor => $rotulo)
                            <label class="visita-motivo">
                                <input type="radio" name="motivo" value="{{ $valor }}" required @checked(old('motivo') === $valor)>
                                <span>{{ __($rotulo) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-sm-6 mb-sm-0">
                        <label class="small mb-1">{{ __('Quando esteve lá') }}</label>
                        <input type="datetime-local" name="data" class="form-control" value="{{ old('data', now()->format('Y-m-d\TH:i')) }}">
                    </div>
                    <div class="form-group col-sm-6 mb-0">
                        <label class="small mb-1">{{ __('Dia para voltar') }} <span class="text-muted">({{ __('opcional') }})</span></label>
                        <input type="datetime-local" name="voltar_em" class="form-control" value="{{ old('voltar_em') }}">
                        <small class="text-muted">{{ __('Com dia, o pedido fica agendado.') }}</small>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">{{ __('Cancelar') }}</button>
                <button type="submit" class="btn btn-warning"><i class="fas fa-check"></i> {{ __('Registar visita') }}</button>
            </div>
        </form>
    </div>
</div>

<style>
    .visita-motivos { display: flex; flex-wrap: wrap; gap: .35rem; }
    .visita-motivo { margin: 0; cursor: pointer; }
    .visita-motivo input { position: absolute; opacity: 0; pointer-events: none; }
    .visita-motivo span { display: inline-block; padding: .45rem .7rem; border: 2px solid #fcd34d; border-radius: 999px; background: #fffbeb;
                          color: #92400e; font-weight: 700; font-size: .85rem; }
    .visita-motivo input:checked + span { background: #f59e0b; border-color: #f59e0b; color: #fff; }
    .visita-motivo input:focus-visible + span { box-shadow: 0 0 0 3px rgba(245, 158, 11, .35); }
</style>
@if($errors->hasAny(['trabalho', 'motivo', 'data', 'voltar_em']))
    <script>document.addEventListener('DOMContentLoaded', function () { if (window.jQuery) { $('#visita-modal').modal('show'); } });</script>
@endif
