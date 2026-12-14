{{-- As fotografias de um registo (o conta-quilómetros primeiro), em miniaturas que abrem a fotografia. --}}
<span class="d-inline-flex flex-wrap" style="gap: .3rem">
    @if($registo->foto_km_path)
        <a href="{{ route('backoffice.viaturas.foto_km', $registo) }}" target="_blank" title="{{ __('Conta-quilómetros') }}">
            <img src="{{ route('backoffice.viaturas.foto_km', [$registo, 'mini' => 1]) }}" alt="" style="width: 40px; height: 40px; object-fit: cover; border-radius: 8px; border: 2px solid #93c5fd">
        </a>
    @endif
    @foreach($registo->fotos as $foto)
        <a href="{{ route('backoffice.viaturas.foto', $foto) }}" target="_blank" title="{{ $foto->ponto === 'anomalia' ? __('Anomalia') : __(\App\Models\ViaturaRegisto::PONTOS[$foto->ponto][0] ?? $foto->ponto) }}">
            <img src="{{ route('backoffice.viaturas.foto', [$foto, 'mini' => 1]) }}" alt="" style="width: 40px; height: 40px; object-fit: cover; border-radius: 8px; border: 2px solid #fca5a5">
        </a>
    @endforeach
</span>
