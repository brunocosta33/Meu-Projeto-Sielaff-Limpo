@if($itens->onFirstPage())
    <div class="text-muted small mb-2" id="pc-info" data-total="{{ $itens->total() }}">
        @if($itens->total() === 1)
            {{ __('1 peça') }}
        @else
            {{ __(':n peças', ['n' => number_format($itens->total(), 0, ',', ' ')]) }}
        @endif
    </div>
@endif

@if($itens->isEmpty())
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center text-muted py-5">
            <i class="fas fa-search fa-2x mb-3"></i>
            <div>{{ __('Nenhuma peça encontrada.') }}</div>
            <div class="small">{{ __('Experimente só uma parte do código ou outra palavra.') }}</div>
        </div>
    </div>
@else
    <div class="pc-cartoes" id="pc-cartoes">
        @foreach($itens as $item)
            @php($v = $item->updated_at?->timestamp)
            <div class="pc-cartao">
                @if($podeEditar)
                    <div class="custom-control custom-checkbox pc-sel-caixa">
                        <input type="checkbox" class="custom-control-input pc-sel" id="pc-sel-{{ $item->id }}" value="{{ $item->id }}">
                        <label class="custom-control-label" for="pc-sel-{{ $item->id }}"><span class="sr-only">{{ __('Escolher') }}</span></label>
                    </div>
                @endif
                @if($item->temImagem())
                    <a href="{{ route('backoffice.stock.items.image', $item) }}?v={{ $v }}" class="pc-foto" data-toggle="modal" data-target="#pc-foto-modal"
                       data-src="{{ route('backoffice.stock.items.image', $item) }}?v={{ $v }}" data-nome="{{ $item->reference }} — {{ $item->name }}"
                       title="{{ __('Ver fotografia') }}">
                        <img src="{{ route('backoffice.stock.items.image.thumb', $item) }}?v={{ $v }}" alt="{{ $item->name }}" loading="lazy">
                    </a>
                @else
                    <span class="pc-foto vazia" title="{{ __('Sem fotografia') }}"><i class="fas fa-camera"></i></span>
                @endif

                <div class="pc-info">
                    <div class="pc-topo">
                        <span class="pc-codigo">{{ $item->reference }}</span>
                        <button type="button" class="btn btn-sm btn-light pc-copiar" data-codigo="{{ $item->reference }}" title="{{ __('Copiar código') }}">
                            <i class="far fa-copy"></i>
                        </button>
                        @if($podeEditar)
                            <a href="{{ route('backoffice.stock.items.edit', ['item' => $item, 'voltar' => $voltar]) }}" class="btn btn-sm btn-outline-secondary pc-editar" title="{{ __('Editar') }}">
                                <i class="fas fa-pen"></i><span class="d-none d-md-inline ml-1">{{ __('Editar') }}</span>
                            </a>
                        @endif
                    </div>
                    <div class="pc-nome">{{ $item->name }}</div>
                    @php($modelosPeca = \App\Models\Item::limparModelos($item->modelos) ?? [])
                    @if(count($modelosPeca) === count(\App\Models\Item::MODELOS))
                        <div class="pc-mods"><span class="pc-mod pc-mod-todos">{{ __('Todos os modelos') }}</span></div>
                    @elseif($modelosPeca)
                        <div class="pc-mods">
                            @foreach($modelosPeca as $chave)
                                <span class="pc-mod pc-mod-{{ $chave }}" title="{{ \App\Models\Item::MODELOS[$chave][0] }}">{{ \App\Models\Item::MODELOS[$chave][1] }}</span>
                            @endforeach
                        </div>
                    @elseif($podeEditar)
                        <div class="pc-mods"><span class="pc-mod pc-mod-sem">{{ __('sem modelo') }}</span></div>
                    @endif
                    @if(filled($item->description))
                        <div class="pc-desc">
                            @foreach(preg_split('/\s*\|\s*|\R/u', trim($item->description), -1, PREG_SPLIT_NO_EMPTY) as $linha)
                                <div>{{ $linha }}</div>
                            @endforeach
                        </div>
                    @endif
                    @if(filled($item->location))
                        <div class="pc-local"><i class="fas fa-map-marker-alt mr-1"></i>{{ $item->location }}</div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    @if($itens->hasMorePages())
        <div id="pc-mais" class="text-center my-3">
            <a href="{{ $itens->nextPageUrl() }}" class="btn btn-outline-secondary pc-mais-btn">
                {{ __('Ver mais peças') }} ({{ $itens->total() - $itens->currentPage() * $itens->perPage() }})
            </a>
        </div>
    @endif
@endif
