<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EmployeeIncompatibilityResource\Pages;
use App\Models\EmployeeIncompatibility;
use App\Rules\NotSameEmployee;
use App\Rules\UniqueIncompatibilityPair;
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
 * Resource do Filament responsável pelo cadastro de incompatibilidades entre colaboradores.
 */
class EmployeeIncompatibilityResource extends Resource
{
    protected static ?string $model = EmployeeIncompatibility::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-no-symbol';

    protected static ?string $navigationLabel = 'Incompatibilidades';

    protected static ?string $modelLabel = 'Incompatibilidade';

    protected static ?string $pluralModelLabel = 'Incompatibilidades';

    protected static string|UnitEnum|null $navigationGroup = 'Alocação de Equipes';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Configuração da incompatibilidade')
                ->schema([
                    Forms\Components\Select::make('employee_id')
                        ->label('Colaborador A')
                        ->relationship('employee', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),

                    Forms\Components\Select::make('incompatible_employee_id')
                        ->label('Colaborador B')
                        ->relationship('incompatibleEmployee', 'name')
                        ->searchable()
                        ->preload()
                        ->required()
                        ->rules([
                            new NotSameEmployee('employee_id'),
                            fn (?EmployeeIncompatibility $record): UniqueIncompatibilityPair => new UniqueIncompatibilityPair(ignoreId: $record?->id),
                        ]),

                    Forms\Components\Toggle::make('is_mandatory')
                        ->label('Obrigatória')
                        ->default(true)
                        ->inline(false),

                    Forms\Components\Textarea::make('reason')
                        ->label('Motivo')
                        ->rows(3)
                        ->columnSpanFull(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('incompatible_pair')
                    ->label('Incompatíveis')
                    ->state(fn (EmployeeIncompatibility $record): HtmlString => new HtmlString(
                        '<strong class="text-amber-600">'.e($record->employee?->name).' x '.e($record->incompatibleEmployee?->name).'</strong>'
                    ))
                    ->description(fn (EmployeeIncompatibility $record): HtmlString => new HtmlString(
                        '<strong>Motivo:</strong> '.e(filled($record->reason) ? $record->reason : 'Não informado')
                    ))
                    ->html()
                    ->searchable(query: function ($query, string $search) {
                        return $query->whereHas('employee', fn ($query) => $query->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('incompatibleEmployee', fn ($query) => $query->where('name', 'like', "%{$search}%"))
                            ->orWhere('reason', 'like', "%{$search}%");
                    }),

                Tables\Columns\IconColumn::make('is_mandatory')
                    ->label('Obrigatória')
                    ->boolean(),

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
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEmployeeIncompatibilities::route('/'),
            'create' => Pages\CreateEmployeeIncompatibility::route('/create'),
            'view' => Pages\ViewEmployeeIncompatibility::route('/{record}'),
            'edit' => Pages\EditEmployeeIncompatibility::route('/{record}/edit'),
        ];
    }
}
