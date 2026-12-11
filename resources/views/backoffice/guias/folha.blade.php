{{-- A folha "Saída de stock" da guia, para mostrar à fiscalização no telemóvel: sem menus, a folha igual ao impresso
     com as peças gastas (as dos pedidos entram sozinhas) e o PDF da guia à mão. --}}
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Guia') }} {{ $guia->codigo }} — {{ __('Saída de stock') }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon.ico') }}">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    <style>
        body { background: #e9edf2; margin: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; }
        .fz-topo { background: #fff; padding: .8rem 1rem; box-shadow: 0 2px 10px rgba(15, 23, 42, .08); }
        .fz-topo h1 { font-size: 1.15rem; font-weight: 800; margin: 0; color: #111827; }
        .fz-topo .fz-info { color: #4b5563; font-size: .88rem; margin-top: .15rem; }
        .fz-botoes { display: flex; flex-wrap: wrap; gap: .45rem; margin-top: .65rem; }
        .fz-botoes a { display: inline-flex; align-items: center; gap: .4rem; padding: .55rem .9rem; border-radius: 10px; font-weight: 700;
                       font-size: .92rem; text-decoration: none; }
        .fz-pdf { background: #dc2626; color: #fff; }
        .fz-excel { background: #fff; color: #15803d; border: 1px solid #86efac; }
        .fz-voltar { background: #fff; color: #475569; border: 1px solid #cbd5e1; }
        .fz-folha { padding: .8rem; max-width: 760px; margin: 0 auto; }
        @media (max-width: 575.98px) { .fz-folha { padding: .35rem; } }
        .fz-nota { text-align: center; color: #6b7280; font-size: .78rem; padding: .3rem 1rem 1.2rem; }
    </style>
</head>
<body>
    <div class="fz-topo">
        <h1><i class="fas fa-file-invoice text-danger"></i> {{ __('Guia') }} {{ $guia->codigo }}</h1>
        <div class="fz-info">
            {{ $guia->tecnico->name ?? '' }}@if($guia->viatura) · {{ __('Viatura') }} {{ $guia->viatura }}@endif
            · {{ __('Saída de stock com :n linhas', ['n' => $linhas->count()]) }}
        </div>
        <div class="fz-botoes">
            @foreach($guia->ficheiros as $ficheiro)
                <a href="{{ route('backoffice.guias.ficheiro', $ficheiro) }}" target="_blank" rel="noopener" class="fz-pdf">
                    <i class="fas fa-file-pdf"></i> {{ __('Guia (PDF)') }}{{ $guia->ficheiros->count() > 1 ? ' ' . $loop->iteration : '' }}
                </a>
            @endforeach
            <a href="{{ route('backoffice.guias.excel', $guia) }}" class="fz-excel"><i class="fas fa-file-excel"></i> {{ __('Excel') }}</a>
            <a href="{{ route('backoffice.guias.show', $guia) }}" class="fz-voltar"><i class="fas fa-arrow-left"></i> {{ __('Voltar') }}</a>
        </div>
    </div>

    <div class="fz-folha">
        @include('backoffice.guias.partials.folha', ['guia' => $guia, 'linhas' => $linhas, 'podeMexer' => false])
    </div>
    <div class="fz-nota">{{ __('Atualizada em :data', ['data' => now()->format('d/m/Y H:i')]) }}</div>
</body>
</html>
