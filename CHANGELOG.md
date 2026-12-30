# Changelog

Cambios relevantes del proyecto. Sigue el formato de [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) y [versionado semántico](https://semver.org/lang/es/).

## [Sin publicar]

### Agregado

- Base de la API con Laravel 13 y MySQL 8.4.
- `GET /health` y CORS limitado al origen del frontend.
- Errores de validación y de negocio con el formato que espera el frontend.
- Pint, PHPStan, Pest y CI para PHP 8.3 y 8.5.
- Modelo de espacios, con los tres espacios iniciales del sistema anterior.
- Endpoints para listar, consultar, crear y desactivar espacios.
- Modelo de reservas y detección de cruces de horario.
- Consulta de espacios disponibles por período y tipo, resuelta en una sola consulta SQL.
- Endpoints para crear una reserva, consultarla y listar las de un usuario.
- Protección contra doble reserva: las peticiones simultáneas sobre un mismo espacio se atienden de una en una.
- Cancelación de reservas, que libera el horario.
- Pruebas de contrato contra 36 respuestas grabadas de la API .NET.
- Documentación OpenAPI con interfaz interactiva en `/docs/index.html`.
- Gimnasios: cada uno se identifica en la URL y tiene su zona horaria. `GET /api/gyms/{gym}` devuelve sus datos públicos.
- Comando `php artisan gym:create` para dar de alta un gimnasio, y dos gimnasios de ejemplo.
- Personas y roles por gimnasio: socio, instructor, recepción y administrador. Solo reserva quien pertenece al gimnasio.
- Cuentas: registro, inicio y cierre de sesión con tokens que vencen a los 7 días, y límite de intentos por correo e IP.
- Confirmación del correo y recuperación de contraseña, sin revelar qué cuentas existen. Los enlaces usan `FRONTEND_URL`.
- Unirse a un gimnasio como socio, con el correo confirmado, e invitar personal por correo.
- Listar personas, cambiar su rol y suspenderlas en un gimnasio, que siempre conserva al menos un administrador.
- `GET /api/gyms/{gym}/bookings/mine` con las reservas propias.
- Comandos `gym:invite`, para el primer administrador de un gimnasio, y `platform:admin`, para quien administra la plataforma.
- Cuentas de ejemplo para desarrollo, una por rol.
- `composer serve`: levanta la API local con opcache, unas 20 veces más rápida.
- Registro de quién crea, cambia o cancela reservas, espacios, personas, invitaciones y gimnasios, con el valor anterior y el nuevo.
- Panel del gimnasio en `/panel`: recepción y administración manejan reservas, personas y espacios sin usar la API.
- Panel de la plataforma en `/plataforma`: crear, suspender y consultar gimnasios, e invitar a su personal.
- Clases: tipos, horario semanal y sesiones, que se generan con 4 semanas de anticipación en la hora local del gimnasio (`classes:generate`, cada hora). Se puede cancelar una fecha o cambiar su instructor sin afectar a las demás.
- Inscripciones con cupos y lista de espera: al liberarse un cupo pasa a la primera persona de la fila, también con peticiones simultáneas.
- `GET /api/gyms/{gym}/schedule`: clases, inscripciones propias y espacios ocupados de un período, en una petición.
- Panel del gimnasio: clases, inscripciones, horario semanal y tipos de clase. Recepción inscribe personas, cancela una fecha o cambia su instructor; administración define el horario.
- Clases de ejemplo para desarrollo.
- Membresías: planes con precio, duración y límite semanal, renovación, congelamiento y anulación. `GET /api/gyms/{gym}/plans` y `GET /api/gyms/{gym}/memberships/mine` las consultan.
- Pagos en recepción con efectivo, Yape, Plin o transferencia. Se guardan en céntimos y un número de operación no se repite.
- Panel del gimnasio: planes y membresías. Recepción cobra, renueva y congela; administración define los planes y anula pagos.

### Cambiado

- **Incompatible:** los espacios y las reservas pertenecen a un gimnasio y sus rutas están bajo `/api/gyms/{gym}`. Se retiran `/api/spaces`, `/api/bookings` y sus variantes con mayúscula.
- El nombre de un espacio es único dentro de su gimnasio, no en todo el sistema.
- La base local debe recrearse con `php artisan migrate:fresh --seed`.
- **Incompatible:** los espacios y las reservas requieren sesión y pertenecer al gimnasio, y cada rol tiene sus permisos.
- `userId` es opcional al reservar: por defecto, la reserva es de quien la pide. Solo recepción y administración reservan por otra persona.
- `email-validator` y `commonmark` actualizados por vulnerabilidades conocidas.
- Se requiere la extensión `intl` de PHP.
- Un espacio con clases no se puede reservar a esas horas, ni desactivar, ni quedar con menos capacidad que sus cupos.
- **Incompatible:** un socio necesita una membresía vigente en la fecha que quiere reservar. El personal no la necesita.
- Un cupo liberado también salta a quien no tiene membresía para ese día.
