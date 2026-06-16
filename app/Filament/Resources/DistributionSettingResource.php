<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DistributionSettingResource\Pages\CreateDistributionSetting;
use App\Filament\Resources\DistributionSettingResource\Pages\EditDistributionSetting;
use App\Filament\Resources\DistributionSettingResource\Pages\ListDistributionSettings;
use App\Filament\Resources\DistributionSettingResource\Pages\ViewDistributionSetting;
use App\Models\DistributionSetting;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Resource do Filament responsável pela configuração dos parâmetros da distribuição automática.
 */
class DistributionSettingResource extends Resource
{
    protected static ?string $model = DistributionSetting::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Configurações';

    protected static ?string $modelLabel = 'Configuração';

    protected static ?string $pluralModelLabel = 'Configurações';

    protected static string|UnitEnum|null $navigationGroup = 'Alocação de Equipes';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Parâmetros da distribuição')
                ->schema([
                    Forms\Components\TextInput::make('total_boxes')
                        ->label('Quantidade de boxes')
                        ->numeric()
                        ->minValue(1)
                        ->required(),

                    Forms\Components\TextInput::make('box_capacity')
                        ->label('Capacidade por box')
                        ->numeric()
                        ->minValue(1)
                        ->required(),

                    Forms\Components\TextInput::make('max_attempts')
                        ->label('Máximo de tentativas')
                        ->numeric()
                        ->minValue(1)
                        ->required(),

                    Forms\Components\Toggle::make('is_active')
                        ->label('Configuração ativa')
                        ->default(true)
                        ->inline(false),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('total_boxes')
                    ->label('Boxes')
                    ->sortable(),

                Tables\Columns\TextColumn::make('box_capacity')
                    ->label('Capacidade')
                    ->sortable(),

                Tables\Columns\TextColumn::make('max_attempts')
                    ->label('Tentativas')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Ativa')
                    ->boolean(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criada em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->actions([
                Actions\ActionGroup::make([
                    Actions\ViewAction::make(),
                    Actions\EditAction::make(),
                    Actions\DeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDistributionSettings::route('/'),
            'create' => CreateDistributionSetting::route('/create'),
            'view' => ViewDistributionSetting::route('/{record}'),
            'edit' => EditDistributionSetting::route('/{record}/edit'),
        ];
    }
}
