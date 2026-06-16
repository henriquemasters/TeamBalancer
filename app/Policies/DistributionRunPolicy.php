<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\DistributionRun;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class DistributionRunPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:DistributionRun');
    }

    public function view(AuthUser $authUser, DistributionRun $distributionRun): bool
    {
        return $authUser->can('View:DistributionRun');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:DistributionRun');
    }

    public function update(AuthUser $authUser, DistributionRun $distributionRun): bool
    {
        return $authUser->can('Update:DistributionRun');
    }

    public function delete(AuthUser $authUser, DistributionRun $distributionRun): bool
    {
        return $authUser->can('Delete:DistributionRun');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:DistributionRun');
    }

    public function restore(AuthUser $authUser, DistributionRun $distributionRun): bool
    {
        return $authUser->can('Restore:DistributionRun');
    }

    public function forceDelete(AuthUser $authUser, DistributionRun $distributionRun): bool
    {
        return $authUser->can('ForceDelete:DistributionRun');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:DistributionRun');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:DistributionRun');
    }

    public function replicate(AuthUser $authUser, DistributionRun $distributionRun): bool
    {
        return $authUser->can('Replicate:DistributionRun');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:DistributionRun');
    }
}
