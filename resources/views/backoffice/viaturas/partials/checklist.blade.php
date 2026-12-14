{{-- A checklist de um registo em etiquetas: verde se OK, vermelho (com a nota ao passar o rato) se tiver problema. --}}
<span class="d-inline-flex flex-wrap" style="gap: .25rem">
    @foreach(\App\Models\ViaturaRegisto::PONTOS as $ponto => [$nome])
        @if($registo->pontoOk($ponto))
            <span class="badge" style="background: #dcfce7; color: #166534">✓ {{ __($nome) }}</span>
        @else
            <span class="badge" style="background: #fee2e2; color: #991b1b" title="{{ $registo->pontoNota($ponto) }}">✗ {{ __($nome) }}@if($registo->pontoNota($ponto)): {{ \Illuminate\Support\Str::limit($registo->pontoNota($ponto), 40) }}@endif</span>
        @endif
    @endforeach
</span>
