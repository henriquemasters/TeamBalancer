<?php

namespace App\Filament\Resources\DistributionRunResource\Pages;

use App\Filament\Resources\DistributionRunResource;
use App\Models\DistributionSetting;
use App\Models\Employee;
use App\Services\BoxDistributionService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Página de listagem do histórico de execuções de distribuição no Filament.
 */
class ListDistributionRuns extends ListRecords
{
    protected static string $resource = DistributionRunResource::class;

    /**
     * Define as ações exibidas no cabeçalho da listagem.
     */
    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('distribution_rules_help')
                ->label('Como funciona')
                ->icon('heroicon-o-question-mark-circle')
                ->color('gray')
                ->modalHeading('Regra da distribuição')
                ->modalWidth('2xl')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Fechar')
                ->modalContent(view('filament.resources.distribution-run-resource.modals.distribution-rules-help')),

            Actions\Action::make('execute_distribution')
                ->label('Executar Distribuição')
                ->icon('heroicon-o-play')
                ->color('success')
                ->modalHeading('Selecionar participantes')
                ->modalDescription(fn (): string => sprintf(
                    'Escolha os colaboradores que participarão desta execução. A configuração atual permite até %d participantes.',
                    DistributionSetting::current()->totalCapacity(),
                ))
                ->modalSubmitActionLabel('Executar distribuição')
                ->schema([
                    Forms\Components\Radio::make('selection_mode')
                        ->label('Modo de seleção')
                        ->options([
                            'manual' => 'Selecionar manualmente',
                            'automatic' => 'Escolher automaticamente',
                        ])
                        ->default('manual')
                        ->required()
                        ->live()
                        ->helperText('No modo automático, o sistema escolhe os participantes dentro do limite configurado.'),
                    Forms\Components\Placeholder::make('automatic_selection_rule')
                        ->label('Regra da escolha automática')
                        ->content('O sistema escolhe os participantes tentando manter os boxes equilibrados. Quando houver mais de uma boa opção, ele dá preferência a quem participou menos nas últimas distribuições, para melhorar a rotatividade. Colaboradores incompatíveis não ficam no mesmo box, e o limite de vagas configurado é sempre respeitado.')
                        ->visible(fn (Get $get): bool => $get('selection_mode') === 'automatic'),
                    Forms\Components\Select::make('employee_ids')
                        ->label('Participantes')
                        ->multiple()
                        ->options(fn (): array => Employee::query()
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->preload()
                        ->required(fn (Get $get): bool => $get('selection_mode') !== 'automatic')
                        ->minItems(fn (Get $get): int => $get('selection_mode') === 'automatic' ? 0 : 1)
                        ->maxItems(fn (): int => DistributionSetting::current()->totalCapacity())
                        ->visible(fn (Get $get): bool => $get('selection_mode') !== 'automatic')
                        ->helperText(fn (): string => sprintf(
                            'Selecione de 1 até %d colaboradores. Cadastros excedentes continuam disponíveis para outras execuções.',
                            DistributionSetting::current()->totalCapacity(),
                        )),
                ])
                ->action(function (array $data): void {
                    $service = app(BoxDistributionService::class);
                    $result = ($data['selection_mode'] ?? 'manual') === 'automatic'
                        ? $service->executeAutomatically()
                        : $service->execute(array_map('intval', $data['employee_ids'] ?? []));

                    $notification = Notification::make()->title($result->message);

                    if ($result->success) {
                        $notification->success();
                    } else {
                        $notification->danger();
                    }

                    $notification->send();

                    if ($result->distributionRunId !== null) {
                        $this->redirect(DistributionRunResource::getUrl('view', ['record' => $result->distributionRunId]));
                    }
                }),
        ];
    }
}
