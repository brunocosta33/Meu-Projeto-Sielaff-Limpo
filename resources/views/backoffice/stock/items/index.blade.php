@extends('layouts.backoffice_master')

@section('head-meta')
<title>{{ config('app.name') }} - {{ __('Stock de Peças') }}</title>
@endsection

@section('content')
<div class="row">@include('flash::message')</div>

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

<div id="stockAjaxAlert" class="alert d-none" role="alert"></div>

<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center">
                    <div>
                        <h3 class="mb-1">{{ __('Gestão de Stock') }}</h3>
                        <p class="text-muted mb-0">{{ __('Controle o armazém, distribua peças para os técnicos e registe devoluções, consumos e ajustes.') }}</p>
                    </div>
                    <div class="mt-3 mt-lg-0 ml-lg-3 d-flex flex-wrap justify-content-lg-end st-acoes">
                        @if($canManageWarehouse)
                            <a href="{{ route('backoffice.stock.items.create') }}" class="btn btn-primary">
                                <i class="fas fa-plus mr-1"></i>{{ __('Nova peça') }}
                            </a>
                            <a href="{{ route('backoffice.stock.import.index') }}" class="btn btn-outline-primary">
                                <i class="fas fa-file-import mr-1"></i>{{ __('Importar') }}
                            </a>
                            <a href="{{ route('backoffice.stock.export.items', request()->only(['q', 'is_active', 'com_stock'])) }}" class="btn btn-outline-success">
                                <i class="fas fa-file-excel mr-1"></i>{{ __('Exportar armazém') }}
                            </a>
                        @endif
                        <a href="{{ route('backoffice.stock.movements.index') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-exchange-alt mr-1"></i>{{ __('Ver movimentos') }}
                        </a>
                        <a href="{{ route('backoffice.stock.technicians.index') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-truck-loading mr-1"></i>{{ __('Stock por técnico') }}
                        </a>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-md-6 col-xl mb-3">
                        <div class="border rounded p-3 h-100 bg-light">
                            <div class="text-muted small text-uppercase">{{ __('Peças') }}</div>
                            <div class="h3 mb-0" data-summary-field="items">{{ $summary['items'] }}</div>
                        </div>
                    </div>
                    <div class="col-md-6 col-xl mb-3">
                        <div class="border rounded p-3 h-100 bg-light">
                            <div class="text-muted small text-uppercase">{{ __('Stock em armazém') }}</div>
                            <div class="h3 mb-0" data-summary-field="warehouse_stock">{{ $summary['warehouse_stock'] }}</div>
                        </div>
                    </div>
                    <div class="col-md-6 col-xl mb-3">
                        <div class="border rounded p-3 h-100 bg-light">
                            <div class="text-muted small text-uppercase">{{ __('Stock em técnicos') }}</div>
                            <div class="h3 mb-0" data-summary-field="technician_stock">{{ $summary['technician_stock'] }}</div>
                        </div>
                    </div>
                    <div class="col-md-6 col-xl mb-3">
                        <div class="border rounded p-3 h-100 bg-light">
                            <div class="text-muted small text-uppercase">{{ __('Stock total') }}</div>
                            <div class="h3 mb-0" data-summary-field="total_stock">{{ $summary['total_stock'] }}</div>
                        </div>
                    </div>
                </div>

                <form method="GET" action="{{ route('backoffice.stock.items.index') }}" class="row mt-2">
                    <div class="col-md-5 mb-2">
                        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Pesquisar por referência, nome ou descrição') }}">
                    </div>
                    <div class="col-md-3 mb-2">
                        <select name="is_active" class="form-control">
                            <option value="">{{ __('Ativas e inativas') }}</option>
                            <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>{{ __('Só ativas') }}</option>
                            <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>{{ __('Só inativas') }}</option>
                        </select>
                    </div>
                    <div class="col-md-2 mb-2">
                        <div class="form-check border rounded px-3 py-2 h-100 d-flex align-items-center">
                            <input class="form-check-input mt-0 mr-2" type="checkbox" name="com_stock" value="1" id="com_stock" {{ request()->boolean('com_stock') ? 'checked' : '' }}>
                            <label class="form-check-label" for="com_stock">{{ __('Só com stock') }}</label>
                        </div>
                    </div>
                    <div class="col-md-2 mb-2 d-flex">
                        <button class="btn btn-primary w-100 mr-2" type="submit">{{ __('Filtrar') }}</button>
                        <a href="{{ route('backoffice.stock.items.index') }}" class="btn btn-outline-secondary w-100">{{ __('Limpar') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-xl-9 mb-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 pb-0">
                <h5 class="mb-1">{{ __('Peças') }}</h5>
                <p class="text-muted mb-0">{{ __('Lista simples com stock de armazém e total distribuído pelos técnicos.') }}</p>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover st-tabela mb-0">
                        <thead>
                            <tr>
                                <th style="width: 56px"></th>
                                <th>{{ __('Referência') }}</th>
                                <th>{{ __('Nome') }}</th>
                                <th class="text-right" style="width: 80px">{{ __('Armazém') }}</th>
                                <th class="text-right" style="width: 80px">{{ __('Técnicos') }}</th>
                                <th class="text-right" style="width: 60px">{{ __('Total') }}</th>
                                @if($canManageWarehouse)
                                    <th></th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($items as $item)
                                @php
                                    $technicianStockTotal = (int) ($item->technician_stock_total ?? 0);
                                    $totalStock = (int) $item->warehouse_stock + $technicianStockTotal;
                                    // Quem tem a peça na carrinha (aparece ao passar o rato pelo número dos técnicos)
                                    $quemTem = $item->technicianStocks->map(fn ($s) => ($s->technician->name ?? '?') . ': ' . $s->quantity)->implode(' · ');
                                @endphp
                                <tr data-item-row="{{ $item->id }}">
                                    <td>
                                        @if($item->temImagem())
                                            <a href="{{ route('backoffice.stock.items.image', $item) }}" class="st-foto" data-toggle="modal" data-target="#st-foto-modal"
                                               data-src="{{ route('backoffice.stock.items.image', $item) }}?v={{ $item->updated_at?->timestamp }}" data-nome="{{ $item->reference }} — {{ $item->name }}"
                                               title="{{ __('Ver fotografia') }}">
                                                <img src="{{ route('backoffice.stock.items.image.thumb', $item) }}?v={{ $item->updated_at?->timestamp }}" alt="{{ $item->name }}" loading="lazy">
                                            </a>
                                        @else
                                            <span class="st-foto vazia" title="{{ __('Sem fotografia') }}"><i class="fas fa-camera"></i></span>
                                        @endif
                                    </td>
                                    <td>
                                        <strong class="text-nowrap">{{ $item->reference }}</strong>
                                        @if($item->description)
                                            <div class="st-desc" title="{{ $item->description }}">{{ $item->description }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $item->name }}
                                        @unless($item->is_active)
                                            <span class="badge badge-secondary ml-1" data-item-field="is_active">{{ __('Inativa') }}</span>
                                        @endunless
                                    </td>
                                    <td class="text-right">
                                        <span class="badge st-num {{ $item->warehouse_stock > 0 ? 'badge-primary' : 'st-num-zero' }}" data-item-field="warehouse_stock">{{ $item->warehouse_stock }}</span>
                                    </td>
                                    <td class="text-right {{ $technicianStockTotal ? '' : 'st-zero' }}" data-item-field="technician_stock_total" @if($quemTem) title="{{ $quemTem }}" style="cursor: help" @endif>{{ $technicianStockTotal }}</td>
                                    <td class="text-right">
                                        <strong class="{{ $totalStock ? '' : 'st-zero' }}" data-item-field="total_stock">{{ $totalStock }}</strong>
                                    </td>
                                    @if($canManageWarehouse)
                                        <td class="text-right st-botoes">
                                            <a href="{{ route('backoffice.stock.items.edit', $item) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Editar') }}">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="POST" action="{{ route('backoffice.stock.items.destroy', $item) }}" class="d-inline"
                                                  onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Apagar este artigo do catálogo? Só é possível se nunca tiver sido usado.')) }})">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" title="{{ __('Apagar') }}"><i class="fas fa-trash"></i></button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canManageWarehouse ? 7 : 6 }}" class="text-center text-muted py-4">
                                        {{ __('Ainda não existem peças registadas.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 mb-4">
        @include('backoffice.stock.partials.operation_panels', [
            'activeItems' => $activeItems,
            'technicians' => $technicians,
            'canManageWarehouse' => $canManageWarehouse,
        ])
    </div>
</div>
@endsection

@section('foot-scripts')
{{-- A fotografia de um artigo, em grande --}}
<div class="modal fade" id="st-foto-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="st-foto-nome"></h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body text-center" style="background: #0f172a">
                <img id="st-foto-img" src="" alt="" style="max-width: 100%; max-height: 70vh; border-radius: 8px">
            </div>
            <div class="modal-footer">
                <a id="st-foto-abrir" href="#" target="_blank" rel="noopener" class="btn btn-outline-primary">
                    <i class="fa fa-external-link-alt"></i> {{ __('Abrir em separado') }}
                </a>
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">{{ __('Fechar') }}</button>
            </div>
        </div>
    </div>
</div>
<style>
    .st-acoes { gap: .5rem; }
    .st-tabela td, .st-tabela th { vertical-align: middle; }
    .st-tabela th { white-space: nowrap; border-top: 0; }
    .st-tabela td, .st-tabela th { padding: .5rem .5rem; }
    .st-desc { font-size: .76rem; color: #94a3b8; max-width: 140px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .st-botoes { white-space: nowrap; width: 1%; }
    @media (max-width: 1365px) { .st-botoes form { display: block !important; margin-top: .3rem; } } /* ecrãs mais pequenos: o apagar fica por baixo */
    .st-num { min-width: 2.2rem; padding: .35rem .5rem; font-size: .8rem; }
    .st-num-zero { background: #f1f5f9; color: #94a3b8; }
    .st-zero { color: #cbd5e1; }
    .st-foto { display: inline-flex; width: 44px; height: 44px; border-radius: 10px; overflow: hidden; border: 1px solid #e2e8f0;
               background: #fff; align-items: center; justify-content: center; }
    .st-foto img { width: 100%; height: 100%; object-fit: cover; transition: transform .15s; }
    a.st-foto:hover img { transform: scale(1.08); }
    .st-foto.vazia { background: #f8fafc; border-style: dashed; color: #cbd5e1; font-size: 1.1rem; }
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.jQuery) {
        $('#st-foto-modal').on('show.bs.modal', function (e) {
            var b = $(e.relatedTarget);
            $('#st-foto-img').attr('src', b.data('src'));
            $('#st-foto-nome').text(b.data('nome'));
            $('#st-foto-abrir').attr('href', b.data('src'));
        });
    }
});
document.addEventListener('DOMContentLoaded', function () {
    const alertBox = document.getElementById('stockAjaxAlert');
    const forms = document.querySelectorAll('[data-stock-operation-form]');
    const stockTranslations = {
        selectItem: @json(__('Selecione uma peça.')),
        enterQuantity: @json(__('Indique uma quantidade.')),
        adjustNotZero: @json(__('O ajuste não pode ser zero.')),
        quantityPositive: @json(__('A quantidade tem de ser maior que zero.')),
        selectTechnician: @json(__('Selecione um técnico.')),
        selectMachine: @json(__('Selecione a máquina/nº de série.')),
        fixFields: @json(__('Existem campos por corrigir antes de gravar.')),
        saving: @json(__('A guardar...')),
        saveFailed: @json(__('Não foi possível concluir a operação.')),
        saveUnexpected: @json(__('Ocorreu um erro inesperado ao gravar a operação.')),
        saveSuccess: @json(__('Operação concluída com sucesso.')),
        active: @json(__('Ativa')),
        inactive: @json(__('Inativa')),
    };

    function showAlert(type, message) {
        alertBox.className = 'alert alert-' + type;
        alertBox.textContent = message;
        alertBox.classList.remove('d-none');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function clearAlert() {
        alertBox.className = 'alert d-none';
        alertBox.textContent = '';
    }

    function initSelectPickers(scope = document) {
        if (!(window.jQuery && typeof window.jQuery.fn.selectpicker === 'function')) {
            return;
        }

        window.jQuery(scope).find('.selectpicker').selectpicker('render');
        window.jQuery(scope).find('.selectpicker').selectpicker('refresh');
    }

    function clearFieldErrors(form) {
        form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
        form.querySelectorAll('[data-field-error]').forEach((errorBox) => {
            errorBox.textContent = '';
            errorBox.classList.add('d-none');
        });
    }

    function setFieldError(form, fieldName, message) {
        const field = form.querySelector('[name="' + fieldName + '"]');
        if (field) {
            field.classList.add('is-invalid');
        }

        const errorBox = form.querySelector('[data-field-error="' + fieldName + '"]');
        if (errorBox) {
            errorBox.textContent = message;
            errorBox.classList.remove('d-none');
        }
    }

    function validateForm(form) {
        clearFieldErrors(form);

        const item = form.querySelector('[name="item_id"]');
        const quantity = form.querySelector('[name="quantity"]');
        const technician = form.querySelector('[name="technician_id"]');
        const scope = form.querySelector('[name="adjustment_scope"]');
        let valid = true;

        if (item && !item.value) {
            setFieldError(form, 'item_id', stockTranslations.selectItem);
            valid = false;
        }

        if (quantity) {
            const quantityValue = Number(quantity.value);
            const isAdjustment = form.dataset.operationType === 'adjust';

            if (!quantity.value) {
                setFieldError(form, 'quantity', stockTranslations.enterQuantity);
                valid = false;
            } else if (isAdjustment && quantityValue === 0) {
                setFieldError(form, 'quantity', stockTranslations.adjustNotZero);
                valid = false;
            } else if (!isAdjustment && quantityValue <= 0) {
                setFieldError(form, 'quantity', stockTranslations.quantityPositive);
                valid = false;
            }
        }

        if (technician) {
            const scopeRequiresTechnician = !scope || scope.value === 'technician';
            if (scopeRequiresTechnician && !technician.value && form.dataset.requiresTechnician === 'true') {
                setFieldError(form, 'technician_id', stockTranslations.selectTechnician);
                valid = false;
            }
        }

        const machine = form.querySelector('[name="machine_id"]');
        if (machine && form.dataset.requiresMachine === 'true' && !machine.value) {
            setFieldError(form, 'machine_id', stockTranslations.selectMachine);
            valid = false;
        }

        return valid;
    }

    function updateSummary(summary) {
        Object.entries(summary).forEach(([key, value]) => {
            const node = document.querySelector('[data-summary-field="' + key + '"]');
            if (node) {
                node.textContent = value;
            }
        });

    }

    function updateItemRow(item) {
        const row = document.querySelector('[data-item-row="' + item.id + '"]');
        if (!row) {
            return;
        }

        const warehouseBadge = row.querySelector('[data-item-field="warehouse_stock"]');
        if (warehouseBadge) {
            warehouseBadge.textContent = item.warehouse_stock;
            warehouseBadge.classList.toggle('badge-primary', Number(item.warehouse_stock) > 0);
            warehouseBadge.classList.toggle('st-num-zero', Number(item.warehouse_stock) <= 0);
        }

        const technicianStock = row.querySelector('[data-item-field="technician_stock_total"]');
        if (technicianStock) {
            technicianStock.textContent = item.technician_stock_total;
        }

        const totalStock = row.querySelector('[data-item-field="total_stock"]');
        if (totalStock) {
            totalStock.textContent = item.total_stock;
        }

        const activeBadge = row.querySelector('[data-item-field="is_active"]');
        if (activeBadge) {
            activeBadge.textContent = item.is_active ? stockTranslations.active : stockTranslations.inactive;
            activeBadge.classList.toggle('badge-success', item.is_active);
            activeBadge.classList.toggle('badge-secondary', !item.is_active);
        }
    }

    async function submitForm(form) {
        const submitButton = form.querySelector('button[type="submit"]');
        const originalLabel = submitButton ? submitButton.innerHTML : '';

        if (!validateForm(form)) {
            showAlert('warning', stockTranslations.fixFields);
            return;
        }

        clearAlert();
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.innerHTML = stockTranslations.saving;
        }

        try {
            const response = await fetch(form.action, {
                method: form.method.toUpperCase(),
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                },
                body: new FormData(form),
            });

            const payload = await response.json();

            if (!response.ok) {
                clearFieldErrors(form);

                if (payload.errors) {
                    Object.entries(payload.errors).forEach(([field, messages]) => {
                        setFieldError(form, field, messages[0]);
                    });
                    showAlert('warning', stockTranslations.fixFields);
                } else {
                    showAlert('danger', payload.message || stockTranslations.saveFailed);
                }
                return;
            }

            form.reset();
            initSelectPickers(form);
            clearFieldErrors(form);
            updateSummary(payload.summary);
            updateItemRow(payload.item);
            showAlert('success', payload.message || stockTranslations.saveSuccess);
        } catch (error) {
            showAlert('danger', stockTranslations.saveUnexpected);
        } finally {
            if (submitButton) {
                submitButton.disabled = false;
                submitButton.innerHTML = originalLabel;
            }
        }
    }

    forms.forEach((form) => {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            submitForm(form);
        });

        form.querySelectorAll('input, select, textarea').forEach((field) => {
            field.addEventListener('input', function () {
                if (field.classList.contains('is-invalid')) {
                    validateForm(form);
                }
            });

            field.addEventListener('change', function () {
                if (field.name === 'adjustment_scope') {
                    const technicianField = form.querySelector('[name="technician_id"]');
                    if (technicianField) {
                        technicianField.closest('.form-group').classList.toggle('d-none', field.value !== 'technician');
                    }
                }

                if (field.classList.contains('is-invalid')) {
                    validateForm(form);
                }
            });
        });
    });

    initSelectPickers();
});
</script>
@endsection
