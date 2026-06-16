<?php

namespace App\Filament\Resources\EmployeeResource\Pages;

use App\Filament\Resources\EmployeeResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * Página de criação de colaboradores.
 */
class CreateEmployee extends CreateRecord
{
    protected static string $resource = EmployeeResource::class;
}

