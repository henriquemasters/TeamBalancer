<?php

namespace Database\Seeders;

use App\Models\Employee;
use Illuminate\Database\Seeder;

/**
 * Seeder que popula colaboradores de exemplo para desenvolvimento e homologação.
 */
class EmployeesSeeder extends Seeder
{
    /**
     * Cria 18 colaboradores com produtividades distribuídas para demonstrar a execução completa.
     */
    public function run(): void
    {
        $employees = [
            ['name' => 'Ana Souza',         'productivity_level' => 10],
            ['name' => 'Bruno Lima',         'productivity_level' => 9],
            ['name' => 'Carla Mendes',       'productivity_level' => 9],
            ['name' => 'Diego Ferreira',     'productivity_level' => 8],
            ['name' => 'Elena Costa',        'productivity_level' => 8],
            ['name' => 'Felipe Rocha',       'productivity_level' => 8],
            ['name' => 'Gabriela Neto',      'productivity_level' => 7],
            ['name' => 'Henrique Dias',      'productivity_level' => 7],
            ['name' => 'Isabela Santos',     'productivity_level' => 7],
            ['name' => 'João Oliveira',      'productivity_level' => 6],
            ['name' => 'Karina Alves',       'productivity_level' => 6],
            ['name' => 'Lucas Carvalho',     'productivity_level' => 6],
            ['name' => 'Mariana Pereira',    'productivity_level' => 5],
            ['name' => 'Nicolas Martins',    'productivity_level' => 5],
            ['name' => 'Olivia Gomes',       'productivity_level' => 5],
            ['name' => 'Pedro Barbosa',      'productivity_level' => 4],
            ['name' => 'Quintino Ribeiro',   'productivity_level' => 4],
            ['name' => 'Renata Azevedo',     'productivity_level' => 3],
        ];

        foreach ($employees as $data) {
            Employee::updateOrCreate(['name' => $data['name']], $data);
        }

        $this->command->info(count($employees) . ' colaboradores inseridos.');
    }
}

