# Declaración de uso de IA y recursos externos

> **Borrador para revisar y completar por el equipo.** Esta declaración debe reflejar con exactitud
> cómo se trabajó. Edite o elimine lo que no corresponda antes de entregarla.

## Herramientas de IA utilizadas

| Herramienta | Uso | Qué hizo el equipo |
|---|---|---|
| Claude (Anthropic) | Asistente conversacional durante los tres sprints: explicación de conceptos de Laravel, revisión de código, propuesta de estructura de servicios, redacción de pruebas automatizadas y borradores de documentación. | Revisó cada propuesta, ejecutó el código y las pruebas, corrigió errores y decidió el diseño final. Puede explicar cada parte durante la defensa. |

## Partes donde hubo apoyo de IA

- Estructura Controller → Service → Model/Resource del cuidado, la cosecha, la tienda, el inventario y el riego automático.
- Redacción de la suite de pruebas (`tests/Feature`) y de los scripts de verificación en `docs/verificacion/`.
- Borradores del README, del diagrama entidad-relación, de la documentación del API y de la colección Postman.
- Diagnóstico de errores de configuración (Herd, Neon, Render, GitHub Actions).

## Qué verificó el equipo

- Se ejecutaron `php artisan test`, `vendor/bin/pint --test` y `npm run build`.
- Se comprobaron manualmente los flujos principales en el ambiente local y en Render.
- Se ejecutó `docs/verificacion/concurrency-check.php` contra la base `development` de Neon.

## Recursos externos

- Documentación oficial de Laravel 13, Laravel Sanctum, Eloquent y Pest/PHPUnit.
- Documentación de Neon (ramas `development` y `production`) y de Render.
- Plantilla del curso `jmirandal/webdev-laravel-starter` (Dockerfile, Caddyfile, `render.yaml`, CI).
- FrankenPHP y Caddy (incluidos en la plantilla).

## Responsabilidad

El equipo es responsable del contenido entregado y puede explicar y defender cada decisión técnica.
