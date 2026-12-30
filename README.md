# Reserva Gimnasio: backend

API REST para gestionar los espacios y las reservas de varios gimnasios, cada uno con sus datos separados. Reemplaza al [backend en .NET](https://github.com/Sistema-Reserva-Gimnasio/Backend-Reserva-Gimnasio) y la consume el [frontend en Vue](https://github.com/infinito-z/Frontend-Reserva-Gimnasio).

## Estado

- [x] Base del proyecto, `/health`, CORS y CI
- [x] Espacios
- [x] Reservas
- [x] Contrato verificado contra la API .NET
- [x] Datos separados por gimnasio
- [x] Cuentas, roles y permisos
- [x] Paneles de administración
- [x] Clases con cupos y lista de espera
- [x] Membresías y pagos en recepción

## Requisitos

- PHP 8.3 o superior con `pdo_mysql` e `intl`. En Windows, `intl` viene desactivada: quita el `;` de `;extension=intl` en `php.ini`
- Composer
- Docker, para MySQL 8.4

## Instalación

```bash
composer setup
composer serve
```

`composer setup` instala dependencias, crea `.env`, levanta MySQL y ejecuta las migraciones. La API queda en `http://localhost:8000`.

`composer serve` activa opcache. Sin él, como con `php artisan serve` en una instalación por defecto, cada petición tarda cerca de medio segundo y el calendario puede superar el tiempo de espera.

MySQL usa el puerto **3307** para no chocar con una instalación local. Se cambia con `DB_PORT` en `.env`.

## Conectar el frontend

En el `.env.local` del frontend:

```bash
VITE_API_BASE_URL=http://localhost:8000/api
```

Si el frontend no corre en `http://localhost:5173`, agrega su origen a `CORS_ALLOWED_ORIGINS` y cambia `FRONTEND_URL`, que se usa en los enlaces de los correos.

## Cuentas de ejemplo

`php artisan migrate:fresh --seed` borra la base local y la carga con dos gimnasios y estas cuentas, todas con la contraseña `password`. No se crean fuera de desarrollo.

| Correo | Rol |
|---|---|
| `admin@central.test` | Administrador de Gimnasio Central |
| `recepcion@central.test` | Recepción de Gimnasio Central |
| `instructor@central.test` | Instructor en Central y socio en Norte |
| `socia@central.test` | Socia de Gimnasio Central, con membresía vigente |
| `socio@central.test` | Socio de Gimnasio Central, con la membresía vencida |
| `admin@norte.test` | Administrador de Gimnasio Norte |
| `plataforma@demo.test` | Administra la plataforma |

En desarrollo, los correos se escriben en `storage/logs/laravel.log`.

## Endpoints

Con la API en marcha, la documentación interactiva está en `http://localhost:8000/docs/index.html`. La especificación OpenAPI es [`public/docs/openapi.json`](public/docs/openapi.json).

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/health` | Estado de la API |
| POST | `/api/auth/register` | Crear una cuenta |
| POST | `/api/auth/login` | Iniciar sesión |
| POST | `/api/auth/logout` | Cerrar la sesión actual |
| GET | `/api/auth/me` | Usuario actual, sus gimnasios y su rol en cada uno |
| POST | `/api/auth/verify-email` | Confirmar el correo |
| POST | `/api/auth/verify-email/resend` | Reenviar la confirmación |
| POST | `/api/auth/forgot-password` | Pedir un enlace para cambiar la contraseña |
| POST | `/api/auth/reset-password` | Cambiar la contraseña |
| GET | `/api/invitations/{token}` | Ver una invitación |
| POST | `/api/invitations/{token}/accept` | Aceptar una invitación |
| GET | `/api/gyms/{gym}` | Datos públicos de un gimnasio |
| POST | `/api/gyms/{gym}/join` | Unirse como socio |
| POST | `/api/gyms/{gym}/invitations` | Invitar personal |
| GET | `/api/gyms/{gym}/members` | Listar personas |
| PUT | `/api/gyms/{gym}/members/{id}/role` | Cambiar el rol de una persona |
| PUT | `/api/gyms/{gym}/members/{id}/suspension` | Suspender a una persona |
| DELETE | `/api/gyms/{gym}/members/{id}/suspension` | Levantar la suspensión |
| GET | `/api/gyms/{gym}/spaces` | Listar espacios activos |
| GET | `/api/gyms/{gym}/spaces/{id}` | Consultar un espacio |
| GET | `/api/gyms/{gym}/spaces/available?startDateTime=...&endDateTime=...&type=...` | Espacios libres en un período; `type` es opcional |
| POST | `/api/gyms/{gym}/spaces` | Crear un espacio |
| DELETE | `/api/gyms/{gym}/spaces/{id}` | Desactivar un espacio |
| GET | `/api/gyms/{gym}/schedule?from=...&to=...` | Calendario: clases, inscripciones propias y espacios ocupados; hasta 31 días |
| POST | `/api/gyms/{gym}/sessions/{id}/enrollments` | Inscribirse en una clase o entrar a su lista de espera |
| GET | `/api/gyms/{gym}/enrollments/mine` | Inscripciones propias |
| DELETE | `/api/gyms/{gym}/enrollments/{id}` | Cancelar una inscripción |
| GET | `/api/gyms/{gym}/plans` | Planes a la venta |
| GET | `/api/gyms/{gym}/memberships/mine` | Membresías propias |
| POST | `/api/gyms/{gym}/bookings` | Crear una reserva |
| GET | `/api/gyms/{gym}/bookings/mine` | Reservas propias |
| GET | `/api/gyms/{gym}/bookings/{id}` | Consultar una reserva |
| GET | `/api/gyms/{gym}/bookings/user/{userId}` | Reservas de un usuario |
| DELETE | `/api/gyms/{gym}/bookings/{id}` | Cancelar una reserva |

## Comandos

| Comando | Qué hace |
|---|---|
| `php artisan gym:create "Mi Gimnasio"` | Da de alta un gimnasio; admite `--slug` y `--timezone` |
| `php artisan gym:invite mi-gimnasio correo@ejemplo.com` | Invita por correo a su primer administrador; admite `--role` |
| `php artisan platform:admin correo@ejemplo.com` | Da el permiso de administrar la plataforma; pide la contraseña si crea la cuenta |
| `php artisan classes:generate` | Publica las clases de las próximas 4 semanas; el programador de tareas lo ejecuta cada hora |
| `composer test` | Ejecuta las pruebas en la base `gimnasio_test`; requiere MySQL en marcha |
| `composer lint` | Revisa el formato con Pint |
| `composer format` | Corrige el formato |
| `composer analyse` | Análisis estático con PHPStan |

## Varios gimnasios

Cada gimnasio se identifica en la URL: `/api/gyms/gimnasio-central/spaces`. Sus datos se separan en dos niveles:

- **Aplicación:** los modelos con `BelongsToGym` solo leen y crean datos del gimnasio actual (`CurrentGym`). Si no hay uno definido, fallan.
- **Base de datos:** las claves foráneas incluyen `gym_id`, así que una reserva no puede apuntar a un espacio de otro gimnasio.

Toda tabla nueva con datos de un gimnasio debe seguir ambas reglas. En comandos y tareas en segundo plano, usa `CurrentGym::run()`.

## Permisos

Las peticiones llevan `Authorization: Bearer <token>`. Sin sesión solo se accede a `/health`, los datos públicos de un gimnasio, las invitaciones y las rutas de cuenta.

| Acción | Socio | Instructor | Recepción | Administrador |
|---|---|---|---|---|
| Ver espacios, disponibilidad y clases | Sí | Sí | Sí | Sí |
| Reservar, inscribirse, ver y cancelar lo propio | Con membresía | Sí | Sí | Sí |
| Reservar, inscribir, ver y cancelar por otro | No | No | Sí | Sí |
| Cancelar una clase o cambiar su instructor en una fecha | No | No | Sí | Sí |
| Definir tipos de clase y horario semanal | No | No | No | Sí |
| Listar personas y suspender socios | No | No | Sí | Sí |
| Registrar pagos, congelar y reanudar membresías | No | No | Sí | Sí |
| Anular una membresía y su pago | No | No | No | Sí |
| Definir los planes | No | No | No | Sí |
| Suspender personal | No | No | No | Sí |
| Crear, editar y desactivar espacios | No | No | No | Sí |
| Invitar personal y cambiar roles | No | No | No | Sí |
| Ver el registro de actividad | No | No | No | Sí |

Quien no pertenece al gimnasio recibe `404`; quien pertenece y no tiene permiso, `403`. `PermissionsTest` prueba las acciones de la API y `tests/Feature/Panels`, las que solo están en el panel.

## Clases

- **Tipo de clase** (`ClassType`): nombre, descripción, duración y dificultad.
- **Horario semanal** (`ClassSchedule`): día, hora, espacio, instructor y cupos. No se edita: se termina y se crea otro. Solo se puede cambiar el instructor.
- **Sesión** (`ClassSession`): cada fecha. `classes:generate` las crea con 4 semanas de anticipación, en la hora local del gimnasio.
- **Inscripción** (`Enrollment`): con cupo o en la lista de espera.

`FindOccupiedPeriods` es la única respuesta a si un espacio está libre: reúne reservas, sesiones y fechas futuras de los horarios que aún no tienen sesión.

Quien ocupa un espacio debe bloquearlo primero (`Space::lockForUpdate()`), y quien cambia inscripciones, la sesión. Ese bloqueo debe ser la primera consulta de la transacción. `tests/Concurrency` lo prueba con procesos simultáneos.

En producción, el [programador de tareas de Laravel](https://laravel.com/docs/scheduling#running-the-scheduler) debe estar en marcha; sin él, no se publican clases nuevas.

## Membresías

- **Plan** (`MembershipPlan`): precio, duración en días o meses y límite semanal opcional. Cambiarlo no altera lo ya pagado.
- **Membresía** (`Membership`): un período pagado, con sus fechas inclusive en la hora del gimnasio. Renovar crea otra a continuación.
- **Congelamiento** (`MembershipFreeze`): días que no corren. Se suman al vencimiento y mueven las renovaciones que sigan.
- **Pago** (`Payment`): en céntimos (`Money`). Un número de operación no se repite en el mismo medio de pago. No se borra: se anula junto con su membresía.

Un socio necesita una membresía que cubra la fecha de la clase o reserva; el personal no. El límite semanal suma clases y espacios de lunes a domingo, y esperar un cupo cuenta hasta que la clase empieza. `EnsureCanReserve` lo revisa dentro de la transacción que reserva.

Si un día deja de estar cubierto, por congelar, reanudar o anular, lo reservado ese día se cancela y sus cupos pasan a la lista de espera. Un gimnasio sin planes no puede recibir reservas de socios.

El orden de los bloqueos es siempre el mismo: primero el espacio o la sesión y luego la persona (`LockActiveMember`).

## Paneles

| Dirección | Para quién | Qué permite |
|---|---|---|
| `/panel` | Recepción y administración de un gimnasio | Clases, inscripciones, reservas, membresías, pagos, personas y espacios de su gimnasio; administración ve además el registro de actividad |
| `/plataforma` | Quien administra la plataforma | Crear, suspender y consultar gimnasios, e invitar a su personal |

Están hechos con Filament y usan las mismas acciones y policies que la API. Tienen su propia sesión, con cookie, distinta de los tokens del frontend.

- `SetPanelGym` define `CurrentGym` en cada petición, así que valen los mismos filtros por gimnasio.
- Una acción nueva necesita su permiso en la policy del modelo: sin él, el panel falla en vez de permitirla.
- El registro de actividad se guarda con los eventos de los modelos que usan `RecordsActivity`. Un cambio masivo con el query builder no queda registrado.

En producción, define `SESSION_SECURE_COOKIE=true`.

## Convenciones de la API

- Fechas en UTC, en formato ISO 8601 con `Z`.
- Propiedades en camelCase e identificadores UUID.
- Errores de validación: `400` con `{"errors": [{"field": "Name", "message": "..."}]}`.
- Reglas de negocio incumplidas: `400` con `{"message": "..."}`.
