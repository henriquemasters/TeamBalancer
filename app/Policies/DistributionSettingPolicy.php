<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\DistributionSetting;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class DistributionSettingPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:DistributionSetting');
    }

    public function view(AuthUser $authUser, DistributionSetting $distributionSetting): bool
    {
        return $authUser->can('View:DistributionSetting');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:DistributionSetting');
    }

    public function update(AuthUser $authUser, DistributionSetting $distributionSetting): bool
    {
        return $authUser->can('Update:DistributionSetting');
    }

    public function delete(AuthUser $authUser, DistributionSetting $distributionSetting): bool
    {
        return $authUser->can('Delete:DistributionSetting');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:DistributionSetting');
    }

    public function restore(AuthUser $authUser, DistributionSetting $distributionSetting): bool
    {
        return $authUser->can('Restore:DistributionSetting');
    }

    public function forceDelete(AuthUser $authUser, DistributionSetting $distributionSetting): bool
    {
        return $authUser->can('ForceDelete:DistributionSetting');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:DistributionSetting');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:DistributionSetting');
    }

    public function replicate(AuthUser $authUser, DistributionSetting $distributionSetting): bool
    {
        return $authUser->can('Replicate:DistributionSetting');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:DistributionSetting');
    }
}
