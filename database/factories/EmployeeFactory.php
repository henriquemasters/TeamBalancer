<?php

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory para criação de colaboradores em testes automatizados.
 *
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    /**
     * O model atendido por esta factory.
     *
     * @var class-string<Employee>
     */
    protected $model = Employee::class;

    /**
     * Define o estado padrão de um colaborador gerado.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake('pt_BR')->name(),
            'productivity_level' => fake()->numberBetween(1, 10),
            'notes' => null,
        ];
    }

    /**
     * Define um colaborador com nível de produtividade alto.
     */
    public function highProductivity(): static
    {
        return $this->state(['productivity_level' => fake()->numberBetween(8, 10)]);
    }

    /**
     * Define um colaborador com nível de produtividade baixo.
     */
    public function lowProductivity(): static
    {
        return $this->state(['productivity_level' => fake()->numberBetween(1, 3)]);
    }
}

