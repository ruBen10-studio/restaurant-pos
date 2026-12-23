@extends('layouts.admin')

@section('title', 'Tables & QR Codes — Roast & Bean POS')
@section('page_title', 'Tables and QR Codes')

@section('content')
<div class="card border rounded-4 p-3 mb-4">
    <h2 class="h6 fw-bold mb-3">Create Table / QR Code</h2>
    <form method="POST" action="{{ route('admin.tables.store') }}" class="row g-2 align-items-end">
        @csrf
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Display Name</label>
            <input type="text" name="name" class="form-control form-control-sm" required maxlength="80" placeholder="e.g., Table 7 (Window)">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Table Code</label>
            <input type="text" name="table_number" class="form-control form-control-sm" required maxlength="30" placeholder="e.g., T7">
        </div>
        <div class="col-md-3">
            <div class="form-check mb-1">
                <input class="form-check-input" type="checkbox" name="is_general_shop" value="1" id="genShop">
                <label class="form-check-label small" for="genShop">General Shop / Takeout QR</label>
            </div>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-sm btn-coffee w-100 rounded-pill">Add Table</button>
        </div>
    </form>
</div>

<div class="row g-3">
    @foreach($tables as $table)
        <div class="col-md-6 col-xl-4">
            <div class="card border rounded-4 p-3 h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <div class="fw-bold">{{ $table->name }}</div>
                        <div class="small text-muted">Code: <strong>{{ $table->table_number }}</strong> · {{ $table->orders_count }} orders</div>
                    </div>
                    <span class="badge {{ $table->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                        {{ $table->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>

                <div class="text-center bg-light rounded-3 p-3 mb-2">
                    <img src="{{ $table->qr_svg_uri }}" alt="QR for {{ $table->name }}" style="width:160px;height:160px;">
                    <div class="small text-muted mt-1 text-break" style="font-size:.7rem;">{{ $table->qr_url }}</div>
                </div>

                <form method="POST" action="{{ route('admin.tables.update', $table) }}" class="row g-1 mb-2">
                    @csrf
                    @method('PUT')
                    <div class="col-6">
                        <input type="text" name="name" value="{{ $table->name }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-3">
                        <input type="text" name="table_number" value="{{ $table->table_number }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-3 d-flex align-items-center justify-content-center">
                        <label class="small"><input type="checkbox" name="is_active" value="1" @checked($table->is_active)> On</label>
                    </div>
                    <div class="col-12 mt-1">
                        <button type="submit" class="btn btn-sm btn-outline-primary w-100">Update Table</button>
                    </div>
                </form>

                <div class="d-flex gap-1 mt-auto pt-2 border-top">
                    <a href="{{ route('admin.tables.qr.print', $table) }}" target="_blank" class="btn btn-sm btn-outline-dark flex-fill">
                        <i class="bi bi-printer me-1"></i>Print
                    </a>
                    <a href="{{ route('admin.tables.qr.download', $table) }}" class="btn btn-sm btn-outline-secondary flex-fill">
                        <i class="bi bi-download me-1"></i>SVG
                    </a>
                    <form method="POST" action="{{ route('admin.tables.qr.regenerate', $table) }}" class="flex-fill"
                          onsubmit="return confirm('Regenerating invalidates the previous printed QR code. Continue?');">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-sm btn-outline-warning w-100">Reset QR</button>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
