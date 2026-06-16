<?php

namespace App\Models;

use BezhanSalleh\FilamentShield\Traits\HasPanelShield;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasAvatar
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPanelShield, HasRoles, Notifiable {
        HasPanelShield::canAccessPanel as canAccessPanelViaShield;
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'google_id',
        'avatar',
        'status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->status === 'approved'
            && ($this->canAccessPanelViaShield($panel) || $this->hasAnyRole(['member', 'team_leader']));
    }

    public function getFilamentAvatarUrl(): ?string
    {
        if (filled($this->avatar)) {
            return $this->avatar;
        }

        return 'https://ui-avatars.com/api/?name='.urlencode($this->name).'&color=7F9CF5&background=EBF4FF';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function hasManagementAccess(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function ensureDefaultRole(): void
    {
        if (! $this->hasAnyRole(['super_admin', 'member'])) {
            $this->assignRole('member');
        }
    }

    public function approveAccess(): void
    {
        $this->forceFill([
            'status' => 'approved',
        ])->save();

        $this->ensureDefaultRole();
    }
}
