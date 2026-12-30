<?php

declare(strict_types=1);

namespace App\Filament\Gym;

use App\Actions\RegisterMembership;
use App\Enums\PaymentMethod;
use App\Filament\RunsBusinessActions;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

/** Formulario de cobro en recepción, para una membresía nueva o una renovación. */
class RegisterMembershipAction
{
    use RunsBusinessActions;

    public static function make(string $name = 'registerMembership'): Action
    {
        return Action::make($name)
            ->label('Registrar pago')
            ->icon(Heroicon::OutlinedBanknotes)
            ->authorize(fn (): bool => Gate::allows('create', Membership::class))
            ->modalHeading('Registrar pago')
            ->modalSubmitActionLabel('Registrar')
            ->schema([
                MemberSelect::make('user_id'),
                Select::make('membership_plan_id')
                    ->label('Plan')
                    ->required()
                    ->options(fn (): array => MembershipPlan::active()->orderBy('price_cents')->get()
                        ->mapWithKeys(fn (MembershipPlan $plan): array => [$plan->id => "{$plan->name} · ".Money::format($plan->price_cents)." · {$plan->durationLabel()}"])
                        ->all())
                    ->noOptionsMessage('Primero crea un plan'),
                Select::make('method')
                    ->label('Medio de pago')
                    ->required()
                    ->options(PaymentMethod::class)
                    ->default(PaymentMethod::Cash)
                    ->selectablePlaceholder(false)
                    ->live(),
                TextInput::make('operation_number')
                    ->label('Número de operación')
                    ->required()
                    ->maxLength(50)
                    ->visible(fn (Get $get): bool => self::method($get('method'))?->hasOperationNumber() === true),
                DatePicker::make('starts_on')
                    ->label('Inicio')
                    ->helperText('Vacío: hoy, o al terminar la membresía que ya tiene.'),
            ])
            ->action(function (array $data, RegisterMembership $registerMembership): void {
                $membership = self::attempt(fn (): Membership => $registerMembership->handle(
                    userId: $data['user_id'],
                    planId: $data['membership_plan_id'],
                    method: $data['method'],
                    operationNumber: $data['operation_number'] ?? null,
                    startsOn: filled($data['starts_on'] ?? null) ? CarbonImmutable::parse($data['starts_on'])->toDateString() : null,
                ));

                Notification::make()->success()->title('Pago registrado')
                    ->body('Del '.self::date($membership->starts_on).' al '.self::date($membership->ends_on))
                    ->send();
            });
    }

    public static function date(string $date): string
    {
        return CarbonImmutable::parse($date)->format('d/m/Y');
    }

    private static function method(mixed $state): ?PaymentMethod
    {
        return $state instanceof PaymentMethod ? $state : PaymentMethod::tryFrom((string) $state);
    }
}
