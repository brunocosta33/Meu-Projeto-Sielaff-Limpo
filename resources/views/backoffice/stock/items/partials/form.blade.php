@php
    $isEdit = $isEdit ?? false;
@endphp

@if($errors->any())
    <div class="alert alert-danger">
        <strong>{{ __('Existem campos por corrigir.') }}</strong>
        <ul class="mb-0 mt-2 pl-3">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="mb-1">{{ $isEdit ? __('Editar peça') : __('Criar peça') }}</h4>
                <p class="text-muted mb-0">{{ __('Registe apenas o essencial para controlar o armazém e as carrinhas.') }}</p>
            </div>
            <a href="{{ $voltar ?? route('backoffice.stock.items.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left mr-1"></i>{{ __('Voltar') }}
            </a>
        </div>

        <div class="form-row">
            <div class="form-group col-md-4">
                <label for="reference">{{ __('Referência') }}</label>
                <input type="text" name="reference" id="reference" class="form-control @error('reference') is-invalid @enderror" value="{{ old('reference', $item->reference) }}" required>
            </div>
            <div class="form-group col-md-8">
                <label for="name">{{ __('Nome') }}</label>
                <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $item->name) }}" required>
            </div>
        </div>

        {{-- Fotografia: ajuda a reconhecer a peça quando se pesquisa --}}
        <div class="form-group">
            <label for="imagem">{{ __('Fotografia') }} <span class="text-muted font-weight-normal">({{ __('opcional') }})</span></label>
            <div class="d-flex align-items-center flex-wrap" style="gap: 1rem">
                <div class="st-foto-prev" id="st-foto-prev">
                    @if($item->exists && $item->temImagem())
                        <img src="{{ route('backoffice.stock.items.image.thumb', $item) }}?v={{ $item->updated_at?->timestamp }}" alt="{{ $item->name }}">
                    @else
                        <i class="fas fa-camera"></i>
                    @endif
                </div>
                <div>
                    <input type="file" name="imagem" id="imagem" accept="image/jpeg,image/png,image/webp,image/gif" class="form-control-file @error('imagem') is-invalid @enderror">
                    <small class="form-text text-muted">{{ __('JPG, PNG ou WEBP, até 15 MB. No telemóvel pode tirar a fotografia na hora.') }}</small>
                    @if($item->exists && $item->temImagem())
                        <div class="form-check mt-1">
                            <input type="hidden" name="remover_imagem" value="0">
                            <input class="form-check-input" type="checkbox" value="1" id="remover_imagem" name="remover_imagem">
                            <label class="form-check-label text-danger" for="remover_imagem">{{ __('Remover a fotografia') }}</label>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="form-group">
            <label for="description">{{ __('Descrição') }}</label>
            <textarea name="description" id="description" rows="4" class="form-control @error('description') is-invalid @enderror">{{ old('description', $item->description) }}</textarea>
        </div>

        {{-- Modelos de máquina em que a peça serve: é por aqui que o Catálogo de Peças filtra --}}
        @php($modelosMarcados = (array) old('modelos', $item->modelos ?? []))
        <div class="form-group">
            <label class="d-block">{{ __('Modelos compatíveis') }}</label>
            <input type="hidden" name="modelos[]" value="">
            <div class="d-flex flex-wrap st-modelos">
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" id="modelo-todos">
                    <label class="custom-control-label font-weight-bold" for="modelo-todos">{{ __('Todos') }}</label>
                </div>
                @foreach(\App\Models\Item::MODELOS as $chave => [$nomeModelo])
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input st-modelo" id="modelo-{{ $chave }}" name="modelos[]" value="{{ $chave }}" @checked(in_array($chave, $modelosMarcados, true))>
                        <label class="custom-control-label" for="modelo-{{ $chave }}">{{ $nomeModelo }}</label>
                    </div>
                @endforeach
            </div>
            @error('modelos.*')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>

        <div class="form-row">
            <div class="form-group col-md-4">
                <label for="warehouse_stock">{{ __('Stock em armazém') }}</label>
                <input type="number" min="0" name="warehouse_stock" id="warehouse_stock" class="form-control @error('warehouse_stock') is-invalid @enderror" value="{{ old('warehouse_stock', $item->warehouse_stock ?? 0) }}">
            </div>
            <div class="form-group col-md-4">
                <label for="minimum_stock">{{ __('Stock mínimo') }}</label>
                <input type="number" min="0" name="minimum_stock" id="minimum_stock" class="form-control @error('minimum_stock') is-invalid @enderror" value="{{ old('minimum_stock', $item->minimum_stock ?? 0) }}" required>
            </div>
            <div class="form-group col-md-4 d-flex align-items-end">
                <div class="form-check border rounded px-3 py-2 w-100">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" value="1" id="is_active" name="is_active" {{ old('is_active', $item->is_active ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_active">
                        {{ __('Peça ativa') }}
                    </label>
                </div>
            </div>
        </div>

        <div class="text-right">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save mr-1"></i>{{ $isEdit ? __('Guardar alterações') : __('Criar peça') }}
            </button>
        </div>
    </div>
</div>

@push('styles')
<style>
    .st-foto-prev { width: 96px; height: 96px; border-radius: 12px; border: 1px dashed #cbd5e1; background: #f8fafc; display: flex;
                    align-items: center; justify-content: center; overflow: hidden; color: #94a3b8; font-size: 1.6rem; }
    .st-foto-prev img { width: 100%; height: 100%; object-fit: cover; }
    .st-modelos { gap: .5rem 1.5rem; }
</style>
@endpush
@push('scripts')
<script>
    // "Todos" marca/desmarca os quatro modelos, e fica marcado quando os quatro estão
    document.addEventListener('DOMContentLoaded', function () {
        var todos = document.getElementById('modelo-todos'), modelos = document.querySelectorAll('.st-modelo');
        if (!todos) return;
        var atualizar = function () { todos.checked = Array.prototype.every.call(modelos, function (c) { return c.checked; }); };
        todos.addEventListener('change', function () { modelos.forEach(function (c) { c.checked = todos.checked; }); });
        modelos.forEach(function (c) { c.addEventListener('change', atualizar); });
        atualizar();
    });
    document.addEventListener('DOMContentLoaded', function () {
        var campo = document.getElementById('imagem'), caixa = document.getElementById('st-foto-prev');
        if (!campo || !caixa) return;
        // Mostra logo a fotografia escolhida, antes de gravar
        campo.addEventListener('change', function () {
            if (!campo.files || !campo.files[0]) return;
            var img = document.createElement('img');
            img.src = URL.createObjectURL(campo.files[0]);
            caixa.innerHTML = ''; caixa.appendChild(img);
        });
    });
</script>
@endpush
