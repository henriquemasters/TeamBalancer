<?php

namespace App\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;
use Throwable;

class SyncShieldPermissions extends Page
{
    use HasPageShield;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-path';

    protected static string|\UnitEnum|null $navigationGroup = 'Administração';

    protected static ?string $navigationLabel = 'Sincronizar Permissões';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'shield/sync-permissions';

    protected static ?string $title = 'Sincronizar Permissões';

    protected string $view = 'filament.pages.sync-shield-permissions';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync')
                ->label('Sincronizar')
                ->icon('heroicon-o-arrow-path')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Sincronizar permissões')
                ->modalDescription('Executar shield:generate para atualizar permissões e policies do painel admin.')
                ->action(fn () => $this->syncPermissions()),
        ];
    }

    public function syncPermissions(): void
    {
        try {
            $exitCode = Artisan::call('shield:generate', [
                '--all' => true,
                '--panel' => 'admin',
                '--ignore-existing-policies' => true,
                '--no-interaction' => true,
            ]);
        } catch (Throwable $exception) {
            report($exception);

            Notification::make()
                ->title('Falha ao sincronizar permissões')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        if ($exitCode !== 0) {
            Notification::make()
                ->title('Sincronização não concluída')
                ->body(trim(Artisan::output()) ?: 'O comando retornou código '.$exitCode.'.')
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title('Permissões sincronizadas')
            ->body($this->formatCommandOutput(Artisan::output()))
            ->success()
            ->send();
    }

    private function formatCommandOutput(string $output): string
    {
        preg_match('/# Policies generated\s+\.*\s+(\d+)/', $output, $policies);
        preg_match('/# Permissions generated\s+\.*\s+(\d+)/', $output, $permissions);
        preg_match('/# Entities \(Resources, Pages, Widgets\) processed\s+\.*\s+(\d+)/', $output, $entities);

        if ($policies || $permissions || $entities) {
            return collect([
                isset($permissions[1]) ? "{$permissions[1]} permissões geradas ou atualizadas<br>" : null,
                isset($policies[1]) ? "{$policies[1]} policies verificadas<br>" : null,
                isset($entities[1]) ? "{$entities[1]} entidades processadas" : null,
            ])
                ->filter()
                ->implode("\n");
        }

        return 'Permissões e policies do painel admin foram verificadas.';
    }
}
