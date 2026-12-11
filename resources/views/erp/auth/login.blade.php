<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="referrer" content="no-referrer">
    <title>Operations Portal | GOPC</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body style="display: flex; align-items: center; justify-content: center; min-height: 100vh; background: var(--bg-deep); padding: 24px;">
    <main class="card" style="width: 100%; max-width: 420px; padding: 32px;">
        <div style="text-align: center; margin-bottom: 24px;">
            <div class="erp-brand" style="justify-content: center; margin-bottom: 16px;">
                <span class="gopc-dot"></span>
                <h2>GOPC <span class="badge-tag">CONSOLE</span></h2>
            </div>
            <h1 style="font-size: 1.375rem; font-weight: 600; color: var(--text-primary);">Operations Portal</h1>
            <p style="margin-top: 4px; font-size: 0.875rem; color: var(--text-secondary);">Authorized staff authentication required.</p>
        </div>

        @if($errors->any())
            <div class="alert alert-danger" style="margin-bottom: 16px;">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('erp.login.post', ['accessKey' => request()->route('accessKey')]) }}" method="POST" autocomplete="off">
            @csrf
            <div class="form-group">
                <label for="login" class="form-label">Username or email</label>
                <input type="text" id="login" name="login" class="form-input" value="{{ old('login') }}" required autofocus>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <input type="password" id="password" name="password" class="form-input" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 11px; margin-top: 8px;">
                Sign in to Console
            </button>
        </form>
    </main>
</body>
</html>
