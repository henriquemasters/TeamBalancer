<?php

use App\Enums\DistributionRunStatus;

/**
 * Configuração base do módulo de distribuição de colaboradores em boxes.
 *
 * Estrutura retornada:
 * - defaults: parâmetros operacionais padrão usados como fallback do módulo;
 * - entities: mapeamento centralizado entre entidades do domínio e suas tabelas;
 * - statuses: valores aceitos para o status de uma execução de distribuição.
 * - scoring: pesos usados no cálculo da melhor distribuição.
 *
 * @return array{
 *     defaults: array{total_boxes: int, box_capacity: int, max_attempts: int},
 *     entities: array{
 *         employee: array{model: class-string, table: string},
 *         employee_incompatibility: array{model: class-string, table: string},
 *         distribution_run: array{model: class-string, table: string},
 *         distribution_assignment: array{model: class-string, table: string},
 *         distribution_setting: array{model: class-string, table: string}
 *     },
 *     statuses: array{success: string, failed: string}
 * }
 */
return [
    // Valores padrão utilizados até que exista configuração persistida em banco.
    'defaults' => [
        'total_boxes' => (int) env('BOX_DISTRIBUTION_TOTAL_BOXES', 6),
        'box_capacity' => (int) env('BOX_DISTRIBUTION_BOX_CAPACITY', 3),
        'max_attempts' => (int) env('BOX_DISTRIBUTION_MAX_ATTEMPTS', 500),
    ],

    'scoring' => [
        'same_box_history_penalty' => (int) env('BOX_DISTRIBUTION_SAME_BOX_HISTORY_PENALTY', 2),
        'history_lookback_runs' => (int) env('BOX_DISTRIBUTION_HISTORY_LOOKBACK_RUNS', 10),
        'automatic_selection_candidate_groups' => (int) env('BOX_DISTRIBUTION_AUTOMATIC_SELECTION_CANDIDATE_GROUPS', 20),
        'recent_participation_penalty' => (int) env('BOX_DISTRIBUTION_RECENT_PARTICIPATION_PENALTY', 3),
    ],

    'solver' => [
        'driver' => env('BOX_DISTRIBUTION_SOLVER', 'php'),
        'automatic_driver' => env('BOX_DISTRIBUTION_AUTOMATIC_SOLVER', 'php'),
        'timeout_seconds' => (int) env('BOX_DISTRIBUTION_SOLVER_TIMEOUT', 10),
        'glpk_binary' => env('BOX_DISTRIBUTION_GLPK_BINARY', 'glpsol'),
        'work_dir' => storage_path('app/distribution-solver'),
        'fallback_driver' => env('BOX_DISTRIBUTION_SOLVER_FALLBACK', 'php'),
    ],

    // Convenções oficiais de nomes de models e tabelas do módulo.
    'entities' => [
        'employee' => [
            'model' => 'App\\Models\\Employee',
            'table' => 'employees',
        ],
        'employee_incompatibility' => [
            'model' => 'App\\Models\\EmployeeIncompatibility',
            'table' => 'employee_incompatibilities',
        ],
        'distribution_run' => [
            'model' => 'App\\Models\\DistributionRun',
            'table' => 'distribution_runs',
        ],
        'distribution_assignment' => [
            'model' => 'App\\Models\\DistributionAssignment',
            'table' => 'distribution_assignments',
        ],
        'distribution_setting' => [
            'model' => 'App\\Models\\DistributionSetting',
            'table' => 'distribution_settings',
        ],
    ],

    // Valores persistíveis do status de uma execução de distribuição.
    'statuses' => [
        'success' => DistributionRunStatus::Success->value,
        'failed' => DistributionRunStatus::Failed->value,
    ],
];
