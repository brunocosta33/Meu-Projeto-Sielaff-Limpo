{{-- A partir do dia 25: falta o registo mensal da viatura (técnico, ou alguém do escritório com viatura) --}}
@if(\App\Models\Viatura::faltaRegistoDoMes(auth()->id()))
    <div class="d-flex flex-wrap align-items-center" style="gap: .6rem; margin-bottom: 1rem; padding: .7rem 1rem; border-radius: 12px; background: #fff7d6; border: 1px solid #f3d27a; color: #7a5600">
        <i class="fas fa-car"></i>
        <span style="font-size: .88rem; font-weight: 600">
            {{ __('Falta o registo mensal da viatura (quilómetros e checklist).') }}
            <span style="font-weight: 800">{{ \App\Models\Viatura::prazoDoMes() }}</span>
        </span>
        <a href="{{ route('backoffice.minha_viatura.index') }}" class="btn btn-sm btn-warning font-weight-bold" style="margin-left: auto; border-radius: 9px">{{ __('Fazer agora') }}</a>
    </div>
@endif
