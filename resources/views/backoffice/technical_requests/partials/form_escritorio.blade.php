{{-- O pedido de assistência para o escritório (novo e editar): uma coluna, pela ordem da chamada —
     ① loja e máquina, ② quem pediu, ③ o problema, ④ técnico e agenda — e as notas e anexos no fim.
     As escolhas curtas são botões. Mantém os mesmos campos e ids do formulário antigo (ver form_scripts). --}}
@php
    $isEdit = isset($technicalRequest);
    $canManageAll = true;
    $backRoute = request('return_url') ?: route('backoffice.technical_requests.index', request()->only(['page', 'q', 'codigo_loja', 'serial_number', 'estado', 'prioridade', 'assigned_technician_id']));
    $selectedStatus = old('estado', $technicalRequest->estado ?? 'pendente');
    $selectedStore = old('store_id', $technicalRequest->store_id ?? request('store_id'));
    $selectedMachine = old('machine_id', $technicalRequest->machine_id ?? null);
    $selectedTechnician = old('assigned_technician_id', $technicalRequest->assigned_technician_id ?? null);
    $selectedStoreModel = $stores->firstWhere('id', $selectedStore);
    $selectedMachineModel = $selectedStoreModel?->machines->firstWhere('id', $selectedMachine) ?? ($technicalRequest->machine ?? null);
    $origem = old('origem', $technicalRequest->origem ?? 'Hotline');
    $origens = \App\Models\TechnicalRequest::ORIGENS;
    $origemAntiga = $origem && !array_key_exists($origem, $origens) ? $origem : null;
    $tipoServico = old('tipo_servico', $technicalRequest->tipo_servico ?? request('tipo_servico', ''));
    $prioridade = old('prioridade', $technicalRequest->prioridade ?? 'media');
    $categoria = old('tipo_avaria', $technicalRequest->tipo_avaria ?? null);
    $dataPedido = old('data_pedido', $isEdit && $technicalRequest->data_pedido ? \Carbon\Carbon::parse($technicalRequest->data_pedido)->format('Y-m-d') : now()->format('Y-m-d'));
    $comNotas = $isEdit && ($technicalRequest->observacoes || $technicalRequest->files->count() || $technicalRequest->consumos()->exists());
    $coresPrioridade = ['baixa' => '#0ea5e9', 'media' => '#d97706', 'alta' => '#dc2626'];
    $coresEstado = ['pendente' => '#d97706', 'agendado' => '#2563eb', 'aguarda_peca' => '#dc2626', 'concluido' => '#16a34a', 'cancelado' => '#64748b'];
@endphp

<style>
    .np { max-width: 920px; }
    .np-topo { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .6rem; margin-bottom: 1rem; }
    .np-topo h4 { font-weight: 800; color: #0f172a; margin: 0; }
    .np-topo p { color: #64748b; margin: .15rem 0 0; font-size: .9rem; }
    .np-cartao { background: #fff; border-radius: 16px; box-shadow: 0 4px 16px rgba(15, 23, 42, .06); border: 1px solid #e8edf3; padding: 1.1rem 1.25rem; margin-bottom: 1rem; }
    .np-cartao > h5 { display: flex; align-items: center; gap: .6rem; font-size: 1.02rem; font-weight: 800; color: #0f172a; margin: 0 0 .9rem; }
    .np-num { width: 30px; height: 30px; border-radius: 50%; display: grid; place-items: center; background: #1f6fd1; color: #fff; font-size: .9rem; font-weight: 800; flex: 0 0 30px; }
    .np-cartao label.np-rot, .np .np-rot { display: block; font-size: .8rem; font-weight: 700; color: #475569; margin-bottom: .35rem; }
    .np-rot small { font-weight: 500; color: #94a3b8; }
    .np-campo { margin-bottom: .9rem; }
    .np-campo:last-child { margin-bottom: 0; }
    .np-ajuda { font-size: .76rem; color: #94a3b8; margin-top: .25rem; }
    /* Botões de escolha (rádio escondido + etiqueta) */
    .np-botoes { display: flex; flex-wrap: wrap; gap: .4rem; }
    .np-botao { position: relative; margin: 0; cursor: pointer; }
    .np-botao input { position: absolute; opacity: 0; width: 1px; height: 1px; }
    .np-botao span, button.np-botao { display: inline-flex; align-items: center; gap: .35rem; padding: .45rem .85rem; border-radius: 999px; font-weight: 700;
                                     font-size: .86rem; border: 2px solid var(--c, #cbd5e1); color: var(--c, #475569); background: #fff; line-height: 1.2; }
    .np-botao input:checked + span, button.np-botao.ativo { background: var(--c, #1f6fd1); border-color: var(--c, #1f6fd1); color: #fff; }
    .np-botao input:focus-visible + span, button.np-botao:focus-visible { box-shadow: 0 0 0 3px rgba(31, 111, 209, .3); outline: 0; }
    button.np-botao { cursor: pointer; }
    /* A loja escolhida e as máquinas */
    .np-loja { border-radius: 12px; background: #f8fafc; border: 1px solid #e2e8f0; padding: .65rem .85rem; margin-top: .6rem; font-size: .86rem; color: #334155; }
    .np-loja .np-loja-linha { display: flex; flex-wrap: wrap; gap: .2rem .8rem; }
    .np-loja .np-loja-linha + .np-loja-linha { margin-top: .2rem; color: #64748b; font-size: .8rem; }
    .np-maquinas { display: flex; flex-wrap: wrap; gap: .4rem; }
    .np-maquina { display: inline-flex; flex-direction: column; align-items: flex-start; padding: .45rem .75rem; border-radius: 12px; border: 2px solid #cbd5e1;
                  background: #fff; cursor: pointer; text-align: left; line-height: 1.2; }
    .np-maquina b { font-size: .88rem; color: #0f172a; }
    .np-maquina small { color: #64748b; font-size: .74rem; }
    .np-maquina.ativo { border-color: #1f6fd1; background: #eef4ff; }
    .np-maquina.ativo b { color: #1f6fd1; }
    .np-vazio { color: #94a3b8; font-size: .85rem; padding: .3rem 0; }
    /* Notas e anexos, que abrem e fecham */
    .np-mais > summary { list-style: none; cursor: pointer; display: flex; align-items: center; gap: .6rem; font-weight: 800; color: #0f172a; font-size: 1.02rem; }
    .np-mais > summary::-webkit-details-marker { display: none; }
    .np-mais > summary .np-seta { transition: transform .15s; color: #94a3b8; }
    .np-mais[open] > summary .np-seta { transform: rotate(90deg); }
    .np-mais[open] > summary { margin-bottom: .9rem; }
    /* Os botões de gravar ficam sempre à vista no fundo */
    .np-gravar { position: sticky; bottom: 0; z-index: 5; display: flex; justify-content: flex-end; gap: .5rem; padding: .75rem 1rem;
                 background: rgba(255, 255, 255, .96); border-top: 1px solid #e2e8f0; border-radius: 14px 14px 0 0; box-shadow: 0 -6px 18px rgba(15, 23, 42, .06); }
    .np-gravar .btn { border-radius: 10px; font-weight: 700; }
    @media (max-width: 575.98px) {
        .np-cartao { padding: .95rem .9rem; }
        .np-gravar { margin: 0 -15px; border-radius: 0; }
        .np-gravar .btn { flex: 1; }
    }
</style>

<div class="np">
    <div class="np-topo">
        <div>
            <h4><i class="fas fa-headset text-primary"></i> {{ $isEdit ? __('Atualizar pedido de assistência') : __('Novo pedido de assistência') }}</h4>
            <p>{{ __('Preencha pela ordem da chamada. Só a loja, a origem, o tipo de serviço e a prioridade são obrigatórios.') }}</p>
        </div>
        <a href="{{ $backRoute }}" class="btn btn-outline-secondary"><i class="fa fa-arrow-left mr-1"></i> {{ __('Voltar à lista') }}</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>{{ __('Existem campos por corrigir.') }}</strong>
            <ul class="mb-0 mt-2 pl-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @if($isEdit && ($technicalRequest->estado ?? null) === 'concluido')
        <div class="alert alert-warning border"><strong>{{ __('Este pedido está concluído.') }}</strong> {{ __('Altere apenas para corrigir dados do pedido.') }}</div>
    @endif

    {{-- ① Loja e máquina --}}
    <div class="np-cartao">
        <h5><span class="np-num">1</span> {{ __('Loja e máquina') }}</h5>
        <div class="np-campo">
            <label class="np-rot" for="store_id">{{ __('Loja') }}</label>
            <select name="store_id" id="store_id" class="form-control selectpicker @error('store_id') is-invalid @enderror" data-live-search="true" title="{{ __('Procurar a loja: código, nome ou insígnia') }}" required>
                @foreach($stores as $store)
                    <option value="{{ $store->id }}"
                            data-insignia="{{ ucfirst($store->insignia ?? '-') }}" data-regiao="{{ $store->regiao ?? '-' }}" data-cidade="{{ $store->cidade ?? '-' }}"
                            data-morada="{{ $store->morada ?? '-' }}" data-contacto="{{ $store->contacto_loja ?? '-' }}" data-telefone="{{ $store->telefone ?? '-' }}"
                            data-email="{{ $store->email ?? '-' }}"
                            {{ (string) $selectedStore === (string) $store->id ? 'selected' : '' }}>
                        {{ $store->codigo_loja }} - {{ $store->nome_loja }} {{ $store->insignia ? '(' . ucfirst($store->insignia) . ')' : '' }}{{ $store->trashed() ? ' — ' . __('Loja apagada') : '' }}
                    </option>
                @endforeach
            </select>
            <small id="open_requests_warning" class="text-danger font-weight-bold d-block mt-1" style="display: none;">
                <i class="fas fa-exclamation-triangle"></i> {{ __('Já existe um pedido aberto para esta loja.') }}
            </small>
            <div id="store_summary" class="np-loja" style="display: none;">
                <div class="np-loja-linha">
                    <span id="store_summary_insignia" class="badge badge-secondary"></span>
                    <span data-np-se-vazio><i class="fas fa-map-marker-alt text-muted"></i> <span id="store_summary_morada">—</span></span>
                    <span data-np-se-vazio><span id="store_summary_cidade">—</span></span>
                    <span data-np-se-vazio>{{ __('Região') }} <span id="store_summary_regiao">—</span></span>
                </div>
                <div class="np-loja-linha">
                    <span data-np-se-vazio><i class="fas fa-user"></i> <span id="store_summary_contacto">—</span></span>
                    <span data-np-se-vazio><i class="fas fa-phone-alt"></i> <span id="store_summary_telefone">—</span></span>
                    <span data-np-se-vazio><i class="fas fa-envelope"></i> <span id="store_summary_email">—</span></span>
                </div>
            </div>
        </div>
        <div class="np-campo">
            <span class="np-rot">{{ __('Máquina') }} <small>({{ __('toque na máquina da avaria') }})</small></span>
            {{-- A lista verdadeira (o form_scripts enche-a com as máquinas da loja); os botões mostram-na --}}
            <select name="machine_id" id="machine_id" class="d-none" data-selected-machine="{{ $selectedMachine }}">
                <option value="">{{ __('-- Sem máquina associada --') }}</option>
                @if($selectedStoreModel)
                    @foreach($selectedStoreModel->machines as $machine)
                        <option value="{{ $machine->id }}" {{ (string) $selectedMachine === (string) $machine->id ? 'selected' : '' }}>{{ $machine->serial_number }}{{ $machine->descricao ? ' - ' . $machine->descricao : '' }}</option>
                    @endforeach
                @endif
                @if($selectedMachineModel && !($selectedStoreModel && $selectedStoreModel->machines->contains('id', $selectedMachineModel->id)))
                    <option value="{{ $selectedMachineModel->id }}" selected>{{ $selectedMachineModel->serial_number }}{{ $selectedMachineModel->descricao ? ' - ' . $selectedMachineModel->descricao : '' }}</option>
                @endif
            </select>
            <div class="np-maquinas" id="np-maquinas"></div>
        </div>
    </div>

    {{-- ② Quem pediu --}}
    <div class="np-cartao">
        <h5><span class="np-num">2</span> {{ __('Quem pediu') }}</h5>
        <div class="np-campo">
            <span class="np-rot">{{ __('Origem') }} <small>({{ __('por onde chegou o pedido') }})</small></span>
            <div class="np-botoes">
                @foreach($origens as $valor => $rotulo)
                    <label class="np-botao" style="--c: #1f6fd1">
                        <input type="radio" name="origem" value="{{ $valor }}" required @checked($origem === $valor)><span>{{ __($rotulo) }}</span>
                    </label>
                @endforeach
                @if($origemAntiga)
                    <label class="np-botao" style="--c: #64748b" title="{{ __('O que estava escrito neste pedido') }}">
                        <input type="radio" name="origem" value="{{ $origemAntiga }}" checked><span>{{ $origemAntiga }}</span>
                    </label>
                @endif
            </div>
        </div>
        <div class="np-campo">
            <label class="np-rot" for="os_cliente">{{ __('Nº da OS do cliente') }} <small>({{ __('opcional') }})</small></label>
            <input type="text" name="os_cliente" id="os_cliente" maxlength="60" value="{{ old('os_cliente', $technicalRequest->os_cliente ?? '') }}"
                   class="form-control @error('os_cliente') is-invalid @enderror" placeholder="{{ __('Ex.: nº da ordem de serviço da Lidl ou da Sonae') }}">
        </div>
        <div class="np-campo">
            <span class="np-rot">{{ __('Contacto na loja') }} <small>({{ __('opcional') }})</small></span>
            <div class="form-row">
                <div class="col-sm-7 mb-2 mb-sm-0">
                    <input type="text" name="contacto_nome" maxlength="100" value="{{ old('contacto_nome', $technicalRequest->contacto_nome ?? '') }}"
                           class="form-control @error('contacto_nome') is-invalid @enderror" placeholder="{{ __('Nome da pessoa') }}" aria-label="{{ __('Nome da pessoa') }}">
                </div>
                <div class="col-sm-5">
                    <input type="tel" name="contacto_telefone" maxlength="40" value="{{ old('contacto_telefone', $technicalRequest->contacto_telefone ?? '') }}"
                           class="form-control @error('contacto_telefone') is-invalid @enderror" placeholder="{{ __('Telefone') }}" aria-label="{{ __('Telefone') }}">
                </div>
            </div>
        </div>
    </div>

    {{-- ③ O problema --}}
    <div class="np-cartao">
        <h5><span class="np-num">3</span> {{ __('O problema') }}</h5>
        <div class="np-campo">
            <span class="np-rot">{{ __('Tipo de Serviço') }}</span>
            <div class="np-botoes">
                @foreach($serviceTypes as $valor => $rotulo)
                    <label class="np-botao" style="--c: #7c3aed">
                        <input type="radio" name="tipo_servico" value="{{ $valor }}" required @checked($tipoServico === $valor)><span>{{ __($rotulo) }}</span>
                    </label>
                @endforeach
            </div>
        </div>
        <div class="np-campo">
            <label class="np-rot" for="tipo_avaria">{{ __('Categoria do problema') }} <small>({{ __('opcional') }})</small></label>
            <select name="tipo_avaria" id="tipo_avaria" class="form-control @error('tipo_avaria') is-invalid @enderror">
                <option value="">—</option>
                @foreach(\App\Models\TechnicalRequest::TIPOS_AVARIA as $valor => $rotulo)
                    <option value="{{ $valor }}" @selected($categoria === $valor)>{{ __($rotulo) }}</option>
                @endforeach
            </select>
        </div>
        <div class="np-campo">
            <label class="np-rot" for="descricao_problema">{{ __('Descrição do Problema') }}</label>
            <textarea name="descricao_problema" id="descricao_problema" rows="3" class="form-control @error('descricao_problema') is-invalid @enderror"
                      placeholder="{{ __('Explique o problema de forma curta e objetiva.') }}">{{ old('descricao_problema', $technicalRequest->descricao_problema ?? '') }}</textarea>
        </div>
        <div class="np-campo">
            <span class="np-rot">{{ __('Prioridade') }}</span>
            <div class="np-botoes">
                @foreach($priorities as $valor => $rotulo)
                    <label class="np-botao" style="--c: {{ $coresPrioridade[$valor] ?? '#475569' }}">
                        <input type="radio" name="prioridade" value="{{ $valor }}" required @checked($prioridade === $valor)><span>{{ __($rotulo) }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ④ Técnico e agenda --}}
    <div class="np-cartao">
        <h5><span class="np-num">4</span> {{ __('Técnico e agenda') }}</h5>
        <div class="form-row">
            <div class="col-md-7 np-campo">
                <label class="np-rot" for="assigned_technician_id">{{ __('Técnico') }} <small>({{ __('pode ficar por atribuir') }})</small></label>
                <select name="assigned_technician_id" id="assigned_technician_id" class="form-control selectpicker @error('assigned_technician_id') is-invalid @enderror" data-live-search="true" title="{{ __('Por atribuir') }}">
                    <option value="">{{ __('-- Por atribuir --') }}</option>
                    @foreach($technicians as $technician)
                        <option value="{{ $technician->id }}" {{ (string) $selectedTechnician === (string) $technician->id ? 'selected' : '' }}>{{ $technician->name ?: $technician->email }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5 np-campo">
                <label class="np-rot" for="data_pedido">{{ __('Data do Pedido') }}</label>
                <input type="date" name="data_pedido" id="data_pedido" value="{{ $dataPedido }}" class="form-control @error('data_pedido') is-invalid @enderror" required>
            </div>
        </div>
        <div class="np-campo">
            <span class="np-rot">{{ __('Estado') }}</span>
            {{-- A lista verdadeira fica escondida (o form_scripts usa-a para mostrar as datas certas); os botões escolhem --}}
            <select name="estado" id="estado" class="d-none">
                @foreach($statuses as $valor => $rotulo)
                    <option value="{{ $valor }}" {{ $selectedStatus === $valor ? 'selected' : '' }}>{{ __($rotulo) }}</option>
                @endforeach
            </select>
            <div class="np-botoes" id="np-estados">
                @foreach($statuses as $valor => $rotulo)
                    <button type="button" class="np-botao {{ $selectedStatus === $valor ? 'ativo' : '' }}" data-estado="{{ $valor }}" style="--c: {{ $coresEstado[$valor] ?? '#475569' }}">{{ __($rotulo) }}</button>
                @endforeach
            </div>
        </div>
        <div class="np-campo" id="data_agendamento_group">
            <label class="np-rot" for="data_agendamento">{{ __('Dia e hora da visita') }}</label>
            <input type="datetime-local" name="data_agendamento" id="data_agendamento" value="{{ old('data_agendamento', $isEdit && $technicalRequest->data_agendamento ? \Carbon\Carbon::parse($technicalRequest->data_agendamento)->format('Y-m-d\TH:i') : '') }}" class="form-control @error('data_agendamento') is-invalid @enderror" style="max-width: 18rem">
        </div>
        <div class="np-campo" id="data_resolucao_group">
            <label class="np-rot" for="data_resolucao">{{ __('Data da Resolução') }}</label>
            <input type="datetime-local" name="data_resolucao" id="data_resolucao" min="{{ $dataPedido }}T00:00" data-min-date="{{ $dataPedido }}"
                   value="{{ old('data_resolucao', $isEdit && $technicalRequest->data_resolucao ? \Carbon\Carbon::parse($technicalRequest->data_resolucao)->format('Y-m-d\TH:i') : '') }}"
                   class="form-control @error('data_resolucao') is-invalid @enderror" style="max-width: 18rem">
            <div class="np-ajuda">{{ __('Preencha quando o pedido estiver concluído, com data e hora.') }}</div>
        </div>
        @include('backoffice.technical_requests.partials.fecho_campos')
        @if($isEdit && !in_array($technicalRequest->estado, \App\Models\TechnicalRequest::ESTADOS_FECHADOS, true))
            <div class="np-campo mt-3">
                <button type="button" class="btn btn-outline-warning" data-toggle="modal" data-target="#visita-modal">
                    <i class="fas fa-redo"></i> {{ __('Estive lá, falta voltar') }}
                </button>
            </div>
        @endif
    </div>

    {{-- Notas, peças e anexos (fechado num pedido novo) --}}
    <details class="np-cartao np-mais" @if($comNotas) open @endif>
        <summary><i class="fas fa-chevron-right np-seta"></i> {{ $isEdit ? __('Observações internas, peças e anexos') : __('Observações internas e anexos') }}</summary>
        <div class="np-campo">
            <label class="np-rot" for="observacoes">{{ __('Observações internas') }}</label>
            <textarea name="observacoes" id="observacoes" rows="3" class="form-control @error('observacoes') is-invalid @enderror"
                      placeholder="{{ __('Informação adicional, peças em falta, contacto efetuado, etc.') }}">{{ old('observacoes', $technicalRequest->observacoes ?? '') }}</textarea>
        </div>
        @if($isEdit)
            <div class="np-campo">
                @include('backoffice.technical_requests.partials.pecas', ['pedido' => $technicalRequest, 'podeGerir' => true, 'comTitulo' => true])
            </div>
        @endif
        <div class="np-campo">
            <label class="np-rot" for="files">{{ __('Anexos') }}</label>
            <input type="file" name="files[]" id="files" class="form-control @error('files.*') is-invalid @enderror" accept="application/pdf,image/*" multiple>
            <div class="np-ajuda">{{ __('Pode anexar PDFs ou imagens ao serviço.') }}</div>
            <small id="files_upload_status" class="text-muted d-block mt-1"></small>
            @if($isEdit && $technicalRequest->files->count())
                <div class="technical-request-files-list mt-2">
                    @foreach($technicalRequest->files as $file)
                        <div class="technical-request-file-item">
                            <div class="technical-request-file-info">
                                @if($file->isImage())
                                    <img src="{{ asset('storage/' . $file->file_path) }}" alt="{{ $file->file_name }}" class="technical-request-file-thumb">
                                @else
                                    <span class="technical-request-file-icon"><i class="fas fa-file-pdf"></i></span>
                                @endif
                                <span class="technical-request-file-name">{{ $file->file_name }}</span>
                            </div>
                            <div class="technical-request-file-actions">
                                <a href="{{ asset('storage/' . $file->file_path) }}" target="_blank" class="btn btn-sm btn-outline-primary">{{ __('Abrir') }}</a>
                                <button type="submit" form="technical-request-file-delete-{{ $file->id }}" class="btn btn-sm btn-outline-danger" onclick="return confirm('{{ __('Tem a certeza que deseja apagar este ficheiro?') }}')">{{ __('Apagar') }}</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </details>

    @if($isEdit)
        <input type="hidden" name="page" value="{{ request('page') }}">
    @endif

    <div class="np-gravar">
        <a href="{{ $backRoute }}" class="btn btn-outline-secondary">{{ __('Cancelar') }}</a>
        <button type="submit" class="btn btn-success"><i class="fa fa-save mr-1"></i> {{ $isEdit ? __('Atualizar pedido') : __('Gravar pedido') }}</button>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var estado = document.getElementById('estado');
        var maquina = document.getElementById('machine_id');
        var loja = document.getElementById('store_id');
        var caixaMaquinas = document.getElementById('np-maquinas');
        var semLoja = @json(__('Escolha primeiro a loja.'));
        var semMaquinas = @json(__('Esta loja não tem máquinas registadas.'));
        var nenhuma = @json(__('Nenhuma'));
        var novo = @json(!$isEdit);

        // Estado: os botões escolhem na lista escondida, e o form_scripts mostra as datas certas.
        // A data da resolução só aparece com "Concluído".
        var resolucao = document.getElementById('data_resolucao_group');
        var mostrarResolucao = function () { resolucao.style.display = estado.value === 'concluido' ? '' : 'none'; };
        document.querySelectorAll('#np-estados [data-estado]').forEach(function (botao) {
            botao.addEventListener('click', function () {
                estado.value = botao.dataset.estado;
                document.querySelectorAll('#np-estados [data-estado]').forEach(function (b) { b.classList.toggle('ativo', b === botao); });
                estado.dispatchEvent(new Event('change'));
                mostrarResolucao();
            });
        });
        mostrarResolucao();

        // Máquinas: um botão por máquina da loja (a lista verdadeira fica escondida)
        var desenharMaquinas = function (escolherSeUnica) {
            caixaMaquinas.innerHTML = '';
            var opcoes = Array.prototype.filter.call(maquina.options, function (o) { return o.value; });
            if (!loja.value) { caixaMaquinas.innerHTML = '<span class="np-vazio"></span>'; caixaMaquinas.firstChild.textContent = semLoja; return; }
            if (!opcoes.length) { caixaMaquinas.innerHTML = '<span class="np-vazio"></span>'; caixaMaquinas.firstChild.textContent = semMaquinas; return; }
            if (escolherSeUnica && opcoes.length === 1 && !maquina.value) { maquina.value = opcoes[0].value; maquina.dispatchEvent(new Event('change')); }
            var juntar = function (valor, titulo, sub) {
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'np-maquina' + (String(maquina.value) === String(valor) ? ' ativo' : '');
                b.innerHTML = '<b></b><small></small>';
                b.querySelector('b').textContent = titulo;
                b.querySelector('small').textContent = sub;
                b.addEventListener('click', function () {
                    maquina.value = valor;
                    maquina.dispatchEvent(new Event('change'));
                    desenharMaquinas(false);
                });
                caixaMaquinas.appendChild(b);
            };
            opcoes.forEach(function (o) {
                var partes = o.textContent.split(' - ');
                juntar(o.value, partes.shift().trim(), partes.join(' - ').trim());
            });
            juntar('', nenhuma, '');
        };

        // A loja: depois de o form_scripts encher as máquinas, desenha os botões e esconde o que vem vazio
        var aoMudarLoja = function () {
            setTimeout(function () {
                desenharMaquinas(novo);
                document.querySelectorAll('[data-np-se-vazio]').forEach(function (el) {
                    var t = el.textContent.replace(/\s+/g, ' ').trim();
                    el.style.display = (t === '' || t === '-' || /\s-$/.test(t) || t === '—') ? 'none' : '';
                });
            }, 0);
        };
        if (window.jQuery) { $(loja).on('changed.bs.select', aoMudarLoja); }
        loja.addEventListener('change', aoMudarLoja);
        aoMudarLoja();
    });
</script>
