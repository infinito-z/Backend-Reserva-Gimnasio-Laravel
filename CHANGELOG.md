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
