<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Staff Login — Roast &amp; Bean POS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
<div class="card border shadow-sm rounded-4 p-4" style="max-width: 400px; width: 100%;">
    <div class="text-center mb-4">
        <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-2"
             style="width:48px;height:48px;background:var(--coffee-surface-muted);color:var(--coffee-accent);">
            <i class="bi bi-cup-hot-fill fs-4"></i>
        </div>
        <h1 class="h4 fw-bold mb-1">Staff Portal</h1>
        <p class="text-muted small mb-0">Sign in to manage orders, kitchen, and inventory</p>
    </div>

    @if($errors->any())
        <div class="alert alert-danger small py-2">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('admin.login.submit') }}">
        @csrf
        <div class="mb-3">
            <label for="email" class="form-label small fw-semibold">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus>
        </div>
        <div class="mb-3">
            <label for="password" class="form-label small fw-semibold">Password</label>
            <input id="password" type="password" name="password" class="form-control" required>
        </div>
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="remember" id="remember">
            <label class="form-check-label small" for="remember">Keep me signed in</label>
        </div>
        <button type="submit" class="btn btn-coffee w-100 rounded-pill py-2 fw-semibold">Sign In</button>
    </form>
</div>
</body>
</html>
