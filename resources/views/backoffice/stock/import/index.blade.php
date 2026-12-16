@extends('layouts.backoffice_master')

@section('head-meta')
    <title>{{ config('app.name') }} - {{ __('Importar artigos') }}</title>
@endsection

@push('styles')
<style>
    .imp-passo { display: flex; gap: .75rem; align-items: flex-start; }
    .imp-passo + .imp-passo { margin-top: .9rem; }
    .imp-num { flex: 0 0 1.7rem; height: 1.7rem; border-radius: 50%; background: #e0f2fe; color: #0369a1;
               display: grid; place-items: center; font-weight: 800; font-size: .85rem; }
    .imp-passo h6 { margin: 0 0 .15rem; font-size: .92rem; font-weight: 700; color: #0f172a; }
    .imp-passo p { margin: 0; font-size: .86rem; color: #64748b; }
    .imp-cols { font-family: ui-monospace, Menlo, monospace; font-size: .8rem; background: #f8fafc;
                border: 1px solid #e2e8f0; border-radius: 8px; padding: .5rem .7rem; color: #334155; margin-top: .4rem; }

    .imp-resumo { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: .75rem; }
    .imp-caixa { border-radius: 12px; padding: .8rem 1rem; background: var(--bg); color: var(--fg); }
    .imp-caixa .num { font-size: 1.8rem; font-weight: 800; line-height: 1; }
    .imp-caixa .lbl { font-size: .78rem; font-weight: 600; margin-top: .25rem; }
    .imp-lista { max-height: 260px; overflow-y: auto; font-size: .84rem; }
    .imp-lista div { padding: .25rem .5rem; border-bottom: 1px solid #f1f5f9; }
    .imp-lista .ln { font-family: ui-monospace, Menlo, monospace; color: #94a3b8; margin-right: .4rem; }

    /* Stock da Alemanha */
    .imp-conhecidos { display: flex; flex-wrap: wrap; gap: .35rem; margin-top: .45rem; }
    .imp-conhecidos span { font-size: .78rem; background: #f1f5f9; border-radius: 999px; padding: .15rem .6rem; color: #334155; }
    .imp-conhecidos b { font-family: ui-monospace, Menlo, monospace; font-weight: 600; color: #0369a1; margin-right: .25rem; }
    .imp-ficheiro { border: 1px solid #e2e8f0; border-radius: 12px; padding: .9rem 1rem; }
    .imp-ficheiro + .imp-ficheiro { margin-top: .9rem; }
    .imp-ficheiro h6 { margin: 0; font-size: 1rem; font-weight: 700; color: #0f172a; }
    .imp-numeros { display: flex; flex-wrap: wrap; gap: .4rem; margin: .7rem 0 .5rem; }
    .imp-numeros span { font-size: .8rem; font-weight: 600; border-radius: 8px; padding: .2rem .55rem; background: var(--bg, #f1f5f9); color: var(--fg, #475569); }
    .imp-tabela { max-height: 280px; overflow-y: auto; border: 1px solid #f1f5f9; border-radius: 8px; }
    .imp-tabela table { margin: 0; font-size: .84rem; }
    .imp-tabela th { position: sticky; top: 0; background: #f8fafc; font-size: .74rem; text-transform: uppercase; color: #64748b; border-top: 0; }
    .imp-tabela td, .imp-tabela th { padding: .3rem .6rem; }
    .imp-tabela .cod { font-family: ui-monospace, Menlo, monospace; white-space: nowrap; }
    .imp-sobe { color: #15803d; font-weight: 700; }
    .imp-desce { color: #b45309; font-weight: 700; }
    .imp-zero { color: #94a3b8; font-weight: 700; }
    .imp-neg { color: #dc2626; font-weight: 800; }
</style>
@endpush

@section('content')
<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: .75rem">
            <div>
                <h4 class="mb-1"><i class="fas fa-file-import text-primary"></i> {{ __('Importar artigos') }}</h4>
                <p class="text-muted small mb-0">{{ __('Carregue a folha do armazém. Os artigos são encontrados pelo código.') }}</p>
            </div>
            <a href="{{ route('backoffice.stock.items.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fa fa-arrow-left"></i> {{ __('Voltar aos artigos') }}
            </a>
        </div>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $erro)<li>{{ $erro }}</li>@endforeach</ul></div>
@endif

@if($lager)
    {{-- Stock da Alemanha: pré-visualização --}}
    <div class="card mb-3">
        <div class="card-body">
            <h5 class="card-title">
                <i class="fa fa-eye text-primary"></i> {{ __('O que vai mudar') }}
                <small class="text-muted">· {{ __('Stock da Alemanha') }}</small>
            </h5>

            @if($lager['ignorados'])
                <div class="small mb-3" style="padding: .65rem .9rem; border-radius: 10px; background: #fff7d6; border: 1px solid #f3d27a; color: #7a5600">
                    <strong>{{ __('Ficheiros que ficam de fora:') }}</strong>
                    <ul class="mb-0">@foreach($lager['ignorados'] as $ignorado)<li>{{ $ignorado }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="POST" action="{{ route('backoffice.stock.import.lager.destinos') }}" id="imp-destinos">@csrf</form>

            @foreach($lager['ficheiros'] as $i => $f)
                @php($p = $f['previsao'])
                <div class="imp-ficheiro">
                    <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: .6rem">
                        <div>
                            <h6>
                                @if($f['destino'] === 'armazem')<i class="fas fa-warehouse text-primary mr-1"></i>@elseif($f['destino'])<i class="fas fa-truck text-primary mr-1"></i>@endif
                                {{ $f['nome_destino'] ?? __('Ainda sem destino') }}
                            </h6>
                            <div class="small text-muted">
                                Lagerbestand {{ $f['lagerort'] }} ·
                                {{ $f['data'] ? __('ficheiro de :data', ['data' => \Illuminate\Support\Carbon::parse($f['data'])->setTimezone('Europe/Berlin')->format('d/m/Y H:i')]) : __('sem data no nome do ficheiro') }}
                            </div>
                        </div>
                        @if($f['lagerort'] !== (string) config('stock.lagerort_armazem'))
                            <div class="d-flex align-items-center" style="gap: .4rem">
                                <label class="small text-muted mb-0 text-nowrap" for="destino-{{ $i }}">{{ __('Vai para') }}</label>
                                <select name="destinos[{{ $i }}]" id="destino-{{ $i }}" form="imp-destinos" class="form-control form-control-sm" onchange="this.form.submit()">
                                    <option value="">{{ __('-- Escolher --') }}</option>
                                    <option value="armazem" @selected($f['destino'] === 'armazem')>{{ __('Armazém PT') }}</option>
                                    @foreach($tecnicos as $tecnico)
                                        <option value="{{ $tecnico->id }}" @selected((string) $f['destino'] === (string) $tecnico->id)>{{ $tecnico->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>

                    @if($p)
                        <div class="imp-numeros">
                            <span>{{ __('Agora') }}: {{ $p['antes']['pecas'] }} {{ $p['antes']['pecas'] === 1 ? __('peça') : __('peças') }} ({{ $p['antes']['unidades'] }} {{ __('un.') }})</span>
                            <span style="--bg: #e0f2fe; --fg: #0369a1">{{ __('Fica') }}: {{ $p['depois']['pecas'] }} {{ $p['depois']['pecas'] === 1 ? __('peça') : __('peças') }} ({{ $p['depois']['unidades'] }} {{ __('un.') }})</span>
                            @if($p['sobem'])<span style="--bg: #dcfce7; --fg: #15803d">{{ __(':n sobem', ['n' => $p['sobem']]) }}</span>@endif
                            @if($p['descem'])<span style="--bg: #fef3c7; --fg: #b45309">{{ __(':n descem', ['n' => $p['descem']]) }}</span>@endif
                            @if($p['zeram'])<span>{{ __(':n passam a 0', ['n' => $p['zeram']]) }}</span>@endif
                            @if($p['novas'])<span style="--bg: #ede9fe; --fg: #6d28d9">{{ __(':n novas no catálogo', ['n' => $p['novas']]) }}</span>@endif
                            @if($p['gastas'])<span style="--bg: #fee2e2; --fg: #b91c1c">{{ __(':n gastas depois do ficheiro', ['n' => $p['gastas']]) }}</span>@endif
                        </div>
                        @if($p['linhas'])
                            <div class="imp-tabela">
                                <table class="table table-sm">
                                    <thead><tr>
                                        <th>{{ __('Código') }}</th><th>{{ __('Peça') }}</th>
                                        <th class="text-right">{{ __('Agora') }}</th><th class="text-right">{{ __('Fica') }}</th>
                                    </tr></thead>
                                    <tbody>
                                        @foreach($p['linhas'] as $l)
                                            <tr>
                                                <td class="cod">{{ $l['codigo'] }}</td>
                                                <td>
                                                    {{ $l['nome'] }}
                                                    @if($l['novo'])<span class="badge badge-light border">{{ __('nova') }}</span>@endif
                                                    @if($l['gastas'])<div class="small text-danger">{{ __(':n gasta(s) depois do ficheiro, já descontada(s)', ['n' => $l['gastas']]) }}</div>@endif
                                                </td>
                                                <td class="text-right">{{ $l['antes'] }}</td>
                                                <td class="text-right {{ $l['depois'] < 0 ? 'imp-neg' : ($l['depois'] === 0 ? 'imp-zero' : ($l['depois'] > $l['antes'] ? 'imp-sobe' : 'imp-desce')) }}">{{ $l['depois'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="small text-success mb-0"><i class="fa fa-check"></i> {{ __('Já está igual ao ficheiro.') }}</p>
                        @endif
                    @else
                        <p class="small text-danger mb-0 mt-2"><i class="fa fa-exclamation-triangle"></i> {{ __('Escolha para onde vai este ficheiro.') }}</p>
                    @endif

                    @if($f['problemas'])
                        <div class="small text-danger mt-2">
                            {{ __('Linhas ignoradas:') }} {{ implode(' · ', $f['problemas']) }}
                        </div>
                    @endif
                </div>
            @endforeach

            @if($lager['repetidos'])
                <p class="text-danger small mt-3 mb-0"><i class="fa fa-exclamation-triangle"></i> {{ __('Há dois ficheiros para o mesmo sítio. Cada ficheiro tem de ir para um sítio diferente.') }}</p>
            @endif

            <div class="mt-3">
                <form method="POST" action="{{ route('backoffice.stock.import.lager.apply') }}" class="d-inline">
                    @csrf
                    <button class="btn btn-primary" @disabled(!$lager['pronto'])>
                        <i class="fa fa-check"></i> {{ __('Aplicar') }}
                    </button>
                </form>
                <form method="POST" action="{{ route('backoffice.stock.import.lager.cancel') }}" class="d-inline">
                    @csrf
                    <button class="btn btn-outline-secondary">{{ __('Cancelar') }}</button>
                </form>
                <p class="text-muted small mt-2 mb-0">
                    <i class="fa fa-info-circle"></i>
                    {{ __('Ao aplicar, cada sítio fica igual ao seu ficheiro: o que não vem no ficheiro passa a 0. Os nomes e as fotografias das peças não mudam.') }}
                </p>
            </div>
        </div>
    </div>
@elseif(!$previsao)
    {{-- Stock da Alemanha: escolher os ficheiros --}}
    <div class="card mb-3">
        <div class="card-body">
            <div class="row">
                <div class="col-lg-7 mb-3 mb-lg-0">
                    <h5 class="card-title mb-1"><i class="fas fa-truck-loading text-primary"></i> {{ __('Stock da Alemanha') }}</h5>
                    <p class="text-muted small mb-3">{{ __('Os ficheiros «Lagerbestand» que vêm da Alemanha, um por armazém: o Armazém PT ou a carrinha de um técnico. Pode escolher vários de uma vez.') }}</p>
                    <form method="POST" action="{{ route('backoffice.stock.import.lager.preview') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="form-group">
                            <input type="file" name="ficheiros[]" class="form-control-file" accept=".csv,.txt,.xlsx,.xls" multiple required>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fa fa-eye"></i> {{ __('Ver o que vai mudar') }}</button>
                    </form>
                </div>
                <div class="col-lg-5">
                    <div class="imp-passo">
                        <span class="imp-num">1</span>
                        <div>
                            <h6>{{ __('Cada ficheiro vai para o seu sítio') }}</h6>
                            <p>{{ __('Pelo número do armazém que vem no ficheiro:') }}</p>
                            <div class="imp-conhecidos">
                                @foreach($conhecidos as $numero => $nome)
                                    <span><b>{{ $numero }}</b>{{ $nome }}</span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="imp-passo">
                        <span class="imp-num">2</span>
                        <div>
                            <h6>{{ __('Fica igual ao ficheiro') }}</h6>
                            <p>{{ __('O que vem no ficheiro fica com essa quantidade e o resto passa a 0.') }}</p>
                        </div>
                    </div>
                    <div class="imp-passo">
                        <span class="imp-num">3</span>
                        <div>
                            <h6>{{ __('Peças gastas depois do ficheiro') }}</h6>
                            <p>{{ __('As que o técnico registou depois da hora do ficheiro voltam a sair, porque o ficheiro ainda não as tinha.') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-7 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title"><i class="fa fa-upload text-success"></i> {{ __('Escolher o ficheiro') }}</h5>
                    <form method="POST" action="{{ route('backoffice.stock.import.preview') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="form-group">
                            <input type="file" name="ficheiro" class="form-control-file" accept=".csv,.txt,.xlsx,.xls" required>
                            <small class="form-text text-muted">{{ __('CSV ou Excel (xlsx, xls), até 10 MB.') }}</small>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fa fa-eye"></i> {{ __('Ver o que vai acontecer') }}</button>
                        <a href="{{ route('backoffice.stock.import.template') }}" class="btn btn-outline-secondary">
                            <i class="fa fa-download"></i> {{ __('Descarregar modelo') }}
                        </a>
                    </form>
                    <p class="text-muted small mb-0 mt-3">
                        <i class="fa fa-info-circle"></i>
                        {{ __('Nada é gravado agora. Primeiro mostro-lhe o que muda, e só aplica se confirmar.') }}
                    </p>
                </div>
            </div>
        </div>
        <div class="col-lg-5 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title"><i class="fa fa-list-ol text-secondary"></i> {{ __('Como funciona') }}</h5>
                    <div class="imp-passo">
                        <span class="imp-num">1</span>
                        <div>
                            <h6>{{ __('Encontra pelo código') }}</h6>
                            <p>{{ __('Código que não existe cria o artigo. Código conhecido actualiza-o.') }}</p>
                        </div>
                    </div>
                    <div class="imp-passo">
                        <span class="imp-num">2</span>
                        <div>
                            <h6>{{ __('A quantidade substitui') }}</h6>
                            <p>{{ __('Se a folha diz 7, fica 7. Carregar o mesmo ficheiro outra vez não duplica nada.') }}</p>
                        </div>
                    </div>
                    <div class="imp-passo">
                        <span class="imp-num">3</span>
                        <div>
                            <h6>{{ __('O que não vem na folha não se toca') }}</h6>
                            <p>{{ __('Os artigos que não estiverem no ficheiro ficam como estão.') }}</p>
                        </div>
                    </div>
                    <div class="imp-cols">
                        codigo ; nome ; quantidade ; localizacao
                    </div>
                    <small class="form-text text-muted">{{ __('Só o código e o nome são obrigatórios. Aceita vírgula ou ponto e vírgula.') }}</small>
                </div>
            </div>
        </div>
    </div>
@else
    {{-- Pré-visualização --}}
    <div class="card mb-3">
        <div class="card-body">
            <h5 class="card-title">
                <i class="fa fa-eye text-primary"></i> {{ __('O que vai acontecer') }}
                <small class="text-muted">· {{ $previsao['nome_ficheiro'] }}</small>
            </h5>

            <div class="imp-resumo mb-3">
                <div class="imp-caixa" style="--bg: #e0f2fe; --fg: #0369a1">
                    <div class="num">{{ $previsao['novos'] }}</div><div class="lbl">{{ __('artigos novos') }}</div>
                </div>
                <div class="imp-caixa" style="--bg: #dcfce7; --fg: #15803d">
                    <div class="num">{{ $previsao['atualizados'] }}</div><div class="lbl">{{ __('actualizados') }}</div>
                </div>
                <div class="imp-caixa" style="--bg: {{ $previsao['problemas'] ? '#fef2f2' : '#f1f5f9' }}; --fg: {{ $previsao['problemas'] ? '#b91c1c' : '#64748b' }}">
                    <div class="num">{{ count($previsao['problemas']) }}</div><div class="lbl">{{ __('linhas com problemas') }}</div>
                </div>
                <div class="imp-caixa" style="--bg: #f1f5f9; --fg: #475569">
                    <div class="num">{{ $previsao['total'] }}</div><div class="lbl">{{ __('linhas lidas') }}</div>
                </div>
            </div>

            @if($previsao['problemas'])
                <h6 class="text-uppercase small font-weight-bold text-danger">{{ __('Estas linhas vão ser ignoradas') }}</h6>
                <div class="imp-lista mb-3">
                    @foreach($previsao['problemas'] as $p)
                        <div><span class="ln">{{ __('linha') }} {{ $p['linha'] }}</span> {{ $p['erro'] }}</div>
                    @endforeach
                </div>
            @endif

            @if($previsao['nomes_alterados'])
                <h6 class="text-uppercase small font-weight-bold text-muted">{{ __('Nomes que mudam') }}</h6>
                <div class="imp-lista mb-3">
                    @foreach($previsao['nomes_alterados'] as $n)
                        <div><span class="ln">{{ $n['codigo'] }}</span> {{ $n['de'] }} <i class="fa fa-arrow-right text-muted mx-1"></i> <strong>{{ $n['para'] }}</strong></div>
                    @endforeach
                </div>
            @endif

            @if(count($previsao['validas']))
                <form method="POST" action="{{ route('backoffice.stock.import.apply') }}" class="d-inline">
                    @csrf
                    <button class="btn btn-primary">
                        <i class="fa fa-check"></i>
                        {{ __('Aplicar a :total linhas', ['total' => count($previsao['validas'])]) }}
                    </button>
                </form>
            @else
                <p class="text-danger mb-2"><i class="fa fa-exclamation-triangle"></i> {{ __('Não há nenhuma linha aproveitável neste ficheiro.') }}</p>
            @endif
            <form method="POST" action="{{ route('backoffice.stock.import.cancel') }}" class="d-inline">
                @csrf
                <button class="btn btn-outline-secondary">{{ __('Cancelar') }}</button>
            </form>
        </div>
    </div>
@endif
@endsection
