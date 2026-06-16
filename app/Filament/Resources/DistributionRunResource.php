<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DistributionRunResource\Pages\ListDistributionRuns;
use App\Filament\Resources\DistributionRunResource\Pages\ViewDistributionRun;
use App\Models\DistributionRun;
use BackedEnum;
use Filament\Actions;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use UnitEnum;

class DistributionRunResource extends Resource
{
    protected static ?string $model = DistributionRun::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?string $navigationLabel = 'Distribuições';

    protected static ?string $modelLabel = 'Distribuição';

    protected static ?string $pluralModelLabel = 'Histórico de Distribuições';

    protected static string|UnitEnum|null $navigationGroup = 'Alocação de Equipes';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'success' => 'success',
                        'danger' => 'failed',
                    ])
                    ->formatStateUsing(fn (string $state): string => $state === 'success' ? 'Sucesso' : 'Falha')
                    ->sortable(),

                Tables\Columns\TextColumn::make('executed_at')
                    ->label('Execução')
                    ->state(fn (DistributionRun $record): HtmlString => new HtmlString(
                        '<strong>'.e($record->executed_at?->format('d/m/Y H:i') ?? 'Sem data').'</strong>'
                    ))
                    ->description(fn (DistributionRun $record): HtmlString => new HtmlString(
                        '<strong>Mensagem:</strong> '.e(filled($record->message) ? $record->message : 'Nao informado')
                    ))
                    ->html()
                    ->wrap()
                    ->extraAttributes([
                        'class' => 'max-w-xs whitespace-normal break-words',
                    ])
                    ->sortable(),

                Tables\Columns\TextColumn::make('total_employees')
                    ->label('Resultado')
                    ->state(fn (DistributionRun $record): HtmlString => new HtmlString(
                        '<strong>'.e($record->total_employees).' colaboradores</strong>'
                    ))
                    ->description(fn (DistributionRun $record): HtmlString => new HtmlString(
                        '<strong>Produtividade:</strong><br> '.e($record->total_productivity).' total <br> '.e(number_format((float) $record->average_productivity, 2, ',', '.')).' média/box'
                    ))
                    ->html()
                    ->wrap()
                    ->extraAttributes([
                        'class' => 'max-w-48 whitespace-normal break-words',
                    ])
                    ->sortable(),

                Tables\Columns\TextColumn::make('productivity_difference')
                    ->label('Equilíbrio')
                    ->state(fn (DistributionRun $record): HtmlString => new HtmlString(
                        '<strong>Diferença: '.e($record->productivity_difference).'</strong>'
                    ))
                    ->description(fn (DistributionRun $record): HtmlString => new HtmlString(
                        '<strong>Boxes:</strong> maior '.e($record->max_box_productivity).', menor '.e($record->min_box_productivity).' <br> <strong>Tentativas:</strong> '.e($record->attempts_used)
                    ))
                    ->html()
                    ->wrap()
                    ->extraAttributes([
                        'class' => 'max-w-56 whitespace-normal break-words',
                    ])
                    ->sortable(),

                Tables\Columns\TextColumn::make('solver_driver')
                    ->label('Solver')
                    ->visible(fn (): bool => auth()->user()?->hasManagementAccess() ?? false)
                    ->state(fn (DistributionRun $record): HtmlString => new HtmlString(
                        '<strong>'.e(strtoupper((string) ($record->solver_driver ?: 'php'))).'</strong>'
                    ))
                    ->description(fn (DistributionRun $record): HtmlString => new HtmlString(
                        '<strong>Modo:</strong> '.e($record->distribution_mode === 'automatic' ? 'automatico' : 'manual')
                        .' <br> <strong>Status:</strong> '.e($record->solver_status ?: 'n/a')
                        .' <br> <strong>Candidatos:</strong> '.e((int) $record->candidate_groups_tested)
                        .' <br> <strong>Tempo:</strong> '.e($record->execution_duration_ms !== null ? number_format((int) $record->execution_duration_ms / 1000, 2, ',', '.').'s' : 'n/a')
                    ))
                    ->html()
                    ->wrap()
                    ->toggleable()
                    ->extraAttributes([
                        'class' => 'max-w-48 whitespace-normal break-words',
                    ]),
            ])
            ->actions([
                Actions\ActionGroup::make([
                    Actions\ViewAction::make(),
                    Actions\DeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('executed_at', 'desc');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->can('delete', $record) ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('deleteAny', DistributionRun::class) ?? false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDistributionRuns::route('/'),
            'view' => ViewDistributionRun::route('/{record}'),
        ];
    }
}
