<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

/**
 * Página de edição de usuários no painel administrativo.
 */
class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /**
     * Define as ações exibidas no cabeçalho da edição.
     */
    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}

