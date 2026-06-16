<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * Página de criação de usuários no painel administrativo.
 */
class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;
}

