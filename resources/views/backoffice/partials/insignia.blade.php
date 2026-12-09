{{-- Etiqueta do cliente da loja (Sonae / Lidl), igual à das Manutenções; cores em config/maintenance.php --}}
@php($clienteLoja = isset($store) && $store ? $store->clienteConfig() : null)
@if($clienteLoja)
    <span class="loja-insignia" style="display:inline-flex; align-items:center; gap:.32rem; font-size:.7rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; padding:.2rem .6rem; border-radius:999px; white-space:nowrap; vertical-align:middle; background: {{ $clienteLoja['gradiente'] }}; color: {{ $clienteLoja['texto'] }}; box-shadow: 0 4px 10px {{ $clienteLoja['sombra'] }};"><i class="fa {{ $clienteLoja['icon'] }}"></i>{{ $clienteLoja['label'] }}</span>
@elseif(isset($store) && $store && filled($store->insignia))
    <span class="loja-insignia" style="display:inline-flex; align-items:center; font-size:.7rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; padding:.2rem .6rem; border-radius:999px; white-space:nowrap; vertical-align:middle; background:#f1f5f9; color:#475569;">{{ $store->insignia }}</span>
@endif
