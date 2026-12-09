@extends('layouts.marketer')

@section('title', __('product_requests.panel.create_title'))
@section('page-title', __('product_requests.panel.create_title'))

@section('content')
    @include('shared.product-requests.form', ['panel' => 'marketer'])
@endsection
