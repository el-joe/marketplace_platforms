@extends('layouts.partner')

@section('title', __('product_requests.panel.create_title'))
@section('page-title', __('product_requests.panel.create_title'))

@section('content')
    @include('shared.product-requests.form', ['panel' => 'partner'])
@endsection
