{{-- Fotografias e IBN da ficha da loja, para os ver a partir da instalação.
     $store = a loja; $grande = true na ficha da instalação (galeria), false na lista (miniaturas). --}}
@php
    $fotosLoja = $store?->photos ?? collect();
    $ibnLoja = $store?->ibnFiles ?? collect();
    $grande = $grande ?? false;
    if ($semIbn ?? false) {
        $ibnLoja = collect(); // o IBN aparece junto dos ficheiros da instalação
    }
@endphp
@once
<style>
    .il-fotos { display: flex; flex-shrink: 0; }
    .il-foto { width: 40px; height: 40px; border-radius: 8px; overflow: hidden; display: grid; place-items: center; background: #f1f5f9;
               border: 2px solid #fff; box-shadow: 0 2px 6px rgba(15, 23, 42, .18); transition: transform .15s; text-decoration: none !important; }
    .il-foto + .il-foto { margin-left: -12px; }
    .il-foto:hover { transform: translateY(-2px) scale(1.08); z-index: 1; }
    .il-foto img { width: 100%; height: 100%; object-fit: cover; }
    .il-foto-mais { font-size: .72rem; font-weight: 700; color: #475569; }
    .il-ibn { display: inline-flex; align-items: center; gap: .35rem; padding: .2rem .55rem; border-radius: 8px; background: #fef2f2;
              border: 1px solid #fecaca; color: #b91c1c; font-weight: 700; font-size: .75rem; text-decoration: none !important; white-space: nowrap; }
    .il-ibn:hover { background: #dc2626; border-color: #dc2626; color: #fff; }
    .il-loja { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; margin-top: 8px; }
    .il-galeria { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: .6rem; }
    .il-galeria a { display: block; aspect-ratio: 4 / 3; border-radius: 10px; overflow: hidden; background: #f1f5f9; box-shadow: 0 1px 4px rgba(15, 23, 42, .15); }
    .il-galeria img { width: 100%; height: 100%; object-fit: cover; transition: transform .15s; }
    .il-galeria a:hover img { transform: scale(1.04); }
</style>
@endonce

@if($grande)
    @if($fotosLoja->isEmpty() && $ibnLoja->isEmpty())
        <p class="text-muted mb-0">{{ ($semIbn ?? false) ? __('A ficha da loja ainda não tem fotografias.') : __('A ficha da loja ainda não tem fotografias nem IBN.') }}</p>
    @else
        @if($fotosLoja->isNotEmpty())
            <div class="il-galeria mb-3">
                @foreach($fotosLoja as $foto)
                    <a href="{{ route('backoffice.stores.file', $foto->id) }}" target="_blank" title="{{ $foto->nome }}">
                        <img src="{{ route('backoffice.stores.file', $foto->id) }}" alt="{{ $foto->nome }}" loading="lazy">
                    </a>
                @endforeach
            </div>
        @endif
        @if($ibnLoja->isNotEmpty())
            <div class="d-flex flex-wrap" style="gap: .4rem">
                @foreach($ibnLoja as $ibn)
                    <a href="{{ route('backoffice.stores.file', $ibn->id) }}" target="_blank" class="il-ibn" title="{{ $ibn->nome }}">
                        <i class="fa fa-file-pdf"></i> {{ __('IBN') }}{{ $ibnLoja->count() > 1 ? ' ' . $loop->iteration : '' }} <span class="font-weight-normal">— {{ $ibn->nome }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    @endif
@elseif($fotosLoja->isNotEmpty() || $ibnLoja->isNotEmpty())
    <div class="il-loja" title="{{ __('Da ficha da loja') }}">
        @if($fotosLoja->isNotEmpty())
            <div class="il-fotos">
                @foreach($fotosLoja->take(3) as $foto)
                    <a href="{{ route('backoffice.stores.file', $foto->id) }}" target="_blank" class="il-foto" title="{{ $foto->nome }}">
                        <img src="{{ route('backoffice.stores.file', $foto->id) }}" alt="{{ $foto->nome }}" loading="lazy">
                    </a>
                @endforeach
                @if($fotosLoja->count() > 3)
                    <span class="il-foto il-foto-mais">+{{ $fotosLoja->count() - 3 }}</span>
                @endif
            </div>
        @endif
        @foreach($ibnLoja as $ibn)
            <a href="{{ route('backoffice.stores.file', $ibn->id) }}" target="_blank" class="il-ibn" title="{{ $ibn->nome }}">
                <i class="fa fa-file-pdf"></i> {{ __('IBN') }}{{ $ibnLoja->count() > 1 ? ' ' . $loop->iteration : '' }}
            </a>
        @endforeach
    </div>
@endif
