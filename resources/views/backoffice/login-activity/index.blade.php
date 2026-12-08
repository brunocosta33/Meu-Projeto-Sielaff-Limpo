@extends('layouts.backoffice_master')

@section('head-meta')
	<title>{{ str_replace('.', ' ', config('app.name')) }} - {{__('Users Activities')}}</title>
@endsection

@section('head-script')
@endsection

@section('content')
	<div class="row">
		@include('flash::message')
	</div>
	<div class="row">
		<div class="col">
			<div class="card">
				<div class="card-body">
					<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
						<h5 class="card-title mb-2">{{__('Users Activities')}} <small class="text-muted">— {{ __('entradas e saídas') }}</small></h5>
						<form method="GET" class="form-inline mb-2">
							<div class="btn-group mr-2" role="group">
								<a href="{{ request()->fullUrlWithQuery(['tipo' => null, 'page' => null]) }}" class="btn btn-sm {{ request('tipo') ? 'btn-outline-secondary' : 'btn-secondary' }}">{{ __('Todos') }}</a>
								<a href="{{ request()->fullUrlWithQuery(['tipo' => 'login', 'page' => null]) }}" class="btn btn-sm {{ request('tipo') === 'login' ? 'btn-success' : 'btn-outline-success' }}"><i class="fa fa-sign-in-alt"></i> {{ __('Entradas') }}</a>
								<a href="{{ request()->fullUrlWithQuery(['tipo' => 'logout', 'page' => null]) }}" class="btn btn-sm {{ request('tipo') === 'logout' ? 'btn-danger' : 'btn-outline-danger' }}"><i class="fa fa-sign-out-alt"></i> {{ __('Saídas') }}</a>
							</div>
							@if(request('tipo'))<input type="hidden" name="tipo" value="{{ request('tipo') }}">@endif
							<select name="user_id" class="form-control form-control-sm" onchange="this.form.submit()">
								<option value="">{{ __('Todos os utilizadores') }}</option>
								@foreach($users as $user)
									<option value="{{ $user->id }}" @selected(request('user_id') == $user->id)>{{ $user->name }}</option>
								@endforeach
							</select>
							<select name="local" class="form-control form-control-sm ml-2" onchange="this.form.submit()" aria-label="{{ __('Local') }}">
								<option value="">{{ __('Todos os locais') }}</option>
								@foreach($ipNomes->pluck('nome')->unique() as $nomeLocal)
									<option value="{{ $nomeLocal }}" @selected(request('local') === $nomeLocal)>{{ $nomeLocal }}</option>
								@endforeach
								<option value="desconhecido" @selected(request('local') === 'desconhecido')>{{ __('IP sem nome') }}</option>
							</select>
						</form>
					</div>
					<div class="table-responsive">
						<table class="table table-striped">
							<thead>
								<tr>
									<th scope="col">{{ __('Tipo') }}</th>
									<th scope="col">{{__('User')}}</th>
									<th scope="col">{{ __('Data e hora') }}</th>
									<th scope="col">IP</th>
								</tr>
							</thead>
							<tbody>
								@forelse($loginActivities as $loginActivity)
									<tr scope="row">
										<td>
											@if($loginActivity->tipo === 'logout')
												<span class="badge badge-danger" style="font-size: .85rem"><i class="fa fa-sign-out-alt"></i> {{ __('Saída') }}</span>
											@else
												<span class="badge badge-success" style="font-size: .85rem"><i class="fa fa-sign-in-alt"></i> {{ __('Entrada') }}</span>
											@endif
										</td>
										<td>{{ $loginActivity->name }}</td>
										<td class="text-nowrap">{{ $loginActivity->created_at ? \Carbon\Carbon::parse($loginActivity->created_at)->format('d/m/Y H:i:s') : '—' }}</td>
										<td class="text-nowrap">
											@if($loginActivity->ip_nome)
												<span class="badge badge-info ip-nome">{{ $loginActivity->ip_nome }}</span>
												<span class="small text-muted">{{ $loginActivity->ip_address }}</span>
											@else
												{{ $loginActivity->ip_address }}
											@endif
											@if($loginActivity->ip_address)
												<button type="button" class="btn btn-link btn-sm p-0 ml-1 ip-editar" data-ip="{{ $loginActivity->ip_address }}" data-nome="{{ $loginActivity->ip_nome }}"
														title="{{ $loginActivity->ip_nome ? __('Mudar o nome deste IP') : __('Dar um nome a este IP') }}"><i class="fas fa-pen"></i></button>
											@endif
										</td>
									</tr>
								@empty
									<tr><td colspan="4" class="text-muted">{{ __('Sem registos.') }}</td></tr>
								@endforelse
							</tbody>
						</table>
						{!! $loginActivities->render() !!}
					</div>
					@if($ipNomes->isNotEmpty())
						<details class="mb-3">
							<summary>{{ __('IPs com nome') }} ({{ $ipNomes->count() }})</summary>
							<table class="table table-sm w-auto mt-2 mb-0">
								@foreach($ipNomes as $ipNome)
									<tr>
										<td><span class="badge badge-info ip-nome">{{ $ipNome->nome }}</span></td>
										<td class="text-muted">{{ $ipNome->ip_address }}</td>
										<td class="small text-muted">{{ __('desde :data', ['data' => $ipNome->created_at?->format('d/m/Y')]) }}</td>
										<td><button type="button" class="btn btn-link btn-sm p-0 ip-editar" data-ip="{{ $ipNome->ip_address }}" data-nome="{{ $ipNome->nome }}" title="{{ __('Mudar o nome deste IP') }}"><i class="fas fa-pen"></i></button></td>
									</tr>
								@endforeach
							</table>
						</details>
					@endif
					<small class="text-muted">
						<i class="fa fa-info-circle"></i> {{ __('A saída só fica registada quando a pessoa carrega em "Logout". Se fechar o browser ou a sessão expirar, não há registo de saída.') }}
					</small>
				</div>
			</div>
		</div>
	</div>
@endsection

@section('foot-scripts')
{{-- Dar um nome a um IP ("Escritório", "Casa do Bruno"...) --}}
<div class="modal fade" id="ip-modal" tabindex="-1" role="dialog">
	<div class="modal-dialog" role="document">
		<form class="modal-content" method="POST" action="{{ route('backoffice.loginactivity.ip_nome') }}">
			@csrf
			<input type="hidden" name="ip" id="ip-modal-ip">
			<div class="modal-header">
				<h5 class="modal-title">{{ __('Nome do IP') }} <span class="text-muted" id="ip-modal-mostra"></span></h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Fechar') }}">&times;</button>
			</div>
			<div class="modal-body">
				<label for="ip-modal-nome">{{ __('Nome') }}</label>
				<input type="text" name="nome" id="ip-modal-nome" class="form-control" maxlength="60" list="ip-nomes-lista" autocomplete="off"
					   placeholder="{{ __('Ex.: Escritório, Casa do Bruno') }}">
				<datalist id="ip-nomes-lista">
					@foreach($ipNomes->pluck('nome')->unique() as $nomeLocal)<option value="{{ $nomeLocal }}">@endforeach
				</datalist>
				<small class="form-text text-muted">
					{{ __('Deixe vazio para tirar o nome. Em casa o IP pode mudar de vez em quando: quando aparecer um IP novo, basta dar-lhe o mesmo nome.') }}
				</small>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-outline-secondary" data-dismiss="modal">{{ __('Cancelar') }}</button>
				<button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ __('Gravar') }}</button>
			</div>
		</form>
	</div>
</div>
<style>.ip-nome { font-size: .85rem; }</style>
<script>
$(function () {
	$(document).on('click', '.ip-editar', function () {
		$('#ip-modal-ip').val($(this).data('ip'));
		$('#ip-modal-mostra').text('— ' + $(this).data('ip'));
		$('#ip-modal-nome').val($(this).data('nome') || '');
		$('#ip-modal').modal('show');
	});
	$('#ip-modal').on('shown.bs.modal', function () { $('#ip-modal-nome').trigger('focus').trigger('select'); });
});
</script>
@endsection