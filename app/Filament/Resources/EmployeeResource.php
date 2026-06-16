<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EmployeeResource\Pages;
use App\Models\Employee;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use UnitEnum;

/**
 * Resource do Filament responsável pelo cadastro e manutenção de colaboradores.
 */
class EmployeeResource extends Resource
{
    protected static ?string $model = Employee::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationLabel = 'Colaboradores';

    protected static ?string $modelLabel = 'Colaborador';

    protected static ?string $pluralModelLabel = 'Colaboradores';

    protected static string|UnitEnum|null $navigationGroup = 'Alocação de Equipes';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Dados do colaborador')
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->label('Nome')
                        ->required()
                        ->maxLength(255),

                    Forms\Components\Select::make('productivity_level')
                        ->label('Nível de produtividade')
                        ->options(Employee::productivityLevelOptions())
                        ->native(false)
                        ->required(),

                    Forms\Components\Textarea::make('notes')
                        ->label('Observações')
                        ->rows(4)
                        ->columnSpanFull(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nome')
                    ->state(fn (Employee $record): HtmlString => new HtmlString(
                        '<strong class="text-amber-600">'.e($record->name).'</strong>'
                    ))
                    ->description(fn (Employee $record): HtmlString => new HtmlString(
                        '<strong>Observações:</strong> '.e(filled($record->notes) ? $record->notes : 'Não informado')
                    ))
                    ->html()
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('productivity_level')
                    ->label('Produtividade')
                    ->badge()
                    ->color(fn (?int $state): string => Employee::productivityLevelColor($state))
                    ->formatStateUsing(fn (?int $state): ?string => Employee::productivityLevelLabel($state))
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Cadastrado em')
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
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEmployees::route('/'),
            'create' => Pages\CreateEmployee::route('/create'),
            'view' => Pages\ViewEmployee::route('/{record}'),
            'edit' => Pages\EditEmployee::route('/{record}/edit'),
        ];
    }
}
