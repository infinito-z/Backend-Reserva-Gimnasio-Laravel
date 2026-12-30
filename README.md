# Reserva Gimnasio: backend

API REST para gestionar los espacios y las reservas de varios gimnasios, cada uno con sus datos separados. Reemplaza al [backend en .NET](https://github.com/Sistema-Reserva-Gimnasio/Backend-Reserva-Gimnasio) y la consume el [frontend en Vue](https://github.com/infinito-z/Frontend-Reserva-Gimnasio).

## Estado

- [x] Base del proyecto, `/health`, CORS y CI
- [x] Espacios
- [x] Reservas
- [x] Contrato verificado contra la API .NET
- [x] Datos separados por gimnasio
- [ ] Autenticación

> La API todavía no tiene autenticación. No la publiques en internet.

## Requisitos

- PHP 8.3 o superior con `pdo_mysql`
- Composer
- Docker, para MySQL 8.4

## Instalación

```bash
composer setup
php artisan serve
```

`composer setup` instala dependencias, crea `.env`, levanta MySQL y ejecuta las migraciones. La API queda en `http://localhost:8000`.

MySQL usa el puerto **3307** para no chocar con una instalación local. Se cambia con `DB_PORT` en `.env`.

## Conectar el frontend

En el `.env.local` del frontend:

```bash
VITE_API_BASE_URL=http://localhost:8000/api
```

Si el frontend no corre en `http://localhost:5173`, agrega su origen a `CORS_ALLOWED_ORIGINS`.

## Endpoints

Con la API en marcha, la documentación interactiva está en `http://localhost:8000/docs/index.html`. La especificación OpenAPI es [`public/docs/openapi.json`](public/docs/openapi.json).

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/health` | Estado de la API |
| GET | `/api/gyms/{gym}` | Datos públicos de un gimnasio |
| GET | `/api/gyms/{gym}/spaces` | Listar espacios activos |
| GET | `/api/gyms/{gym}/spaces/{id}` | Consultar un espacio |
| GET | `/api/gyms/{gym}/spaces/available?startDateTime=...&endDateTime=...&type=...` | Espacios libres en un período; `type` es opcional |
| POST | `/api/gyms/{gym}/spaces` | Crear un espacio |
| DELETE | `/api/gyms/{gym}/spaces/{id}` | Desactivar un espacio |
| POST | `/api/gyms/{gym}/bookings` | Crear una reserva |
| GET | `/api/gyms/{gym}/bookings/{id}` | Consultar una reserva |
| GET | `/api/gyms/{gym}/bookings/user/{userId}` | Reservas de un usuario |
| DELETE | `/api/gyms/{gym}/bookings/{id}` | Cancelar una reserva |

## Comandos

| Comando | Qué hace |
|---|---|
| `php artisan gym:create "Mi Gimnasio"` | Da de alta un gimnasio; admite `--slug` y `--timezone` |
| `composer test` | Ejecuta las pruebas en la base `gimnasio_test`; requiere MySQL en marcha |
| `composer lint` | Revisa el formato con Pint |
| `composer format` | Corrige el formato |
| `composer analyse` | Análisis estático con PHPStan |

## Varios gimnasios

Cada gimnasio se identifica en la URL: `/api/gyms/gimnasio-central/spaces`. Sus datos se separan en dos niveles:

- **Aplicación:** los modelos con `BelongsToGym` solo leen y crean datos del gimnasio actual (`CurrentGym`). Si no hay uno definido, fallan.
- **Base de datos:** las claves foráneas incluyen `gym_id`, así que una reserva no puede apuntar a un espacio de otro gimnasio.

Toda tabla nueva con datos de un gimnasio debe seguir ambas reglas. En comandos y tareas en segundo plano, usa `CurrentGym::run()`.

## Convenciones de la API

- Fechas en UTC, en formato ISO 8601 con `Z`.
- Propiedades en camelCase e identificadores UUID.
- Errores de validación: `400` con `{"errors": [{"field": "Name", "message": "..."}]}`.
- Reglas de negocio incumplidas: `400` con `{"message": "..."}`.
