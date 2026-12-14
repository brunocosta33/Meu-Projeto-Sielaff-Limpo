{{-- O estado de limpeza da máquina (1 muito mau a 5 muito bom) em bolinhas, com a cor do nível: para o detalhe do pedido. --}}
@php($cores = [1 => '#dc2626', 2 => '#ea580c', 3 => '#d97706', 4 => '#65a30d', 5 => '#16a34a'])
<span class="d-inline-flex align-items-center" style="gap: .2rem" title="{{ $nivel }}/5">
    @for($i = 1; $i <= 5; $i++)
        <span style="width: .7rem; height: .7rem; border-radius: 50%; display: inline-block; background: {{ $i <= $nivel ? $cores[$nivel] : '#e2e8f0' }}"></span>
    @endfor
    <span class="ml-1 font-weight-bold" style="color: {{ $cores[$nivel] }}">{{ $nivel }}/5 · {{ __(\App\Models\TechnicalRequest::ESTADOS_LIMPEZA[$nivel] ?? '') }}</span>
</span>
