@extends('layouts.admin')

@section('title', $managedUser ? 'Edit user' : 'New user')

@section('content')
    <style>
        .account-heading{display:flex;align-items:center;gap:13px;margin-bottom:20px}
        .account-heading-icon{width:46px;height:46px;display:grid;place-items:center;flex:none;border-radius:13px;background:#eaf1e4;font-size:22px}
        .account-heading h1{font-size:25px;letter-spacing:-.03em;margin:0 0 5px;color:#2d3d2a}
        .account-heading p{font-size:11px;line-height:1.6;margin:0;color:#718071}
        .user-account-form{padding:clamp(17px,3vw,28px)}
        .user-account-form .grid{gap:16px;margin-bottom:18px}
        .user-account-form label{display:block;font-size:10px;font-weight:850;color:#53634d;margin:0 0 6px}
        .user-account-form input,.user-account-form select{min-height:42px;border-color:#dce5d7}
        .user-account-form .form-hint{font-size:10px;line-height:1.55;margin:6px 0 0}
        .user-account-form>.actions{padding-top:17px;margin-top:20px;border-top:1px solid #edf1e9}
        .user-account-form>.actions button,.user-account-form>.actions .button{min-height:42px;padding-inline:17px}
        .user-edit-context{padding:11px 13px;background:#f3f7ef;border:1px solid #e1ead9;border-radius:9px;margin-bottom:18px;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;font-size:10px}
        .user-edit-context strong{color:#395120}.user-edit-context span{color:#718071}
        @media(max-width:650px){.account-heading h1{font-size:22px}.user-account-form>.actions>*{flex:1}.user-edit-context{display:grid}}
    </style>
    <div class="account-heading">
        <span class="account-heading-icon" aria-hidden="true">👤</span>
        <div>
            <h1>{{ $managedUser ? 'Edit user account' : 'Create a staff account' }}</h1>
            <p>{{ $managedUser ? 'Update the staff account, assigned role, and division.' : 'Create an authorized staff account and assign the correct system access.' }}</p>
        </div>
    </div>
    <form class="card form-card user-account-form" method="post" action="{{ $managedUser ? route('admin.users.update', $managedUser) : route('admin.users.store') }}">
        @csrf
        @if ($managedUser) @method('PUT') @endif
        @if ($managedUser)
            <div class="user-edit-context">
                <strong>Editing account #{{ $managedUser->id }}</strong>
                <span>Created {{ \App\Support\PhilippineDate::date($managedUser->created_at) }} · Last updated {{ $managedUser->updated_at?->diffForHumans() }}</span>
            </div>
        @endif
        <div class="grid">
            <div>
                <label for="name">Name</label>
                <input id="name" name="name" value="{{ old('name', $managedUser?->name) }}" autocomplete="name" required maxlength="255">
            </div>
            <div>
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $managedUser?->email) }}" autocomplete="email" required maxlength="255">
            </div>
            <div>
                <label for="role">Role</label>
                <select id="role" name="role" required>
                    @foreach (['super_admin' => 'Super Admin', 'division_head' => 'Division Head', 'permanent' => 'Permanent', 'cos' => 'COS', 'job_order' => 'Job Order (Field Worker)'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('role', $managedUser?->role ?? 'job_order') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="muted form-hint" id="role-description">The selected role determines which system functions and records this account can access.</p>
            </div>
            <div>
                <label for="division_id">Assigned division</label>
                <select id="division_id" name="division_id">
                    <option value="">No division assigned</option>
                    @foreach ($divisions as $division)
                        <option value="{{ $division->id }}" @selected((string) old('division_id', $managedUser?->division_id ?? '') === (string) $division->id)>{{ $division->name }}{{ $division->code ? ' · '.$division->code : '' }}</option>
                    @endforeach
                </select>
                <p class="muted form-hint">Division assignment is separate from the user's role and is used for management filters and performance reports.</p>
            </div>
        </div>
        <label for="password">{{ $managedUser ? 'New password (optional)' : 'Password' }}</label>
        <input id="password" name="password" type="password" autocomplete="new-password" @required(! $managedUser)>
        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" @required(! $managedUser)>
        <p class="muted form-hint">Use 12 to 72 characters with uppercase and lowercase letters, a number, and a symbol. Passwords are securely hashed. When changing an existing password, the user's current mobile API tokens are revoked and they must sign in again.</p>
        <div class="actions">
            <button type="submit">{{ $managedUser ? 'Save changes' : 'Create account' }}</button>
            <a class="button secondary" href="{{ route('admin.users.index') }}">Cancel</a>
        </div>
    </form>

    @if ($managedUser)
        <section class="card form-card user-lifecycle-section">
            <h2>Account status</h2>
            <p class="muted">Inactive accounts cannot sign in through the web or mobile app. Deactivation revokes mobile API tokens and active web sessions.</p>
            <div class="user-lifecycle-status">
                <span class="user-status-pill {{ $managedUser->is_active ? 'active' : 'inactive' }}">{{ $managedUser->is_active ? 'Active account' : 'Inactive account' }}</span>
                @if ($managedUser->deactivated_at)<small>Deactivated {{ \App\Support\PhilippineDate::dateTime($managedUser->deactivated_at) }}</small>@endif
            </div>
            @if (!auth()->user()->is($managedUser))
                <form method="post" action="{{ route('admin.users.status', $managedUser) }}" onsubmit="return confirm('{{ $managedUser->is_active ? 'Deactivate' : 'Activate' }} this account?')">
                    @csrf
                    <button class="{{ $managedUser->is_active ? 'danger' : '' }}" type="submit">{{ $managedUser->is_active ? 'Deactivate account' : 'Reactivate account' }}</button>
                </form>
            @else
                <p class="muted">You cannot deactivate your own account.</p>
            @endif
        </section>

        <section class="card form-card user-lifecycle-section">
            <h2>Administrator password reset</h2>
            <p class="muted">Set a new password for this staff member. Never ask the user to share their existing password. All active sessions and mobile tokens will be revoked.</p>
            <form method="post" action="{{ route('admin.users.password', $managedUser) }}" onsubmit="return confirm('Reset this user password and sign them out from all devices?')">
                @csrf
                <label for="admin_reset_password">New temporary password</label>
                <input id="admin_reset_password" name="password" type="password" autocomplete="new-password" required minlength="12">
                <label for="admin_reset_password_confirmation">Confirm new password</label>
                <input id="admin_reset_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="12">
                <p class="muted form-hint">Use at least 12 characters with uppercase and lowercase letters, a number, and a symbol. Communicate the temporary password securely outside this system.</p>
                <button type="submit">Reset password</button>
            </form>
        </section>

        @if (($managedUser->field_setups_count + $managedUser->assigned_field_setups_count + $managedUser->supervised_field_setups_count) > 0)
            <section class="card form-card user-lifecycle-section">
                <h2>Reassign field responsibilities</h2>
                <p class="muted">Move the user's field ownership, field worker assignments, and/or supervisor assignments to active staff accounts. Each selected category is reassigned in one transaction; unselected categories remain unchanged.</p>
                <div class="user-assignment-counts">
                    <span><strong>{{ $managedUser->field_setups_count }}</strong> created / owned</span>
                    <span><strong>{{ $managedUser->assigned_field_setups_count }}</strong> assigned as field worker</span>
                    <span><strong>{{ $managedUser->supervised_field_setups_count }}</strong> assigned as supervisor</span>
                </div>
                <form method="post" action="{{ route('admin.users.reassign', $managedUser) }}" onsubmit="return confirm('Reassign the selected field records to the replacement staff?')">
                    @csrf
                    @if ($managedUser->field_setups_count > 0)
                        <label for="owner_user_id">Transfer field setup ownership</label>
                        <select id="owner_user_id" name="owner_user_id">
                            <option value="">Keep current owner</option>
                            @foreach ($activeUsers as $candidate)
                                <option value="{{ $candidate->id }}">{{ $candidate->name }} · {{ str($candidate->role)->replace('_', ' ')->title() }}</option>
                            @endforeach
                        </select>
                    @endif
                    @if ($managedUser->assigned_field_setups_count > 0)
                        <label for="field_worker_id">Replace field worker assignments</label>
                        <select id="field_worker_id" name="field_worker_id">
                            <option value="">Keep current field worker</option>
                            @foreach ($activeUsers->filter(fn ($candidate) => $candidate->isFieldWorker()) as $candidate)
                                <option value="{{ $candidate->id }}">{{ $candidate->name }}</option>
                            @endforeach
                        </select>
                    @endif
                    @if ($managedUser->supervised_field_setups_count > 0)
                        <label for="field_supervisor_id">Replace field supervisor assignments</label>
                        <select id="field_supervisor_id" name="field_supervisor_id">
                            <option value="">Keep current supervisor</option>
                            @foreach ($activeUsers->filter(fn ($candidate) => $candidate->canBeFieldSupervisor()) as $candidate)
                                <option value="{{ $candidate->id }}">{{ $candidate->name }} · {{ str($candidate->role)->replace('_', ' ')->title() }}</option>
                            @endforeach
                        </select>
                    @endif
                    <button type="submit">Reassign selected records</button>
                </form>
                <p class="muted form-hint">To permanently delete this account, first transfer all three categories until the counts above reach zero. Historical field activity and audit records are retained.</p>
            </section>
        @endif
    @endif

    <section class="user-role-reference user-form-role-reference">
        <h2>Role responsibilities</h2>
        <div class="user-role-reference-grid">
            <article><strong>Super Admin</strong><p>Manages user accounts, system administration, backups, and all system functions.</p></article>
            <article><strong>Division Head</strong><p>Provides division-level oversight and field supervision.</p></article>
            <article><strong>Permanent</strong><p>Regular staff role with operational management access.</p></article>
            <article><strong>COS</strong><p>Contract of Service role with operational access.</p></article>
            <article><strong>Job Order</strong><p>Field worker role. Mobile and web access is limited to assigned field records.</p></article>
        </div>
    </section>
    <script>
        (() => {
            const role = document.getElementById('role');
            const description = document.getElementById('role-description');
            if (!role || !description) return;
            const descriptions = {
                super_admin: 'Full system administration, user management, audit logs, and database backup access.',
                division_head: 'Division-level oversight with field supervision responsibilities.',
                permanent: 'Regular staff access with operational management permissions.',
                cos: 'Contract of Service access with operational management permissions.',
                job_order: 'Field worker access. Field records are limited to assigned setups.'
            };
            const updateDescription = () => { description.textContent = descriptions[role.value] || ''; };
            role.addEventListener('change', updateDescription);
            updateDescription();
        })();
    </script>
@endsection
