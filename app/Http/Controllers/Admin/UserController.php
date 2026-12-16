<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'role' => ['nullable', Rule::in(User::ROLES)],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'division_id' => ['nullable', 'integer', 'exists:divisions,id'],
        ]);

        $query = User::query()
            ->with('division')
            ->withCount(['fieldSetups', 'assignedFieldSetups', 'supervisedFieldSetups'])
            ->addSelect(['last_login_at', 'last_login_channel'])
            ->when($filters['search'] ?? null, function ($builder, $search): void {
                $builder->where(function ($nested) use ($search): void {
                    $nested->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($filters['role'] ?? null, fn ($builder, $role) => $builder->where('role', $role))
            ->when($filters['status'] ?? null, fn ($builder, $status) => $builder->where('is_active', $status === 'active'))
            ->when($filters['division_id'] ?? null, fn ($builder, $divisionId) => $builder->where('division_id', $divisionId));

        $statusCounts = User::query()->selectRaw('is_active, COUNT(*) as total')->groupBy('is_active')->pluck('total', 'is_active');

        $roleCounts = User::query()
            ->selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        return view('admin.users.index', [
            'users' => $query->orderBy('name')->orderBy('id')->paginate(20)->withQueryString(),
            'filters' => $filters,
            'totalUsers' => User::count(),
            'roleCounts' => $roleCounts,
            'statusCounts' => $statusCounts,
            'divisions' => \App\Models\Division::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['managedUser' => null, 'divisions' => \App\Models\Division::where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'lowercase', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(User::ROLES)],
            'division_id' => ['nullable', 'integer', 'exists:divisions,id'],
            'password' => ['required', 'confirmed', Password::min(12)->max(72)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        DB::transaction(function () use ($data, $request, $auditLogger): void {
            $user = User::create($data);
            $auditLogger->record(
                'user.created',
                'user',
                (string) $user->id,
                'Created a user account.',
                $request->user(),
                ['name' => $user->name, 'email' => $user->email, 'role' => $user->role],
            );
        });

        return redirect()->route('admin.users.index')->with('status', 'User account created.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', [
            'managedUser' => $user->loadCount(['fieldSetups', 'assignedFieldSetups', 'supervisedFieldSetups']),
            'activeUsers' => User::query()->where('is_active', true)->where('id', '!=', $user->id)->orderBy('name')->get(),
            'divisions' => \App\Models\Division::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $user, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'lowercase', Rule::unique('users', 'email')->ignore($user)],
            'role' => ['required', Rule::in(User::ROLES)],
            'division_id' => ['nullable', 'integer', 'exists:divisions,id'],
            'password' => ['nullable', 'confirmed', Password::min(12)->max(72)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        if ($request->user()->is($user) && $data['role'] !== User::ROLE_SUPER_ADMIN) {
            throw ValidationException::withMessages(['role' => 'You cannot remove your own administrator role.']);
        }

        DB::transaction(function () use ($data, $request, $user, $auditLogger): void {
            if ($user->is_active && $user->isSuperAdmin() && $data['role'] !== User::ROLE_SUPER_ADMIN) {
                $adminIds = User::query()
                    ->where('role', User::ROLE_SUPER_ADMIN)
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->pluck('id');
                if ($adminIds->count() < 2) {
                    throw ValidationException::withMessages(['role' => 'At least one administrator account must remain active.']);
                }
            }

            $before = $this->auditSummary($user);
            $passwordChanged = isset($data['password']);
            $roleChanged = $data['role'] !== $user->role;
            $divisionChanged = (int) ($data['division_id'] ?? 0) !== (int) ($user->division_id ?? 0);
            $user->update([
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $data['role'],
                'division_id' => $data['division_id'] ?? null,
                ...($passwordChanged ? ['password' => $data['password']] : []),
            ]);
            if ($passwordChanged || $roleChanged || $divisionChanged) {
                $user->tokens()->delete();
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
            $auditLogger->record(
                'user.updated',
                'user',
                (string) $user->id,
                'Updated a user account.',
                $request->user(),
                ['before' => $before, 'after' => $this->auditSummary($user)],
            );
        });

        return redirect()->route('admin.users.index')->with('status', 'User account updated.');
    }

    public function destroy(Request $request, User $user, AuditLogger $auditLogger): RedirectResponse
    {
        if ($request->user()->is($user)) {
            throw ValidationException::withMessages(['user' => 'You cannot delete the account you are currently using.']);
        }

        DB::transaction(function () use ($request, $user, $auditLogger): void {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            if ($user->fieldSetups()->exists() || $user->assignedFieldSetups()->exists() || $user->supervisedFieldSetups()->exists()) {
                throw ValidationException::withMessages(['user' => 'This account is linked to field setups. Reassign all created, assigned, and supervised field records before deleting it.']);
            }

            if ($user->is_active && $user->isSuperAdmin()) {
                $adminIds = User::query()
                    ->where('role', User::ROLE_SUPER_ADMIN)
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->pluck('id');
                if ($adminIds->count() < 2) {
                    throw ValidationException::withMessages(['user' => 'The last administrator account cannot be deleted.']);
                }
            }

            $summary = $this->auditSummary($user);
            $user->tokens()->delete();
            $user->delete();
            $auditLogger->record(
                'user.deleted',
                'user',
                (string) $user->id,
                'Deleted a user account.',
                $request->user(),
                $summary,
            );
        });

        return redirect()->route('admin.users.index')->with('status', 'User account deleted.');
    }

    public function toggleStatus(Request $request, User $user, AuditLogger $auditLogger): RedirectResponse
    {
        if ($request->user()->is($user)) {
            throw ValidationException::withMessages(['user' => 'You cannot deactivate the account you are currently using.']);
        }

        DB::transaction(function () use ($request, $user, $auditLogger): void {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $newStatus = ! $user->is_active;

            if (! $newStatus && $user->isSuperAdmin()) {
                $activeAdmins = User::query()->where('role', User::ROLE_SUPER_ADMIN)
                    ->where('is_active', true)->lockForUpdate()->count();
                if ($activeAdmins <= 1) {
                    throw ValidationException::withMessages(['user' => 'The last active Super Admin cannot be deactivated.']);
                }
            }

            $before = $user->is_active;
            $user->forceFill([
                'is_active' => $newStatus,
                'deactivated_at' => $newStatus ? null : now(),
            ])->save();

            if (! $newStatus) {
                $user->tokens()->delete();
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            $auditLogger->record(
                $newStatus ? 'user.activated' : 'user.deactivated',
                'user',
                (string) $user->id,
                $newStatus ? 'Reactivated a user account.' : 'Deactivated a user account and revoked active mobile tokens.',
                $request->user(),
                ['before' => ['is_active' => $before], 'after' => ['is_active' => $newStatus]],
            );
        });

        return redirect()->route('admin.users.index')->with('status', $user->fresh()->is_active ? 'Account activated.' : 'Account deactivated. Existing mobile tokens were revoked.');
    }

    public function resetPassword(Request $request, User $user, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(12)->max(72)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        DB::transaction(function () use ($request, $user, $data, $auditLogger): void {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $user->update(['password' => $data['password']]);
            $user->tokens()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();

            $auditLogger->record(
                'user.password_reset',
                'user',
                (string) $user->id,
                'An administrator reset the account password; existing sessions and mobile tokens were revoked.',
                $request->user(),
                ['target_email' => $user->email],
            );
        });

        return redirect()->route('admin.users.edit', $user)->with('status', 'Password reset successfully. The user must sign in again on all devices.');
    }

    public function reassignFields(Request $request, User $user, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'owner_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'field_worker_id' => ['nullable', 'integer', 'exists:users,id'],
            'field_supervisor_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        foreach (['owner_user_id', 'field_worker_id', 'field_supervisor_id'] as $key) {
            if (! empty($data[$key])) {
                $replacement = User::query()->findOrFail($data[$key]);
                if (! $replacement->is_active) {
                    throw ValidationException::withMessages([$key => 'Replacement accounts must be active.']);
                }
                if ($replacement->is($user)) {
                    throw ValidationException::withMessages([$key => 'Choose a different account.']);
                }
                if ($key === 'field_worker_id' && ! $replacement->isFieldWorker()) {
                    throw ValidationException::withMessages([$key => 'The replacement field worker must have the Job Order role.']);
                }
                if ($key === 'field_supervisor_id' && ! $replacement->canBeFieldSupervisor()) {
                    throw ValidationException::withMessages([$key => 'The replacement supervisor must have a supervisor-eligible role.']);
                }
            }
        }

        DB::transaction(function () use ($request, $user, $data, $auditLogger): void {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $countsBefore = [
                'created' => $user->fieldSetups()->count(),
                'assigned' => $user->assignedFieldSetups()->count(),
                'supervised' => $user->supervisedFieldSetups()->count(),
            ];

            if (array_key_exists('owner_user_id', $data)) {
                $user->fieldSetups()->update(['user_id' => $data['owner_user_id']]);
            }
            if (array_key_exists('field_worker_id', $data)) {
                $user->assignedFieldSetups()->update(['field_worker_id' => $data['field_worker_id']]);
            }
            if (array_key_exists('field_supervisor_id', $data)) {
                $user->supervisedFieldSetups()->update(['field_supervisor_id' => $data['field_supervisor_id']]);
            }

            $auditLogger->record(
                'user.field_assignments_reassigned',
                'user',
                (string) $user->id,
                'Reassigned field setup ownership and/or staff responsibilities to replacement accounts.',
                $request->user(),
                [
                    'previous_user' => $this->auditSummary($user),
                    'replacements' => $data,
                    'affected_counts' => $countsBefore,
                ],
            );
        });

        return redirect()->route('admin.users.edit', $user)->with('status', 'Field setup responsibilities reassigned successfully.');
    }

    /**
     * @return array{name: string, email: string, role: string}
     */
    private function auditSummary(User $user): array
    {
        return ['name' => $user->name, 'email' => $user->email, 'role' => $user->role];
    }
}
