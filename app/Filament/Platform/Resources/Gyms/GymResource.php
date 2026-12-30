<?php

declare(strict_types=1);

namespace App\Filament\Platform\Resources\Gyms;

use App\Actions\InviteStaff;
use App\Enums\GymRole;
use App\Filament\InviteStaffAction;
use App\Models\Gym;
use App\Support\CurrentGym;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class GymResource extends Resource
{
    protected static ?string $model = Gym::class;

    protected static ?string $slug = 'gimnasios';

    protected static ?string $modelLabel = 'gimnasio';

    protected static ?string $pluralModelLabel = 'gimnasios';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $navigationLabel = 'Gimnasios';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label('Nombre')->required()->maxLength(100),
            TextInput::make('slug')
                ->label('Identificador')
                ->helperText('Aparece en la dirección del gimnasio. No se puede cambiar después: los enlaces dejarían de funcionar.')
                ->required()
                ->maxLength(60)
                ->regex('/^'.Gym::SLUG_PATTERN.'$/D')
                ->unique()
                ->validationMessages(['regex' => 'Solo admite minúsculas, números y guiones.'])
                ->visibleOn('create'),
            Select::make('timezone')
                ->label('Zona horaria')
                ->options(array_combine(timezone_identifiers_list(), timezone_identifiers_list()))
                ->default('America/Lima')
                ->searchable()
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
                TextColumn::make('slug')->label('Identificador')->searchable(),
                TextColumn::make('members_count')->label('Personas')->counts('members')->sortable(),
                TextColumn::make('created_at')->label('Alta')->date('d/m/Y')
                    ->timezone(fn (Gym $record): string => $record->timezone)
                    ->sortable(),
                IconColumn::make('is_active')->label('Activo')->boolean(),
            ])
            ->filters([TernaryFilter::make('is_active')->label('Activos')])
            ->recordActions([
                InviteStaffAction::make()
                    ->authorize('update')
                    ->visible(fn (Gym $record): bool => $record->is_active)
                    ->action(function (Action $action, Gym $record, array $data, CurrentGym $currentGym, InviteStaff $inviteStaff): void {
                        $currentGym->run($record, fn () => $inviteStaff->handle($data['email'], GymRole::from($data['role'])));
                        $action->success();
                    }),
                EditAction::make(),
                Action::make('suspend')
                    ->label('Suspender')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->authorize('update')
                    ->visible(fn (Gym $record): bool => $record->is_active)
                    ->requiresConfirmation()
                    ->modalHeading(fn (Gym $record): string => "Suspender {$record->name}")
                    ->modalDescription('Nadie podrá entrar a este gimnasio ni reservar, tampoco su personal. Sus datos se conservan.')
                    ->successNotificationTitle('Gimnasio suspendido')
                    ->action(function (Action $action, Gym $record): void {
                        $record->forceFill(['is_active' => false])->save();
                        $action->success();
                    }),
                Action::make('reactivate')
                    ->label('Reactivar')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->authorize('update')
                    ->visible(fn (Gym $record): bool => ! $record->is_active)
                    ->successNotificationTitle('Gimnasio reactivado')
                    ->action(function (Action $action, Gym $record): void {
                        $record->forceFill(['is_active' => true])->save();
                        $action->success();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageGyms::route('/')];
    }
}
