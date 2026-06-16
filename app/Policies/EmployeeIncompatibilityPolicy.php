<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\EmployeeIncompatibility;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class EmployeeIncompatibilityPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:EmployeeIncompatibility');
    }

    public function view(AuthUser $authUser, EmployeeIncompatibility $employeeIncompatibility): bool
    {
        return $authUser->can('View:EmployeeIncompatibility');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:EmployeeIncompatibility');
    }

    public function update(AuthUser $authUser, EmployeeIncompatibility $employeeIncompatibility): bool
    {
        return $authUser->can('Update:EmployeeIncompatibility');
    }

    public function delete(AuthUser $authUser, EmployeeIncompatibility $employeeIncompatibility): bool
    {
        return $authUser->can('Delete:EmployeeIncompatibility');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:EmployeeIncompatibility');
    }

    public function restore(AuthUser $authUser, EmployeeIncompatibility $employeeIncompatibility): bool
    {
        return $authUser->can('Restore:EmployeeIncompatibility');
    }

    public function forceDelete(AuthUser $authUser, EmployeeIncompatibility $employeeIncompatibility): bool
    {
        return $authUser->can('ForceDelete:EmployeeIncompatibility');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:EmployeeIncompatibility');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:EmployeeIncompatibility');
    }

    public function replicate(AuthUser $authUser, EmployeeIncompatibility $employeeIncompatibility): bool
    {
        return $authUser->can('Replicate:EmployeeIncompatibility');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:EmployeeIncompatibility');
    }
}
