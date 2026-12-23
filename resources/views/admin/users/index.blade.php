@extends('layouts.admin')

@section('title', 'User Management — Roast & Bean POS')
@section('page_title', 'User Management')

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card border rounded-4 p-3">
            <h2 class="h6 fw-bold mb-3">Create Staff Account</h2>
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Full Name</label>
                    <input type="text" name="name" class="form-control form-control-sm" required maxlength="100">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" class="form-control form-control-sm" required maxlength="150">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Role</label>
                    <select name="role_id" class="form-select form-select-sm" required>
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}">{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Password (min 8 chars, letters + numbers)</label>
                    <input type="password" name="password" class="form-control form-control-sm" required minlength="8">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Confirm Password</label>
                    <input type="password" name="password_confirmation" class="form-control form-control-sm" required minlength="8">
                </div>
                <button type="submit" class="btn btn-coffee btn-sm w-100 rounded-pill">Create Staff User</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border rounded-4 p-3">
            <h2 class="h6 fw-bold mb-3">Staff Accounts ({{ $users->count() }})</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th class="text-center">Active</th>
                            <th class="text-end">Save</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $staff)
                            <tr>
                                <td class="fw-semibold">{{ $staff->name }}</td>
                                <td class="small text-muted">{{ $staff->email }}</td>
                                <td>
                                    <form id="usr-{{ $staff->id }}" method="POST" action="{{ route('admin.users.update', $staff) }}">
                                        @csrf
                                        @method('PUT')
                                    </form>
                                    <select form="usr-{{ $staff->id }}" name="role_id" class="form-select form-select-sm">
                                        @foreach($roles as $role)
                                            <option value="{{ $role->id }}" @selected($staff->role_id === $role->id)>{{ $role->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="text-center">
                                    <input form="usr-{{ $staff->id }}" class="form-check-input" type="checkbox" name="is_active" value="1" @checked($staff->is_active)>
                                </td>
                                <td class="text-end">
                                    <button form="usr-{{ $staff->id }}" type="submit" class="btn btn-sm btn-coffee">Update</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
