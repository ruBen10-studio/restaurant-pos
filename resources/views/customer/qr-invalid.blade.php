@extends('layouts.customer')

@section('title', 'QR Code Unavailable')

@section('content')
<div class="bg-white rounded-4 border p-5 text-center my-4">
    <i class="bi bi-qr-code-scan fs-1 text-muted"></i>
    <h1 class="h4 fw-bold mt-3">This QR code is inactive or invalid</h1>
    <p class="text-muted">Please scan a valid table QR code or browse our counter menu directly.</p>
    <a href="{{ route('customer.menu') }}" class="btn btn-coffee rounded-pill px-4">Open Menu</a>
</div>
@endsection
