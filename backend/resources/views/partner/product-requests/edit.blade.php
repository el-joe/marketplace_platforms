@extends('layouts.partner')

@section('title', __('product_requests.panel.edit_title') . ' · ' . $productRequest->request_number)
@section('page-title', __('product_requests.panel.edit_title'))

@section('content')
    @include('shared.product-requests.form', ['panel' => 'partner'])
@endsection
