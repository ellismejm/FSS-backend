@extends('layouts.admin')
@section('title', 'Division Management')
@section('content')
<div class="page-heading division-page-heading">
    <div><span class="eyebrow">SYSTEM ADMINISTRATION</span><h1>Division Management</h1><p class="muted">Manage research divisions, staff assignments, and organizational access.</p></div>
    <a class="button" href="#add-division">＋ Add division</a>
</div>

<div class="division-kpis">
    <article><span>Total divisions</span><strong>{{ number_format($totalDivisions) }}</strong><small>Registered organizational units</small></article>
    <article><span>Active divisions</span><strong>{{ number_format($activeDivisions) }}</strong><small>Available for new assignments</small></article>
    <article><span>Inactive divisions</span><strong>{{ number_format($inactiveDivisions) }}</strong><small>Existing assignments retained</small></article>
    <article><span>Assigned staff</span><strong>{{ number_format($assignedStaff) }}</strong><small>Accounts linked to a division</small></article>
</div>

<section class="card division-create-card" id="add-division">
    <div class="division-section-heading"><div><h2>Add a division</h2><p>Create an organizational unit for staff assignment and performance reporting.</p></div><span class="division-section-icon">＋</span></div>
    <form method="post" action="{{ route('admin.divisions.store') }}" class="division-form">@csrf
        <label>Division name <span class="required-mark">*</span><input name="name" required maxlength="150" value="{{ old('name') }}" placeholder="e.g. Crop Protection Division"></label>
        <label>Short code<input name="code" maxlength="30" value="{{ old('code') }}" placeholder="e.g. CPD"><small>Optional; use a unique organizational abbreviation.</small></label>
        <label>Description<textarea name="description" rows="2" maxlength="2000" placeholder="Describe the division's scope and responsibilities.">{{ old('description') }}</textarea></label>
        <div class="division-form-submit"><button type="submit">Create division</button></div>
    </form>
</section>

<section class="division-list-section">
    <div class="division-section-heading"><div><h2>Registered divisions</h2><p>Active divisions appear first. Deactivated divisions retain their staff assignments and historical records.</p></div><span class="division-result-count">{{ $divisions->count() }} shown</span></div>
    <form method="get" action="{{ route('admin.divisions.index') }}" class="card division-filter-form">
        <label>Search divisions<input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name, short code, or description"></label>
        <label>Status<select name="status"><option value="">All statuses</option><option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option><option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option></select></label>
        <div class="division-filter-actions"><button type="submit">Apply filters</button><a class="button secondary" href="{{ route('admin.divisions.index') }}">Reset</a></div>
    </form>

    <div class="division-card-grid">
        @forelse($divisions as $division)
            <article class="card division-card">
                <div class="division-card-top"><span class="division-code-mark">{{ $division->code ? strtoupper(substr($division->code, 0, 4)) : 'DIV' }}</span><span class="user-status-pill {{ $division->is_active ? 'active' : 'inactive' }}">{{ $division->is_active ? 'Active' : 'Inactive' }}</span></div>
                <h3>{{ $division->name }}</h3>
                <p class="division-card-code">{{ $division->code ?: 'No short code assigned' }}</p>
                <p class="division-card-description">{{ $division->description ?: 'No description provided.' }}</p>
                <div class="division-card-staff"><strong>{{ number_format($division->users_count) }}</strong><span>{{ \Illuminate\Support\Str::plural('staff member', $division->users_count) }} assigned</span></div>
                <div class="division-card-actions">
                    <details class="division-edit-details"><summary class="button secondary">Edit details</summary>
                        <form method="post" action="{{ route('admin.divisions.update', $division) }}" class="division-edit-form">@csrf @method('PUT')
                            <label>Division name<input name="name" value="{{ $division->name }}" maxlength="150" required></label>
                            <label>Short code<input name="code" value="{{ $division->code }}" maxlength="30"></label>
                            <label>Description<textarea name="description" rows="3" maxlength="2000">{{ $division->description }}</textarea></label>
                            <button type="submit">Save changes</button>
                        </form>
                    </details>
                    <form method="post" action="{{ route('admin.divisions.status', $division) }}" onsubmit="return confirm('{{ $division->is_active ? 'Deactivate' : 'Activate' }} {{ addslashes($division->name) }}?')">@csrf
                        <button type="submit" class="button secondary">{{ $division->is_active ? 'Deactivate' : 'Activate' }}</button>
                    </form>
                    @if($division->users_count === 0)
                        <form method="post" action="{{ route('admin.divisions.destroy', $division) }}" onsubmit="return confirm('Permanently delete this unassigned division? This cannot be undone.')">@csrf @method('DELETE')
                            <button type="submit" class="button danger">Delete</button>
                        </form>
                    @else
                        <span class="division-protected-note" title="Reassign staff before deleting">Protected</span>
                    @endif
                </div>
            </article>
        @empty
            <div class="card division-empty-state"><span>🏢</span><h3>No divisions found</h3><p>{{ ($filters['search'] ?? '') || ($filters['status'] ?? '') ? 'Try changing your search or status filter.' : 'Create your first division using the form above.' }}</p></div>
        @endforelse
    </div>
</section>
@endsection
