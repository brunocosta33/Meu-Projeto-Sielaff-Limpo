@extends('layouts.backoffice_master')

@section('head-meta')
<title>{{ config('app.name') }} - {{ __('Editar Peça') }}</title>
@endsection

@section('content')
<div class="row">@include('flash::message')</div>

<div class="row">
    <div class="col-xl-8">
        <form method="POST" action="{{ route('backoffice.stock.items.update', $item) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @if($voltar ?? null)<input type="hidden" name="voltar" value="{{ $voltar }}">@endif
            @include('backoffice.stock.items.partials.form', ['isEdit' => true])
        </form>
    </div>
</div>
@endsection
