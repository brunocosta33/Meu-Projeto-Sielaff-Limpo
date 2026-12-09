{{-- Botões "Cliente" (Todos / Sonae / Lidl), iguais aos das Manutenções.
     Precisa de: $rota (nome da rota da lista) e $porCliente (cliente => quantidade, de App\Support\FiltroCliente). --}}
@php
    $clienteAtual = request('cliente');
    $outrosFiltros = request()->except(['cliente', 'page']);
@endphp
@once
<style>
    .cl-filtro { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; margin-bottom: 1rem; }
    .cl-filtro .rotulo { font-size: .72rem; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: .06em; min-width: 4.2rem; }
    .cl-btn { display: inline-flex; align-items: center; gap: .35rem; border: 1px solid #dde3ea; background: #fff; border-radius: 999px;
              padding: .22rem .75rem; font-size: .82rem; font-weight: 700; color: #475569; text-decoration: none !important; }
    .cl-btn:hover { border-color: var(--fg, #94a3b8); color: var(--fg, #334155); }
    .cl-btn.on { background: var(--grad, #eef2f7); color: var(--txt, #263238); border-color: transparent; box-shadow: 0 6px 14px var(--sombra, transparent); }
    .cl-btn .n { font-weight: 800; opacity: .75; }
</style>
@endonce
<div class="cl-filtro">
    <span class="rotulo">{{ __('Cliente') }}</span>
    <a href="{{ route($rota, $outrosFiltros) }}" class="cl-btn {{ $clienteAtual ? '' : 'on' }}">
        <i class="fas fa-building"></i> {{ __('Todos os clientes') }} <span class="n">{{ array_sum($porCliente) }}</span>
    </a>
    @foreach(config('maintenance.clients', []) as $chave => $cfg)
        <a href="{{ route($rota, ['cliente' => $chave] + $outrosFiltros) }}" class="cl-btn {{ $clienteAtual === $chave ? 'on' : '' }}"
           style="--bg: {{ $cfg['bg'] }}; --fg: {{ $cfg['color'] }}; --grad: {{ $cfg['gradiente'] }}; --txt: {{ $cfg['texto'] }}; --sombra: {{ $cfg['sombra'] }}">
            <i class="fas {{ $cfg['icon'] }}"></i> {{ $cfg['label'] }} <span class="n">{{ $porCliente[$chave] ?? 0 }}</span>
        </a>
    @endforeach
    @if(($porCliente['outros'] ?? 0) > 0 || $clienteAtual === 'outros')
        <a href="{{ route($rota, ['cliente' => 'outros'] + $outrosFiltros) }}" class="cl-btn {{ $clienteAtual === 'outros' ? 'on' : '' }}">
            {{ __('Sem cliente') }} <span class="n">{{ $porCliente['outros'] ?? 0 }}</span>
        </a>
    @endif
</div>
