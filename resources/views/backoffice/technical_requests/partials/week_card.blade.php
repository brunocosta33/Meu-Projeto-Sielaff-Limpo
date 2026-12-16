{{-- Um pedido no quadro da semana. Arrasta-se; clicar abre o pedido.
     Os concluídos ficam no dia, a verde, e já não se arrastam. --}}
@php($cliente = $p->store?->clienteConfig())
@php($feito = $p->isConcluido())
@php($zonas = ['norte' => '#0f766e', 'centro' => '#b45309', 'sul' => '#be185d'])
<a class="sm-pedido {{ $feito ? 'feito' : '' }}" draggable="{{ ($leitura ?? false) || $feito ? 'false' : 'true' }}"
   href="{{ route('backoffice.technical_requests.show', $p->id) }}"
   data-id="{{ $p->id }}"
   data-tec="{{ $p->assigned_technician_id }}"
   data-dia="{{ $p->data_agendamento?->toDateString() }}"
   data-titulo="#{{ $p->id }} — {{ $p->store->nome_loja ?? __('Sem loja') }}"
   data-zona="{{ $p->zona ?: 'sem_zona' }}"
   style="--p: {{ $cores[$p->prioridade] ?? '#94a3b8' }}"
   title="{{ $p->descricao_problema }}">

    <span class="topo">
        <span class="n">#{{ $p->id }}</span>
        @if($p->zona)
            <span class="sm-chip clara" style="--c: {{ $zonas[$p->zona] ?? '#64748b' }}">{{ __(\App\Http\Controllers\TechnicalRequestController::ZONES[$p->zona] ?? $p->zona) }}</span>
        @endif
        {{-- Só a alta vem cheia de cor: é a que tem de saltar à vista --}}
        <span class="sm-chip {{ $p->prioridade === 'alta' ? '' : 'clara' }}" style="--c: {{ $cores[$p->prioridade] ?? '#94a3b8' }}">
            {{ __(\App\Http\Controllers\TechnicalRequestController::PRIORITIES[$p->prioridade] ?? $p->prioridade) }}
        </span>
    </span>

    <span class="loja">
        @if($cliente)
            <span class="sm-marca" style="--grad: {{ $cliente['gradiente'] }}; --txt: {{ $cliente['texto'] }}">{{ $cliente['label'] }}</span>
        @endif
        {{ $p->store->codigo_loja ?? '' }} {{ $p->store->nome_loja ?? __('Sem loja') }}
    </span>

    {{-- Nº da OS e nº da call do cliente, com as mesmas cores da HotLine e dos pedidos abertos --}}
    @if($p->os_cliente || $p->call_cliente)
        <span class="codigos" style="display: flex; flex-wrap: wrap; gap: .2rem; margin-top: .2rem">
            @if($p->os_cliente)<span title="{{ __('Nº da OS do cliente') }}" style="font-size: .68rem; font-weight: 700; border-radius: 5px; padding: 0 .35rem; background: #ccfbf1; color: #0f766e; border: 1px solid #5eead4">OS {{ $p->os_cliente }}</span>@endif
            @if($p->call_cliente)<span title="{{ __('Nº da call') }}" style="font-size: .68rem; font-weight: 700; border-radius: 5px; padding: 0 .35rem; background: #ede9fe; color: #5b21b6; border: 1px solid #c4b5fd">Call {{ $p->call_cliente }}</span>@endif
        </span>
    @endif

    @php($series = collect([$p->machine?->serial_number])
        ->merge($p->relationLoaded('machines') ? $p->machines->map(fn ($m) => $m->machine?->serial_number) : [])
        ->filter()->unique()->values())

    <span class="tipo">
        {{ __(\App\Http\Controllers\TechnicalRequestController::SERVICE_TYPES[$p->tipo_servico] ?? ($p->tipo_servico ?: '—')) }}
        @if($series->isNotEmpty())
            · <span class="serie">{{ $series->take(2)->implode(' · ') }}@if($series->count() > 2) +{{ $series->count() - 2 }}@endif</span>
        @endif
        @if($p->estado === 'aguarda_peca')<span class="peca">· {{ __('Aguarda Peça') }}</span>@endif
    </span>
    @if($feito)
        <span class="feito-l"><i class="fas fa-check-circle"></i> {{ __('Concluído') }}@if($p->data_resolucao) · {{ \Illuminate\Support\Carbon::parse($p->data_resolucao)->format('d/m H:i') }}@endif</span>
    @endif
    @if($p->descricao_problema)
        <span class="avaria">{{ $p->descricao_problema }}</span>
    @endif

    @unless(($leitura ?? false) || $feito)
        @if($p->data_agendamento)
            <button type="button" class="tirar" title="{{ __('Tirar da semana') }}"><i class="fa fa-times"></i></button>
        @endif
        <button type="button" class="mover" title="{{ __('Escolher técnico e dia') }}"><i class="fa fa-pen"></i></button>
    @endunless
</a>
