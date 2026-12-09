@extends('layouts.backoffice_master')

@section('head-meta')
    <title>{{ config('app.name') }} - {{ __('Editar Instalação') }}</title>
@endsection

@section('content')
<div class="row">
    <div class="col">
        <div class="card">
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <h5 class="card-title mb-4">{{ __('Editar Instalação') }}</h5>

                {{-- FORMULÁRIO DE EDIÇÃO --}}
                {!! Form::model($installation, ['route' => ['backoffice.installations.update', $installation->id], 'method' => 'PUT', 'files' => true]) !!}
                {{ csrf_field() }}

                <div class="form-group">
                    <label>{{ __('Loja') }}</label>
                    <select name="store_id" class="form-control" required>
                        @foreach($stores as $store)
                            <option value="{{ $store->id }}" {{ $installation->store_id == $store->id ? 'selected' : '' }}>
                                {{ $store->nome_loja }} ({{ $store->codigo_loja }}){{ filled($store->insignia) ? ' · ' . ucfirst($store->insignia) : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label>{{ __('Equipa Técnica') }}</label>
                    <select name="team_id" class="form-control" required>
                        @foreach($teams as $team)
                            <option value="{{ $team->id }}" {{ $installation->team_id == $team->id ? 'selected' : '' }}>
                                {{ $team->nome }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <label for="scheduled_date" style="font-size: 0.95em;">{{ __('Data') }}</label>
                <input type="date" id="scheduled_date" name="scheduled_date" class="form-control" style="max-width: 180px;" value="{{ \Carbon\Carbon::parse($installation->scheduled_date)->format('Y-m-d') }}" required>

                <label for="scheduled_time" style="font-size: 0.95em;">{{ __('Hora') }}</label>
                <input type="time" id="scheduled_time" name="scheduled_time" class="form-control" style="max-width: 120px;" value="{{ \Carbon\Carbon::parse($installation->scheduled_time)->format('H:i') }}" required>

                <div class="form-group">
                    <label>{{ __('Tipo de Serviço') }}</label>
                    <select name="tipo_servico" class="form-control" required>
                        <option value="Instalação" {{ $installation->tipo_servico == 'Instalação' ? 'selected' : '' }}>{{ __('Instalação') }}</option>
                        <option value="Desinstalação" {{ $installation->tipo_servico == 'Desinstalação' ? 'selected' : '' }}>{{ __('Desinstalação') }}</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>{{ __('Estado') }}</label>
                    <select name="status" class="form-control" required>
                        <option value="Agendado" {{ $installation->status == 'Agendado' ? 'selected' : '' }}>{{ __('Agendado') }}</option>
                        <option value="Concluído" {{ $installation->status == 'Concluído' ? 'selected' : '' }}>{{ __('Concluído') }}</option>
                        <option value="Cancelado" {{ $installation->status == 'Cancelado' ? 'selected' : '' }}>{{ __('Cancelado') }}</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>{{ __('Observações') }}</label>
                    <textarea name="observacoes" class="form-control">{{ $installation->observacoes }}</textarea>
                </div>

                <div class="form-group mt-3">
                    <label>{{ __('Adicionar ficheiros relacionados') }}</label>
                    <input type="file" name="pdfs[]" class="form-control" accept="application/pdf,image/*" multiple>
                    <small class="form-text text-muted">{{ __('Pode selecionar vários PDFs ou imagens.') }}</small>
                </div>

                {{-- Documento da pré-visita: ao anexá-lo, a pré-visita fica fechada --}}
                <div class="form-group mt-3" id="pre-visita">
                    <label><i class="fa fa-clipboard-check text-success mr-1"></i>{{ __('Documento da pré-visita') }}</label>
                    @php($docsPreVisita = $installation->pdfs->filter->isPreVisita())
                    @if($docsPreVisita->isNotEmpty())
                        <div class="alert alert-success py-2 mb-2">
                            <i class="fa fa-check-circle mr-1"></i>{{ __('Pré-visita feita em :data.', ['data' => $docsPreVisita->min('created_at')?->format('d/m/Y')]) }}
                        </div>
                    @endif
                    <input type="file" name="pre_visita[]" class="form-control" accept="application/pdf,image/*" multiple>
                    <small class="form-text text-muted">{{ __('Ao anexar o documento da pré-visita, a pré-visita fica fechada.') }}</small>
                </div>

                <input type="hidden" name="page" value="{{ request('page') }}">
                <button type="submit" class="btn btn-primary">{{ __('Atualizar') }}</button>
                <a href="{{ route('backoffice.installations.index', ['page' => request('page')]) }}" class="btn btn-secondary">{{ __('Cancelar') }}</a>

                {!! Form::close() !!}
                {{-- FIM FORM DE EDIÇÃO --}}

                {{-- FICHEIROS ASSOCIADOS --}}
                <div class="form-group mt-4">
                    <label class="mb-2">{{ __('Ficheiros já associados') }}</label>
                    @php($ibnDaLoja = $installation->store?->ibnFiles ?? collect())
                    @if($installation->pdfs->count() || $ibnDaLoja->isNotEmpty())
                        <ul class="list-group">
                            {{-- IBN da loja: abre-se daqui; apaga-se na ficha da loja --}}
                            @foreach($ibnDaLoja as $ibn)
                                <li class="list-group-item d-flex justify-content-between align-items-center" style="background: #f8f9fa; border-radius: 8px; margin-bottom: 6px;">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="fas fa-file-pdf text-danger fa-lg me-2"></i>
                                        <span class="fw-semibold">{{ $ibn->nome }}</span>
                                        <span class="badge badge-danger ml-2" title="{{ __('Este ficheiro está na ficha da loja') }}">{{ __('IBN') }}</span>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <a href="{{ route('backoffice.stores.file', $ibn->id) }}" target="_blank" class="btn btn-sm btn-outline-primary">{{ __('Abrir') }}</a>
                                    </div>
                                </li>
                            @endforeach
                            @foreach($installation->pdfs as $pdf)
                                <li class="list-group-item d-flex justify-content-between align-items-center" style="background: #f8f9fa; border-radius: 8px; margin-bottom: 6px;">
                                    <div class="d-flex align-items-center gap-2">
                                        @if($pdf->isImage())
                                            <img src="{{ asset('storage/' . $pdf->file_path) }}" alt="{{ $pdf->file_name }}" style="width: 42px; height: 42px; object-fit: cover; border-radius: 6px; margin-right: 8px;">
                                        @else
                                            <i class="fas fa-file-pdf text-danger fa-lg me-2"></i>
                                        @endif
                                        <span class="fw-semibold">{{ $pdf->file_name }}</span>
                                        @if($pdf->isPreVisita())<span class="badge badge-success ml-2"><i class="fa fa-clipboard-check mr-1"></i>{{ __('Pré-visita') }}</span>@endif
                                    </div>
                                    <div class="d-flex gap-2">
                                        <a href="{{ asset('storage/' . $pdf->file_path) }}" target="_blank" class="btn btn-sm btn-outline-primary">{{ __('Abrir') }}</a>
                                        <form method="POST" action="{{ route('backoffice.installations.pdfs.delete', $pdf->id) }}" style="display:inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm(@js(__('Tem a certeza que deseja apagar este ficheiro?')))">{{ __('Apagar') }}</button>
                                        </form>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-muted">{{ __('Nenhum ficheiro associado.') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var dateInput = document.querySelector('input[type="date"][name="scheduled_date"]');
        if (dateInput) {
            dateInput.addEventListener('keydown', function (e) {
                e.preventDefault();
            });
        }
    });
</script>
@endsection
