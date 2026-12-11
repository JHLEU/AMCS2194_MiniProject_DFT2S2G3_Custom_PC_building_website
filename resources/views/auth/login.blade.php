@extends('layouts.app')

@section('title', 'Sign In — GOPC')

@section('content')
<div class="storefront-auth">
    <div class="card storefront-auth-card">
        <div style="text-align: center; margin-bottom: 24px;">
            <h1 class="storefront-title">
                Sign in
            </h1>
            <p class="section-subcopy" style="margin: 4px auto 0; font-size: 0.875rem;">
                Sign in to manage your shopping cart, builds, and order tracking
            </p>
        </div>

        @if(session('auth_prompt'))
            <div class="alert alert-info" style="margin-bottom: 16px;">
                {{ session('auth_prompt') }}
                <div style="margin-top: 8px;">
                    <a href="{{ route('register') }}" style="color: var(--primary); font-weight: 600; text-decoration: underline;">Create a new account &rarr;</a>
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger" style="margin-bottom: 16px;">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login.post') }}" method="POST">
            @csrf
            <div class="form-group">
                <label for="login" class="form-label">Username or email</label>
                <input type="text" id="login" name="login" class="form-input" value="{{ old('login') }}" required autofocus placeholder="username@custompc.local">
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <input type="password" id="password" name="password" class="form-input" required placeholder="Enter password">
            </div>

            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; font-size: 0.8125rem;">
                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; color: var(--text-secondary);">
                    <input type="checkbox" name="remember" value="1" style="accent-color: var(--primary);"> Remember session
                </label>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 11px;">
                Sign in
            </button>
        </form>

        <div style="text-align: center; margin-top: 20px; font-size: 0.8125rem; color: var(--text-muted); border-top: 1px solid var(--border-color); padding-top: 16px;">
            New client? <a href="{{ route('register') }}" style="color: var(--primary); font-weight: 500;">Register account</a>
        </div>
    </div>
</div>
@endsection
