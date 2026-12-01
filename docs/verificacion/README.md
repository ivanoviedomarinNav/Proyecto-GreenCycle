# Verificaciones adicionales

Estos scripts **no forman parte de la suite de CI**: necesitan PostgreSQL y/o un servidor en ejecución.
Sirven como evidencia de que las reglas críticas se cumplen también fuera de las pruebas con SQLite.

## `concurrency-check.php`: concurrencia real

Lanza 8 procesos simultáneos contra la base configurada en `.env` y comprueba que **una sola** operación ocurre
(cosecha, compra, compra con la misma `Idempotency-Key`, cuidado manual y uso del Acelerador).

```powershell
php artisan migrate --seed
php docs/verificacion/concurrency-check.php 8
```

- Usar únicamente con Neon `development` (rechaza `APP_ENV=production`).
- Crea usuarios temporales y los elimina al terminar.

## `e2e-dashboard.mjs`: recorrido completo del dashboard

Simula un navegador (jsdom) que inicia sesión con la cuenta demo, cosecha, cuida, compra, usa ítems, planta
y cierra sesión, comprobando el texto de la interfaz. Requiere la aplicación en ejecución con datos recién sembrados.

```powershell
npm install --no-save jsdom
php artisan migrate:fresh --seed     # solo en development
node docs/verificacion/e2e-dashboard.mjs
```

Edite la constante `BASE` del script si la aplicación no se sirve en `http://127.0.0.1:8000/`.
