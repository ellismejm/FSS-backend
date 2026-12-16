<?php

namespace App\Policies;

use App\Models\FieldSetup;
use App\Models\User;

class FieldSetupPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, User::ROLES, true);
    }

    public function view(User $user, FieldSetup $fieldSetup): bool
    {
        return $user->canManageAllFields()
            || $user->role === User::ROLE_DIVISION_HEAD
            || ($user->isFieldWorker() && $fieldSetup->field_worker_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->canCreateFields();
    }

    public function update(User $user, FieldSetup $fieldSetup): bool
    {
        return $user->canManageAllFields();
    }

    public function delete(User $user, FieldSetup $fieldSetup): bool
    {
        return $user->canManageAllFields();
    }
}
