# Reserva Gimnasio: backend

API REST para gestionar los espacios y las reservas de un gimnasio. Reemplaza al [backend en .NET](https://github.com/Sistema-Reserva-Gimnasio/Backend-Reserva-Gimnasio) y la consume el [frontend en Vue](https://github.com/Sistema-Reserva-Gimnasio/Frontend-Reserva-Gimnasio).

## Estado

- [x] Base del proyecto, `/health`, CORS y CI
- [x] Espacios
- [x] Reservas
- [x] Contrato verificado contra la API .NET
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
| GET | `/api/spaces` | Listar espacios activos |
| GET | `/api/spaces/{id}` | Consultar un espacio |
| GET | `/api/spaces/available?startDateTime=...&endDateTime=...&type=...` | Espacios libres en un período; `type` es opcional |
| POST | `/api/spaces` | Crear un espacio |
| DELETE | `/api/spaces/{id}` | Desactivar un espacio |
| POST | `/api/bookings` | Crear una reserva |
| GET | `/api/bookings/{id}` | Consultar una reserva |
| GET | `/api/bookings/user/{userId}` | Reservas de un usuario |
| DELETE | `/api/bookings/{id}` | Cancelar una reserva |

## Comandos

| Comando | Qué hace |
|---|---|
| `composer test` | Ejecuta las pruebas en la base `gimnasio_test`; requiere MySQL en marcha |
| `composer lint` | Revisa el formato con Pint |
| `composer format` | Corrige el formato |
| `composer analyse` | Análisis estático con PHPStan |

## Convenciones de la API

- Fechas en UTC, en formato ISO 8601 con `Z`.
- Propiedades en camelCase e identificadores UUID.
- Errores de validación: `400` con `{"errors": [{"field": "Name", "message": "..."}]}`.
- Reglas de negocio incumplidas: `400` con `{"message": "..."}`.
