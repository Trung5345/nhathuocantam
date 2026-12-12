@extends('layout')
@section('title', 'Không có quyền truy cập · An Tâm')
@section('content')
<section class="form-panel">
    <h1>Không có quyền truy cập</h1>
    <p>Tài khoản này không có quyền mở trang hoặc thực hiện thao tác đã chọn.</p>
    <a class="btn btn-shop" href="{{ auth()->check() ? route(auth()->user()->dashboardRoute()) : route('home') }}">Quay về</a>
</section>
@endsection
