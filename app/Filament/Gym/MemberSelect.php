<?php

declare(strict_types=1);

namespace App\Filament\Gym;

use App\Models\GymMember;
use Filament\Forms\Components\Select;
use Illuminate\Database\Eloquent\Builder;

/** Campos para elegir a una persona activa del gimnasio. Guardan su id de usuario. */
class MemberSelect
{
    public static function make(string $name): Select
    {
        return Select::make($name)
            ->label('Persona')
            ->required()
            ->searchable()
            ->searchPrompt('Escribe un nombre o correo')
            ->getSearchResultsUsing(fn (string $search): array => self::search($search))
            ->getOptionLabelUsing(fn (string $value): ?string => GymMember::active()->with('user')->firstWhere('user_id', $value)?->user->name);
    }

    public static function instructor(): Select
    {
        return Select::make('instructor_id')
            ->label('Instructor')
            ->required()
            ->options(fn (): array => GymMember::active()->staff()->with('user')->get()
                ->sortBy('user.name')
                ->mapWithKeys(fn (GymMember $member): array => [$member->user_id => "{$member->user->name} ({$member->role->getLabel()})"])
                ->all());
    }

    /** @return array<string, string> */
    private static function search(string $search): array
    {
        return GymMember::active()
            ->with('user')
            ->whereHas('user', fn (Builder $query) => $query->whereAny(['name', 'email'], 'like', "%{$search}%"))
            ->limit(20)
            ->get()
            ->mapWithKeys(fn (GymMember $member): array => [$member->user_id => "{$member->user->name} ({$member->user->email})"])
            ->all();
    }
}
