{{-- "Hoje e amanhã" (Dashboard, no lugar do calendário): só o essencial de cada dia — quem está na Hotline
     e no Piquete, turnos sem substituto, quem está ausente e se é feriado. O calendário completo fica em RH. --}}
<style>
    .ha-card { height: 100%; background: #fff; border-radius: 16px; box-shadow: 0 6px 18px rgba(15, 23, 42, .06); border: 1px solid #e8edf3; padding: 1rem 1.2rem; }
    .ha-card.hoje { border-left: 4px solid #1f6fd1; }
    .ha-cab { display: flex; align-items: baseline; gap: .6rem; margin-bottom: .8rem; }
    .ha-quando { font-size: .72rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #94a3b8; }
    .ha-card.hoje .ha-quando { color: #1f6fd1; }
    .ha-data { font-size: 1.05rem; font-weight: 700; color: #1e293b; }
    .ha-feriado { margin: -.2rem 0 .7rem; color: #c62828; font-weight: 700; font-size: .88rem; }
    .ha-linha { display: grid; grid-template-columns: 8.5rem 1fr; gap: .6rem; align-items: start; padding: .45rem 0; border-top: 1px solid #f1f4f8; }
    .ha-rotulo { color: #64748b; font-size: .82rem; font-weight: 600; padding-top: .2rem; white-space: nowrap; }
    .ha-rotulo i { width: 1.1rem; color: #94a3b8; }
    .ha-pessoas { display: flex; flex-wrap: wrap; gap: .35rem .9rem; }
    .ha-pessoa { display: inline-flex; align-items: center; gap: .45rem; color: #1e293b; font-size: .88rem; font-weight: 600; white-space: nowrap; }
    .ha-pessoa.fora { white-space: normal; }
    .ha-pessoa .nm { white-space: nowrap; }
    .ha-bola { flex: 0 0 26px; height: 26px; border-radius: 50%; display: grid; place-items: center; background: var(--c); color: #fff; font-size: .62rem; font-weight: 800; }
    .ha-pessoa small { color: #94a3b8; font-weight: 500; font-size: .8rem; }
    .ha-pessoa.fora .ha-bola { opacity: .45; }
    .ha-pessoa.fora small { color: #b7791f; font-weight: 600; }
    .ha-alerta { color: #c62828; }
    .ha-alerta .ha-bola { background: #fdecec; color: #c62828; border: 1px solid #f3b5bd; }
    .ha-nada { color: #b6c2d1; font-size: .85rem; padding-top: .2rem; }
    .ha-rodape { text-align: right; margin-top: .6rem; }
    .ha-rodape a { color: #1f6fd1; font-weight: 600; font-size: .85rem; }
</style>

<div class="row mb-4">
    @foreach($hojeAmanha as $i => $d)
        <div class="col-lg-6 mb-3 mb-lg-0">
            <div class="ha-card {{ $i === 0 ? 'hoje' : '' }}">
                <div class="ha-cab">
                    <span class="ha-quando">{{ $i === 0 ? __('Hoje') : __('Amanhã') }}</span>
                    <span class="ha-data">{{ ucfirst($d['dia']->translatedFormat('l, j \\d\\e F')) }}</span>
                </div>
                @if($d['feriado'])
                    <div class="ha-feriado"><i class="fas fa-flag mr-1"></i>{{ __('Feriado') }}: {{ $d['feriado'] }}</div>
                @endif

                <div class="ha-linha">
                    <span class="ha-rotulo"><i class="fas fa-headset"></i> {{ __('Hotline') }}</span>
                    <div class="ha-pessoas">
                        @forelse($d['hotline'] as $p)
                            <span class="ha-pessoa" @if($p['substitui']) title="{{ __('Substitui :nome', ['nome' => $p['substitui']]) }}" @endif>
                                <span class="ha-bola" style="--c: {{ $p['cor'] }}">{{ $p['iniciais'] }}</span>{{ $p['nome'] }} <small>{{ $p['horas'] }}</small>
                            </span>
                        @empty
                            <span class="ha-nada">—</span>
                        @endforelse
                    </div>
                </div>

                @if(count($d['piquete']))
                    <div class="ha-linha">
                        <span class="ha-rotulo"><i class="fas fa-tools"></i> {{ __('Piquete') }}</span>
                        <div class="ha-pessoas">
                            @foreach($d['piquete'] as $p)
                                <span class="ha-pessoa" @if($p['substitui']) title="{{ __('Substitui :nome', ['nome' => $p['substitui']]) }}" @endif>
                                    <span class="ha-bola" style="--c: {{ $p['cor'] }}">{{ $p['iniciais'] }}</span>{{ $p['nome'] }} <small>{{ $p['horas'] }}@if($p['zona']) · {{ $p['zona'] }}@endif</small>
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(count($d['semSubstituto']))
                    <div class="ha-linha">
                        <span class="ha-rotulo ha-alerta"><i class="fas fa-exclamation-triangle" style="color: #c62828"></i> {{ __('Sem substituto') }}</span>
                        <div class="ha-pessoas">
                            @foreach($d['semSubstituto'] as $p)
                                <span class="ha-pessoa ha-alerta"><span class="ha-bola">!</span>{{ $p['nome'] }} <small>{{ $p['horas'] }}</small></span>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(count($d['ausentes']))
                    <div class="ha-linha">
                        <span class="ha-rotulo"><i class="fas fa-user-slash"></i> {{ __('Ausentes') }}</span>
                        <div class="ha-pessoas">
                            @foreach($d['ausentes'] as $p)
                                <span class="ha-pessoa fora">
                                    <span class="ha-bola" style="--c: {{ $p['cor'] }}">{{ $p['iniciais'] }}</span><span class="nm">{{ $p['nome'] }}</span> <small>{{ $p['motivo'] }}@if($p['detalhe']) · {{ $p['detalhe'] }}@endif</small>
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endforeach
    <div class="col-12 ha-rodape">
        <a href="{{ route('backoffice.hr.team.index') }}"><i class="fas fa-calendar-alt mr-1"></i>{{ __('Calendário completo') }} <i class="fas fa-arrow-right ml-1"></i></a>
    </div>
</div>
