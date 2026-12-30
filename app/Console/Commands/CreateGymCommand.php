<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Gym;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

#[Signature('gym:create {name : Nombre del gimnasio} {--slug= : Identificador para la URL; por defecto, según el nombre} {--timezone=America/Lima : Zona horaria IANA}')]
#[Description('Da de alta un gimnasio en la plataforma')]
class CreateGymCommand extends Command
{
    public function handle(): int
    {
        $name = trim((string) $this->argument('name'));

        $validator = Validator::make([
            'name' => $name,
            'slug' => $this->option('slug') ?? Str::slug($name),
            'timezone' => $this->option('timezone'),
        ], [
            'name' => ['required', 'max:100'],
            'slug' => ['required', 'max:60', 'regex:/^'.Gym::SLUG_PATTERN.'$/D', 'unique:gyms'],
            'timezone' => ['required', 'timezone'],
        ], [
            'name.required' => 'El nombre es requerido.',
            'name.max' => 'El nombre no puede exceder 100 caracteres.',
            'slug.required' => 'No se pudo generar el identificador; indícalo con --slug.',
            'slug.max' => 'El identificador no puede exceder 60 caracteres; indica uno más corto con --slug.',
            'slug.regex' => 'El identificador solo admite minúsculas, números y guiones.',
            'slug.unique' => 'Ya existe un gimnasio con ese identificador; indica otro con --slug.',
            'timezone.*' => 'La zona horaria no es válida.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $gym = Gym::create($validator->validated());

        $this->info("Gimnasio creado: {$gym->name} ({$gym->slug})");

        $this->line("Invita a su administrador: php artisan gym:invite {$gym->slug} correo@ejemplo.com");

        return self::SUCCESS;
    }
}
