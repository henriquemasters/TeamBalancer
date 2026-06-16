<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) config('app.super_admin_email', 'admin@example.com');
        $defaultPassword = (string) config('app.super_admin_password', 'password');

        $admin = User::updateOrCreate(
            ['email' => $email],
            [
                'name'     => 'Super Admin',
                'password' => Hash::make($defaultPassword),
                'status'   => 'approved',
                'email_verified_at' => now(),
            ]
        );

        $admin->assignRole('super_admin');

        $this->command->info('Super admin criado: '.$email);
    }
}
