@extends('layouts.erp')

@section('title', 'Staff & User Accounts')
@section('page-title', 'Staff & User Account Management')

@section('content')
<div class="stat-grid">
    @foreach($roles as $role)
        <div class="stat-card">
            <div class="stat-label">{{ $role->name }} accounts</div>
            <div class="stat-val">{{ number_format((int) ($roleCounts[$role->id] ?? 0)) }}</div>
        </div>
    @endforeach
</div>

@if($errors->any())
    <div class="alert alert-danger" style="margin-bottom: 16px;">
        {{ $errors->first() }}
    </div>
@endif

<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <span class="card-title" style="margin: 0;">Create New Staff or Customer Account</span>
    </div>
    <form action="{{ route('erp.users.store') }}" method="POST" style="margin-top: 16px;">
        @csrf
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="create-name">Full Name *</label>
                <input id="create-name" type="text" name="name" class="form-input" value="{{ old('name') }}" required placeholder="e.g., Daniel Lim">
            </div>
            <div class="form-group">
                <label class="form-label" for="create-username">Username *</label>
                <input id="create-username" type="text" name="username" class="form-input" value="{{ old('username') }}" required placeholder="e.g., tech_daniel">
            </div>
            <div class="form-group">
                <label class="form-label" for="create-email">Email Address *</label>
                <input id="create-email" type="email" name="email" class="form-input" value="{{ old('email') }}" required placeholder="daniel@custompc.local">
            </div>
            <div class="form-group">
                <label class="form-label" for="create-phone">Phone</label>
                <input id="create-phone" type="text" name="phone" class="form-input" value="{{ old('phone') }}" placeholder="+60 12-345 6789">
            </div>
            <div class="form-group">
                <label class="form-label" for="create-role">Role *</label>
                <select id="create-role" name="role_id" class="form-input" required>
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}" {{ (string) old('role_id') === (string) $role->id ? 'selected' : '' }}>
                            {{ $role->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="create-password">Initial Password * (min 8 chars)</label>
                <input id="create-password" type="password" name="password" class="form-input" required minlength="8" placeholder="Minimum 8 characters">
            </div>
        </div>
        <div style="display: flex; justify-content: flex-end; margin-top: 12px;">
            <button type="submit" class="btn btn-primary">+ Create Account</button>
        </div>
    </form>
</div>

<div class="filter-bar">
    <form action="{{ route('erp.users.index') }}" method="GET" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center; flex: 1;">
        <input type="text" name="search" class="form-input" value="{{ $search }}" placeholder="Search by name, username, email, or phone..." style="max-width: 300px;">
        <select name="role" class="form-input" style="max-width: 190px;">
            <option value="">All Roles</option>
            @foreach($roles as $role)
                <option value="{{ $role->name }}" {{ $selectedRole === $role->name ? 'selected' : '' }}>{{ $role->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-outline btn-sm">Filter</button>
        @if($search !== '' || $selectedRole !== '')
            <a href="{{ route('erp.users.index') }}" class="btn btn-outline btn-sm">Reset</a>
        @endif
    </form>
</div>

<div class="card" style="padding: 0; overflow: hidden;">
    <div class="card-header">
        <span class="card-title" style="margin: 0;">Registered Accounts</span>
        <span style="font-size: 0.85rem; color: var(--text-muted);">{{ $users->count() }} Total Users</span>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Account</th>
                    <th>Role</th>
                    <th>Orders</th>
                    <th>Update Role / Details</th>
                    <th class="text-right">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $account)
                    @php $isSelf = $account->id === Auth::id(); @endphp
                    <tr>
                        <td class="font-mono text-muted">#{{ $account->id }}</td>
                        <td>
                            <strong>{{ $account->name }}</strong>
                            @if($isSelf)
                                <span class="badge badge-primary" style="margin-left: 6px;">You</span>
                            @endif
                            <div class="font-mono" style="font-size: 0.78rem; color: var(--text-muted);">
                                {{ $account->username }} &bull; {{ $account->email }}
                            </div>
                            @if($account->phone)
                                <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $account->phone }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="badge badge-neutral">{{ $account->role->name ?? 'Unassigned' }}</span>
                        </td>
                        <td class="font-mono">{{ (int) $account->orders_count }}</td>
                        <td>
                            <form action="{{ route('erp.users.update', $account) }}" method="POST" style="display: flex; gap: 6px; flex-wrap: wrap; align-items: center;">
                                @csrf
                                @method('PUT')
                                <input type="text" name="name" value="{{ $account->name }}" class="form-input" style="max-width: 150px; padding: 6px 8px;" aria-label="Name for {{ $account->username }}" required>
                                <input type="hidden" name="username" value="{{ $account->username }}">
                                <input type="hidden" name="email" value="{{ $account->email }}">
                                <input type="text" name="phone" value="{{ $account->phone }}" class="form-input" style="max-width: 130px; padding: 6px 8px;" placeholder="Phone" aria-label="Phone for {{ $account->username }}">
                                <select name="role_id" class="form-input" style="max-width: 150px; padding: 6px 8px;" aria-label="Role for {{ $account->username }}">
                                    @foreach($roles as $role)
                                        <option value="{{ $role->id }}" {{ (int) $account->role_id === (int) $role->id ? 'selected' : '' }}>
                                            {{ $role->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-secondary btn-sm">Save</button>
                            </form>
                        </td>
                        <td class="text-right">
                            @if($isSelf)
                                <span style="font-size: 0.78rem; color: var(--text-muted);">Active Admin</span>
                            @else
                                <form action="{{ route('erp.users.destroy', $account) }}" method="POST" style="display: inline;" onsubmit="return confirm('Delete account {{ addslashes($account->username) }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline btn-sm" style="color: var(--danger);">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
