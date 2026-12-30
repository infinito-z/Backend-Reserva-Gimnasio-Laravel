<?php

declare(strict_types=1);

namespace App\Filament\Gym\Resources\Bookings;

use App\Actions\CancelBooking;
use App\Actions\FindAvailableSpaces;
use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Filament\RunsBusinessActions;
use App\Models\Booking;
use App\Models\GymMember;
use App\Models\Space;
use App\Support\CurrentGym;
use BackedEnum;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BookingResource extends Resource
{
    use RunsBusinessActions;

    /** Duración en minutos, dentro de los límites que acepta la API: de 30 minutos a 8 horas. */
    private const DURATIONS = [
        30 => '30 minutos', 60 => '1 hora', 90 => '1 hora y media', 120 => '2 horas',
        180 => '3 horas', 240 => '4 horas', 360 => '6 horas', 480 => '8 horas',
    ];

    protected static ?string $model = Booking::class;

    // El filtro por gimnasio ya lo aplica BelongsToGym.
    protected static bool $isScopedToTenant = false;

    protected static ?string $modelLabel = 'reserva';

    protected static ?string $pluralModelLabel = 'reservas';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $navigationLabel = 'Reservas';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('user_id')
                ->label('Persona')
                ->required()
                ->searchable()
                ->searchPrompt('Escribe un nombre o correo')
                ->getSearchResultsUsing(fn (string $search): array => self::searchMembers($search))
                ->getOptionLabelUsing(fn (string $value): ?string => GymMember::active()->with('user')->firstWhere('user_id', $value)?->user->name)
                ->columnSpanFull(),
            DateTimePicker::make('starts_at')
                ->label('Inicio')
                ->required()
                ->seconds(false)
                ->timezone(self::timezone())
                ->live(onBlur: true)
                ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                    if (self::parse($value)?->isFuture() !== true) {
                        $fail('La fecha de inicio debe ser en el futuro');
                    }
                }),
            Select::make('minutes')
                ->label('Duración')
                ->required()
                ->options(self::DURATIONS)
                ->default(60)
                ->selectablePlaceholder(false)
                ->live(),
            Select::make('space_id')
                ->label('Espacio disponible')
                ->required()
                ->options(fn (Get $get): array => self::availableSpaces($get('starts_at'), (int) $get('minutes')))
                ->placeholder(fn (Get $get): string => $get('starts_at') ? 'Elige un espacio' : 'Primero elige el inicio')
                ->noOptionsMessage('No hay espacios disponibles en ese horario')
                ->native(false)
                ->columnSpanFull(),
            Textarea::make('notes')->label('Notas')->maxLength(500)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'space']))
            ->defaultSort('starts_at')
            ->columns([
                TextColumn::make('starts_at')->label('Inicio')->dateTime('d/m/Y H:i')->timezone(self::timezone())->sortable(),
                TextColumn::make('ends_at')->label('Fin')->dateTime('H:i')->timezone(self::timezone()),
                TextColumn::make('user.name')->label('Persona')->searchable(),
                TextColumn::make('space.name')->label('Espacio')->searchable(),
                TextColumn::make('status')->label('Estado')->badge(),
                TextColumn::make('notes')->label('Notas')->limit(40)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('upcoming')->label('Solo próximas')->default()
                    ->query(fn (Builder $query) => $query->where('ends_at', '>', now())),
                SelectFilter::make('status')->label('Estado')->options(BookingStatus::class),
                SelectFilter::make('space_id')->label('Espacio')
                    ->options(fn (): array => Space::orderBy('name')->pluck('name', 'id')->all()),
            ])
            ->recordActions([
                Action::make('cancel')
                    ->label('Cancelar')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->authorize('cancel')
                    ->visible(fn (Booking $record): bool => in_array($record->status, BookingStatus::occupying(), true))
                    ->requiresConfirmation()
                    ->modalHeading('Cancelar reserva')
                    ->modalDescription('El espacio quedará libre. No se puede deshacer.')
                    ->modalSubmitActionLabel('Sí, cancelar')
                    ->modalCancelActionLabel('Volver')
                    ->successNotificationTitle('Reserva cancelada')
                    ->action(function (Action $action, Booking $record, CancelBooking $cancelBooking): void {
                        self::attempt(fn () => $cancelBooking->handle($record));
                        $action->success();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageBookings::route('/')];
    }

    public static function timezone(): string
    {
        return app(CurrentGym::class)->get()->timezone;
    }

    /** @return array<string, string> */
    private static function searchMembers(string $search): array
    {
        return GymMember::active()
            ->with('user')
            ->whereHas('user', fn (Builder $query) => $query->whereAny(['name', 'email'], 'like', "%{$search}%"))
            ->limit(20)
            ->get()
            ->mapWithKeys(fn (GymMember $member): array => [$member->user_id => "{$member->user->name} ({$member->user->email})"])
            ->all();
    }

    /** @return array<string, string> */
    private static function availableSpaces(mixed $startsAt, int $minutes): array
    {
        $startsAt = self::parse($startsAt);

        if ($startsAt === null || ! array_key_exists($minutes, self::DURATIONS)) {
            return [];
        }

        try {
            return app(FindAvailableSpaces::class)
                ->handle($startsAt, $startsAt->addMinutes($minutes))
                ->mapWithKeys(fn (Space $space): array => [$space->id => "{$space->name} ({$space->capacity} personas)"])
                ->all();
        } catch (BusinessRuleException) {
            return [];
        }
    }

    /** El formulario trabaja con la hora del gimnasio; el resto del sistema, con UTC. */
    private static function parse(mixed $value): ?CarbonImmutable
    {
        return is_string($value) && strtotime($value) !== false
            ? CarbonImmutable::parse($value, self::timezone())->utc()
            : null;
    }
}
