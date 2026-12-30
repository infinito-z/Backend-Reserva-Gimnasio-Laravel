<?php

declare(strict_types=1);

namespace App\Filament\Gym\Resources\Activities;

use App\Models\Activity;
use App\Support\CurrentGym;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Solo lectura. */
class ActivityResource extends Resource
{
    private const SUBJECTS = [
        'Booking' => 'Reserva', 'Enrollment' => 'Inscripción', 'ClassSession' => 'Clase', 'ClassSchedule' => 'Horario semanal',
        'ClassType' => 'Tipo de clase', 'Space' => 'Espacio', 'GymMember' => 'Persona', 'Invitation' => 'Invitación', 'Gym' => 'Gimnasio',
        'Membership' => 'Membresía', 'MembershipFreeze' => 'Congelamiento', 'MembershipPlan' => 'Plan',
    ];

    protected static ?string $model = Activity::class;

    protected static bool $isScopedToTenant = false;

    protected static ?string $slug = 'registro';

    protected static ?string $modelLabel = 'registro';

    protected static ?string $pluralModelLabel = 'registro de actividad';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $navigationLabel = 'Registro';

    protected static ?int $navigationSort = 10;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->defaultSort(fn (Builder $query) => $query->orderByDesc('created_at')->orderByDesc('id'))
            ->columns([
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i')
                    ->timezone(app(CurrentGym::class)->get()->timezone),
                TextColumn::make('user.name')->label('Quién')->placeholder('Sistema')->searchable(),
                TextColumn::make('event')->label('Acción')->getStateUsing(fn (Activity $record): string => $record->summary()),
                TextColumn::make('subject_type')->label('Sobre')->formatStateUsing(fn (string $state): string => self::SUBJECTS[$state] ?? $state),
                TextColumn::make('subject_label')->label('Detalle')->searchable()->wrap()
                    ->description(fn (Activity $record): ?string => $record->detail()),
            ])
            ->filters([SelectFilter::make('subject_type')->label('Sobre')->options(self::SUBJECTS)]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageActivities::route('/')];
    }
}
