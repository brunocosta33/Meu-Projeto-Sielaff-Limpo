@extends('layouts.backoffice_master')

@section('head-meta')
    <title>{{ config('app.name') }} - {{ __('A Minha Viatura') }}</title>
@endsection

@section('content')
<style>
    .mv { max-width: 760px; }
    .mv h4 { font-weight: 800; color: #0f172a; }
    .mv-card { background: #fff; border-radius: 16px; box-shadow: 0 4px 16px rgba(15, 23, 42, .06); border: 1px solid #e8edf3; padding: 1.1rem 1.2rem; margin-bottom: 1rem; }
    .mv-topo { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: 1rem; }
    .mv-matricula { font-size: 1.25rem; font-weight: 800; color: #0f172a; letter-spacing: .03em; }
    .mv-estado { font-size: .8rem; font-weight: 700; border-radius: 999px; padding: .25rem .7rem; }
    .mv-estado.feito { background: #dcfce7; color: #166534; }
    .mv-estado.falta { background: #fee2e2; color: #991b1b; }
    .mv-campo { margin-bottom: 1.1rem; }
    .mv-rot { display: block; font-weight: 700; color: #334155; font-size: .88rem; margin-bottom: .35rem; }
    .mv-rot small { font-weight: 500; color: #94a3b8; }
    .mv-km input { font-size: 1.5rem; font-weight: 800; letter-spacing: .03em; height: auto; padding: .45rem .8rem; max-width: 16rem; }
    .mv-ajuda { font-size: .8rem; color: #64748b; margin-top: .3rem; }
    .mv-feitos { font-weight: 800; color: #1f6fd1; }
    .mv-ponto { border: 1px solid #e2e8f0; border-radius: 12px; padding: .7rem .8rem; margin-bottom: .55rem; background: #fbfcfe; }
    .mv-ponto.com-problema { border-color: #fca5a5; background: #fff5f5; }
    .mv-ponto-nome b { color: #0f172a; }
    .mv-ponto-nome small { color: #94a3b8; }
    .mv-escolha { display: flex; gap: .45rem; margin-top: .45rem; flex-wrap: wrap; }
    .mv-op { margin: 0; cursor: pointer; }
    .mv-op input { position: absolute; opacity: 0; width: 1px; height: 1px; }
    .mv-op span { display: inline-block; padding: .45rem .9rem; border-radius: 999px; font-weight: 700; font-size: .88rem; border: 2px solid var(--c); color: var(--c); background: #fff; }
    .mv-op input:checked + span { background: var(--c); color: #fff; }
    .mv-op-ok { --c: #16a34a; }
    .mv-op-mal { --c: #dc2626; }
    .mv-detalhe { display: none; margin-top: .6rem; }
    .mv-ponto.com-problema .mv-detalhe { display: block; }
    .mv-fotos { display: flex; flex-wrap: wrap; gap: .4rem; margin: .4rem 0; }
    .mv-foto { position: relative; }
    .mv-foto img { width: 64px; height: 64px; object-fit: cover; border-radius: 10px; border: 1px solid #e2e8f0; }
    .mv-foto button { position: absolute; top: -6px; right: -6px; width: 20px; height: 20px; border-radius: 50%; border: 0; background: #fff; color: #94a3b8;
                      box-shadow: 0 1px 4px rgba(15, 23, 42, .25); line-height: 1; font-size: .85rem; padding: 0; }
    .mv-hist { width: 100%; font-size: .86rem; }
    .mv-hist td, .mv-hist th { padding: .35rem .4rem; border-top: 1px solid #f1f5f9; }
    .mv-hist th { font-size: .74rem; text-transform: uppercase; color: #94a3b8; border-top: 0; }
</style>

<div class="row">@include('flash::message')</div>

<div class="mv">
    <h4 class="mb-1"><i class="fas fa-car text-primary"></i> {{ __('A Minha Viatura') }}</h4>
    <p class="text-muted small mb-3">{{ __('Uma vez por mês: os quilómetros totais da viatura e uma pequena checklist.') }}</p>

    @forelse($viaturas as $v)
        <div class="mv-card">
            <div class="mv-topo">
                <div>
                    <span class="mv-matricula">{{ $v->viatura->matricula }}</span>
                    @if($v->viatura->modelo)<span class="text-muted ml-1">{{ $v->viatura->modelo }}</span>@endif
                </div>
                @if($v->registo)
                    <span class="mv-estado feito"><i class="fas fa-check"></i> {{ __('Registo de :mes feito', ['mes' => \Illuminate\Support\Str::ucfirst($mes->translatedFormat('F'))]) }}</span>
                @else
                    <span class="mv-estado falta"><i class="fas fa-exclamation-circle"></i> {{ __('Falta o registo de :mes', ['mes' => \Illuminate\Support\Str::ucfirst($mes->translatedFormat('F'))]) }}</span>
                @endif
            </div>

            @if($errors->any())
                <div class="alert alert-danger small py-2">@foreach($errors->all() as $erro)<div>{{ $erro }}</div>@endforeach</div>
            @endif

            <form method="POST" action="{{ route('backoffice.minha_viatura.store', $v->viatura) }}" enctype="multipart/form-data">
                @csrf
                <div class="mv-campo mv-km">
                    <label class="mv-rot" for="km-{{ $v->viatura->id }}">{{ __('Quilómetros totais') }}</label>
                    <input type="number" name="km" id="km-{{ $v->viatura->id }}" class="form-control" inputmode="numeric" min="{{ $v->anterior->km ?? 0 }}" required
                           value="{{ old('km', $v->registo->km ?? '') }}" data-anterior="{{ $v->anterior->km ?? '' }}" placeholder="0">
                    @if($v->anterior)
                        <div class="mv-ajuda">
                            {{ __('Último registo: :km km (:mes)', ['km' => number_format($v->anterior->km, 0, ',', ' '), 'mes' => \Illuminate\Support\Str::ucfirst($v->anterior->mes->translatedFormat('F Y'))]) }}
                            <span class="mv-feitos" data-km-feitos></span>
                        </div>
                    @endif
                </div>

                <div class="mv-campo">
                    <label class="mv-rot">{{ __('Fotografia do conta-quilómetros') }} <small>({{ __('opcional') }})</small></label>
                    @if($v->registo?->foto_km_path)
                        <div class="mv-fotos"><a href="{{ route('backoffice.viaturas.foto_km', $v->registo) }}" target="_blank" class="mv-foto"><img src="{{ route('backoffice.viaturas.foto_km', [$v->registo, 'mini' => 1]) }}" alt=""></a></div>
                    @endif
                    <input type="file" name="foto_km" accept="image/*" capture="environment" class="form-control-file">
                </div>

                <div class="mv-campo">
                    <span class="mv-rot">{{ __('Checklist') }}</span>
                    @foreach(\App\Models\ViaturaRegisto::PONTOS as $ponto => [$nome, $ajuda])
                        <div class="mv-ponto {{ old('checklist.' . $ponto . '.ok', $v->registo ? ($v->registo->pontoOk($ponto) ? '1' : '0') : '1') === '0' ? 'com-problema' : '' }}" data-ponto>
                            <div class="mv-ponto-nome"><b>{{ __($nome) }}</b> <small>{{ __($ajuda) }}</small></div>
                            <div class="mv-escolha">
                                <label class="mv-op mv-op-ok"><input type="radio" name="checklist[{{ $ponto }}][ok]" value="1"
                                    @checked(old('checklist.' . $ponto . '.ok', $v->registo ? ($v->registo->pontoOk($ponto) ? '1' : '0') : '1') === '1')><span>✓ OK</span></label>
                                <label class="mv-op mv-op-mal"><input type="radio" name="checklist[{{ $ponto }}][ok]" value="0"
                                    @checked(old('checklist.' . $ponto . '.ok', $v->registo ? ($v->registo->pontoOk($ponto) ? '1' : '0') : '1') === '0')><span>✗ {{ __('Com problema') }}</span></label>
                            </div>
                            <div class="mv-detalhe">
                                <textarea name="checklist[{{ $ponto }}][nota]" rows="2" class="form-control mb-2" maxlength="500" placeholder="{{ __('O que se passa?') }}">{{ old('checklist.' . $ponto . '.nota', $v->registo?->pontoNota($ponto)) }}</textarea>
                                @if($v->registo)
                                    <div class="mv-fotos">
                                        @foreach($v->registo->fotos->where('ponto', $ponto) as $foto)
                                            <span class="mv-foto">
                                                <a href="{{ route('backoffice.viaturas.foto', $foto) }}" target="_blank"><img src="{{ route('backoffice.viaturas.foto', [$foto, 'mini' => 1]) }}" alt=""></a>
                                                <button type="submit" form="mv-tirar-{{ $foto->id }}" title="{{ __('Tirar') }}" onclick="return confirm({{ json_encode(__('Tirar esta fotografia?')) }})">&times;</button>
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                                <input type="file" name="fotos[{{ $ponto }}][]" accept="image/*" capture="environment" multiple class="form-control-file">
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mv-campo">
                    <label class="mv-rot" for="anomalia-{{ $v->viatura->id }}">{{ __('Alguma anomalia a reportar?') }} <small>({{ __('opcional') }})</small></label>
                    <textarea name="anomalia" id="anomalia-{{ $v->viatura->id }}" rows="2" class="form-control mb-2" maxlength="2000" placeholder="{{ __('Ex.: barulho na travagem, ar condicionado não funciona…') }}">{{ old('anomalia', $v->registo->anomalia ?? '') }}</textarea>
                    @if($v->registo)
                        <div class="mv-fotos">
                            @foreach($v->registo->fotos->where('ponto', 'anomalia') as $foto)
                                <span class="mv-foto">
                                    <a href="{{ route('backoffice.viaturas.foto', $foto) }}" target="_blank"><img src="{{ route('backoffice.viaturas.foto', [$foto, 'mini' => 1]) }}" alt=""></a>
                                    <button type="submit" form="mv-tirar-{{ $foto->id }}" title="{{ __('Tirar') }}" onclick="return confirm({{ json_encode(__('Tirar esta fotografia?')) }})">&times;</button>
                                </span>
                            @endforeach
                        </div>
                    @endif
                    <input type="file" name="fotos[anomalia][]" accept="image/*" capture="environment" multiple class="form-control-file">
                </div>

                <button type="submit" class="btn btn-success btn-block font-weight-bold" style="font-size: 1.05rem; padding: .7rem 1rem; border-radius: 12px">
                    <i class="fas fa-check"></i> {{ $v->registo ? __('Corrigir o registo de :mes', ['mes' => \Illuminate\Support\Str::ucfirst($mes->translatedFormat('F'))]) : __('Gravar o registo de :mes', ['mes' => \Illuminate\Support\Str::ucfirst($mes->translatedFormat('F'))]) }}
                </button>
            </form>

            {{-- Tirar fotografias: formulários à parte (não podem ficar dentro do de cima) --}}
            @if($v->registo)
                @foreach($v->registo->fotos as $foto)
                    <form method="POST" action="{{ route('backoffice.minha_viatura.foto.delete', $foto) }}" id="mv-tirar-{{ $foto->id }}" class="d-none">@csrf @method('DELETE')</form>
                @endforeach
            @endif

            @if($v->historico->isNotEmpty())
                <div class="mt-4">
                    <span class="mv-rot">{{ __('Últimos registos') }}</span>
                    <table class="mv-hist">
                        <thead><tr><th>{{ __('Mês') }}</th><th>{{ __('Quilómetros') }}</th><th>{{ __('Checklist') }}</th><th></th></tr></thead>
                        <tbody>
                            @foreach($v->historico as $r)
                                <tr>
                                    <td class="text-nowrap">{{ \Illuminate\Support\Str::ucfirst($r->mes->translatedFormat('M Y')) }}</td>
                                    <td><b>{{ number_format($r->km, 0, ',', ' ') }}</b></td>
                                    <td>
                                        @if($r->temProblemas())
                                            <span class="text-danger font-weight-bold"><i class="fas fa-exclamation-triangle"></i> {{ __('Com problemas') }}</span>
                                        @else
                                            <span class="text-success font-weight-bold"><i class="fas fa-check"></i> OK</span>
                                        @endif
                                    </td>
                                    <td class="text-right"><a href="{{ route('backoffice.viaturas.registo.pdf', $r) }}" target="_blank" class="btn btn-sm btn-link text-danger" title="PDF"><i class="fas fa-file-pdf"></i></a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @empty
        <div class="mv-card text-muted">{{ __('Ainda não tem viatura atribuída. Fale com o escritório.') }}</div>
    @endforelse
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // "Com problema": aparece a nota e a fotografia desse ponto
        document.querySelectorAll('[data-ponto]').forEach(function (ponto) {
            ponto.querySelectorAll('input[type=radio]').forEach(function (r) {
                r.addEventListener('change', function () { ponto.classList.toggle('com-problema', r.value === '0' && r.checked); });
            });
        });
        // Os quilómetros feitos desde o último registo
        var feitos = @json(__('+:n km desde o último registo'));
        document.querySelectorAll('input[name=km][data-anterior]').forEach(function (campo) {
            var mostrar = function () {
                var alvo = campo.closest('.mv-km').querySelector('[data-km-feitos]');
                if (!alvo || campo.dataset.anterior === '') { return; }
                var n = (+campo.value || 0) - (+campo.dataset.anterior);
                alvo.textContent = campo.value && n >= 0 ? '· ' + feitos.replace(':n', String(n).replace(/\B(?=(\d{3})+(?!\d))/g, ' ')) : '';
            };
            campo.addEventListener('input', mostrar);
            mostrar();
        });
    });
</script>
@endsection
