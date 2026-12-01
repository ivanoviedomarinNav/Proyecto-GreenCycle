# GreenCycle

Proyecto del curso **TM4100**: una aplicación web gamificada en la que cada persona administra un vivero digital.
Cada árbol tiene tipo de semilla, nivel, salud, progreso y estado. El servidor aplica las reglas de crecimiento
(cuidado, cooldown, niveles, madurez) y de economía (cosecha, monedas, tienda, inventario y mejoras), y la interfaz
las consume mediante Fetch.

**Aplicación desplegada:** https://greencycle-ivan-yoel.onrender.com · **Salud del servicio:** `/up`

## Alcance por sprint

| Sprint | Contenido |
|---|---|
| 1 | Autenticación (Sanctum), modelo de datos, autorización por propiedad, API de árboles e interfaz base |
| 2 | Cuidado, progreso, niveles, estados, cooldown validado en el servidor y pruebas de las reglas temporales |
| 3 | Cosecha, monedas, tienda, inventario, mejoras (Acelerador, Riego automático, Semilla especial), concurrencia/idempotencia, dashboard completo, despliegue y documentación |

## Tecnologías

El proyecto utiliza las siguientes tecnologías:

Frontend: HTML5 semántico, CSS3 (Flexbox/Grid), JavaScript (ES6+), Fetch API.

Backend: PHP 8.x, Laravel 13, Laravel Sanctum, Blade, Eloquent ORM.

Infraestructura y herramientas: Vite, PostgreSQL (Neon), PHPUnit, Laravel Pint, Git, GitHub, GitHub Actions, Render.

## Requisitos locales

Antes de instalar el proyecto, asegúrese de contar con:

- Windows 10 o una versión posterior.
- Laravel Herd.
- PHP 8.5.
- Composer 2.
- Node.js 26.
- npm.
- Git.
- Visual Studio Code.
- Una cuenta de Neon.
- Una cuenta de Render.

> No es necesario instalar Docker ni PostgreSQL localmente.

## Instalación local

### 1. Clonar el repositorio

Abra PowerShell y ejecute:

```powershell
git clone https://github.com/ivanoviedomarinNav/Proyecto-GreenCycle.git
Set-Location Proyecto-GreenCycle
```

### 2. Aplicar la configuración de Laravel Herd

```powershell
herd init
herd isolate 8.5
```

### 3. Seleccionar la versión de Node.js

```powershell
nvm use
```

> Este comando utiliza la versión de Node.js definida para el proyecto.

### 4. Instalar las dependencias

Instale las dependencias de PHP:

```powershell
composer install
```

Instale las dependencias de frontend:

```powershell
npm ci
```

### 5. Crear la configuración local

Copie el archivo de configuración de ejemplo:

```powershell
Copy-Item .env.example .env
```

Genere la clave de la aplicación:

```powershell
php artisan key:generate
```

### 6. Configurar la base de datos

Abra el archivo `.env` y agregue la conexión correspondiente a la rama `development` de Neon:

```dotenv
DB_CONNECTION=pgsql
DB_URL="URL_DE_NEON_DEVELOPMENT"
DB_SSLMODE=require
```

> Sustituya `URL_DE_NEON_DEVELOPMENT` por la cadena de conexión proporcionada por Neon.

### 7. Limpiar la configuración almacenada

```powershell
php artisan optimize:clear
```

### 8. Ejecutar las migraciones y seeders

```powershell
php artisan migrate --seed
```

### 9. Iniciar Vite

```powershell
npm run dev
```

Mantenga esta terminal abierta mientras desarrolla la aplicación.

### 10. Abrir la aplicación

Visite la siguiente dirección en el navegador:

```text
http://proyecto-greencycle.test
```

## Comprobaciones del proyecto

Antes de crear un commit o un pull request, ejecute las siguientes comprobaciones.

### Ejecutar las pruebas automatizadas

```powershell
php artisan test
```

### Comprobar el formato del código PHP

```powershell
.\vendor\bin\pint --test
```

Para corregir automáticamente el formato:

```powershell
.\vendor\bin\pint
```

### Crear los recursos de producción

```powershell
npm run build
```

## Ambientes

| Ambiente | Aplicación | Base de datos |
|---|---|---|
| Desarrollo | Laravel Herd | Neon `development` |
| Pruebas | PHPUnit | SQLite en memoria |
| Producción | Render | Neon `production` |

## Seguridad

Nunca deben publicarse o incluirse en el repositorio:

- El archivo `.env`.
- Las credenciales de Neon.
- El valor de `APP_KEY`.
- Tokens de GitHub.
- Contraseñas.
- Claves de API.
- Archivos que contengan información privada.
- Cadenas de conexión de bases de datos.

Antes de realizar un commit, revise los archivos modificados:

```powershell
git status
```

## Flujo de trabajo

El flujo recomendado para desarrollar una funcionalidad es el siguiente:

1. Actualizar la rama `main`.
2. Crear una nueva rama de trabajo.
3. Desarrollar la funcionalidad.
4. Ejecutar las pruebas localmente.
5. Comprobar el formato del código.
6. Crear el commit.
7. Publicar la rama en GitHub.
8. Crear un pull request.
9. Esperar las comprobaciones automáticas.
10. Revisar el código.
11. Fusionar el pull request mediante **squash**.
12. Actualizar el repositorio local.

### Actualizar la rama principal

```powershell
git switch main
git pull origin main
```

### Crear una rama de trabajo

```powershell
git switch -c feature/nombre-de-la-funcionalidad
```

### Guardar los cambios

```powershell
git add .
git commit -m "feat: agregar nombre de la funcionalidad"
```

### Publicar la rama

```powershell
git push -u origin feature/nombre-de-la-funcionalidad
```

### Actualizar el repositorio después de fusionar

```powershell
git switch main
git pull origin main
```

## Cuentas demo

Se crean con `php artisan migrate --seed` (repetible: no duplica datos).

| Nombre | Correo | Contraseña | Datos |
|---|---|---|---|
| UsuarioPr | `UsuarioPrueba@gmail.com` | `Prueba123` | 20 monedas, 3 árboles: uno nuevo, uno a un cuidado de madurar y uno maduro listo para cosechar |
| UsuarioDos | `UsuarioDos@gmail.com` | `Prueba123` | 0 monedas, 1 árbol (sirve para comprobar que no se puede operar sobre árboles ajenos) |

> El correo distingue mayúsculas y minúsculas: escríbalo tal como aparece. Las credenciales demo se entregan al docente por el medio privado indicado.

## Reglas del juego

| Elemento | Regla |
|---|---|
| Estado inicial | Nivel 0, salud 100, progreso 0, estado `ACTIVE` (lo fija el servidor) |
| Cuidado | +1 progreso y +20 salud (máximo 100); un árbol se cuida cada 60 min |
| Nivel | Al completar los cuidados del tipo de semilla (5 en el básico, 3 en la especial) sube un nivel y el progreso vuelve a 0 |
| Madurez | Nivel máximo 10: el árbol pasa a `MATURE` y puede cosecharse |
| Cosecha | Un árbol `MATURE` se cosecha **una sola vez** (`HARVESTED`) y acredita las monedas de su tipo de semilla (10 básico, 7 especial) |
| Estados terminales | `DEAD`, `MATURE` y `HARVESTED` no reciben cuidados; `DEAD` y `HARVESTED` quedan en el historial |
| Tiempo | Toda regla temporal se calcula en el servidor; los contadores del frontend son informativos |

### Tienda e inventario

| Ítem | Costo | Efecto |
|---|---|---|
| Acelerador | 5 | Durante 2 h, los cuidados manuales del árbol elegido esperan 30 min en lugar de 60 |
| Riego automático | 8 | Durante 6 h cuida el árbol elegido cada hora |
| Semilla especial | 15 | Planta un árbol que necesita 3 cuidados por nivel y entrega 7 monedas al cosechar |

Precios, duraciones y recompensas viven en la base de datos (seeder `ItemSeeder`); el cliente nunca los envía.

### Decisiones sobre los puntos que el enunciado deja abiertos

| Punto | Decisión |
|---|---|
| Árboles activos por usuario | Máximo **5** entre `ACTIVE` y `MATURE` sin cosechar (configurable con `GREENCYCLE_MAX_ACTIVE_TREES`). Los árboles `DEAD` y `HARVESTED` no cuentan |
| ¿El Acelerador modifica un cooldown en curso? | **No.** Solo afecta a los cuidados manuales que se hagan mientras esté vigente; un cooldown ya iniciado conserva su fecha |
| ¿El Riego automático respeta el cooldown? | **Sí.** Comparte `next_care_at` con el cuidado manual: si el riego ya cuidó, el cuidado manual debe esperar. Cuida a la cadencia del cooldown dentro de `[inicio, vencimiento)` (6 cuidados en 6 h) y se detiene si el árbol deja de estar `ACTIVE` |
| ¿Interacción Acelerador + Riego? | El Acelerador no cambia la cadencia del riego automático (solo mejora cuidados manuales) |
| Efecto repetido | No se puede activar el mismo efecto en el mismo árbol mientras esté vigente (409 y no se consume). Puede aplicarse a otro árbol o después de que venza |
| Semilla especial | Se compra y, al usarla desde el inventario, planta un árbol; no se puede plantar directamente desde `POST /api/trees` |
| Saldo insuficiente | 422 `INSUFFICIENT_COINS`; no se modifica ningún registro |
| Deterioro por inactividad | Fuera del alcance de la guía del Sprint 2/3; los campos temporales (`last_decay_at`) ya existen en el modelo |

## Arquitectura

```
Petición HTTP → Ruta (auth:sanctum) → Controller → Form Request (valida entrada)
                                          │            └─ Policy (propiedad del recurso)
                                          └→ Service (regla de negocio + transacción)
                                                 └→ Models (Eloquent) → PostgreSQL
Respuesta ← Resource (único contrato JSON) / Exception de dominio (JSON con `code` estable)
```

| Capa | Responsabilidad | Archivos |
|---|---|---|
| Rutas | Un solo contrato `/api`, todas las privadas bajo `auth:sanctum` | `routes/api.php` |
| Form Requests | Validan solo lo que el cliente puede enviar | `app/Http/Requests` |
| Policies | Propiedad del árbol (`view`, `care`, `harvest`, `useItem`) | `app/Policies/TreePolicy.php` |
| Controllers | Delgados: autorizan, llaman al servicio y arman la respuesta | `app/Http/Controllers/Api` |
| Services | Reglas de negocio y transacciones | `TreeCareService`, `TreeGrowth`, `AutoCareService`, `HarvestService`, `ShopService`, `ItemUseService`, `TreePlantingService` |
| Resources | Único punto que define el JSON (`level`, `health`, `progress`, `status`…) | `app/Http/Resources` |
| Excepciones de dominio | Errores esperados → JSON con `code`, sin ensuciar el log | `app/Exceptions` |
| Configuración | Reglas numéricas y tiempos | `config/greencycle.php` |

## API

Documentación completa con cuerpos, respuestas y errores: [`docs/API.md`](docs/API.md) ·
Colección Postman: [`docs/GreenCycle.postman_collection.json`](docs/GreenCycle.postman_collection.json) ·
Diagrama entidad-relación: [`docs/ERD.md`](docs/ERD.md).

| Método | Ruta | Descripción | Códigos |
|---|---|---|---|
| POST | `/api/register` | Crea la cuenta y devuelve el token | 201, 422 |
| POST | `/api/login` | Inicia sesión y devuelve el token | 200, 422 |
| POST | `/api/logout` | Revoca el token actual | 200, 401 |
| GET | `/api/me` | Usuario autenticado y saldo | 200, 401 |
| GET | `/api/seed-types` | Semillas que se pueden plantar | 200, 401 |
| GET | `/api/trees` | Árboles propios | 200, 401 |
| GET | `/api/trees/{tree}` | Detalle de un árbol propio | 200, 401, 403, 404 |
| POST | `/api/trees` | Planta un árbol | 201, 401, 409, 422 |
| POST | `/api/trees/{tree}/care` | Cuida un árbol | 200, 401, 403, 404, 409 |
| POST | `/api/trees/{tree}/harvest` | Cosecha un árbol maduro (una sola vez) | 200, 401, 403, 404, 409 |
| GET | `/api/shop/items` | Catálogo con precios y efectos | 200, 401 |
| POST | `/api/shop/purchases` | Compra un ítem | 201/200, 401, 409, 422 |
| GET | `/api/inventory` | Saldo, cantidades y efectos activos | 200, 401 |
| POST | `/api/inventory/{item}/use` | Usa un ítem (consume una unidad) | 200, 401, 403, 404, 409, 422 |

## Seguridad y validaciones

- **Autenticación:** tokens de Laravel Sanctum; contraseñas con hash; `logout` revoca el token.
- **Autorización por propiedad:** `TreePolicy` en cuidado, cosecha, detalle y uso de ítems; un árbol ajeno responde 403 sin exponer datos.
- **El servidor no confía en el cliente:** el cuerpo solo trae identificadores (`seed_type_id`, `item_id`, `tree_id`). Precios, recompensas, nivel, salud, progreso, estado, cantidades, duraciones y fechas los define el servidor. Hay pruebas que envían valores falsos y comprueban que se ignoran.
- **Saldo:** nunca negativo (validación en el servicio y `CHECK (coins >= 0)` en PostgreSQL).
- **Mensajes de error estables:** cada regla de negocio responde con `code` (ver `docs/API.md`).
- **Producción:** `APP_DEBUG=false`; secretos solo en variables de entorno de Render.

## Concurrencia e idempotencia

Doble clic, reintentos o solicitudes simultáneas no duplican recompensas, compras ni consumos:

| Operación | Estrategia |
|---|---|
| Cosecha | Transacción + bloqueo de la fila del árbol (`lockForUpdate`) + **control de estado**: solo `MATURE → HARVESTED`; la segunda solicitud encuentra `HARVESTED` y recibe 409 |
| Compra | Transacción + bloqueo de la fila del usuario + **`Idempotency-Key`** única por `(user_id, idempotency_key)`; sin llave, el saldo y el bloqueo igualmente impiden gastar más de lo disponible |
| Uso de ítem | Transacción + bloqueo de usuario, inventario y árbol; el efecto repetido se rechaza dentro del bloqueo y la unidad solo se descuenta si todo fue válido; `Idempotency-Key` para la semilla |
| Cuidado | Transacción + bloqueo del árbol; la segunda solicitud simultánea encuentra el cooldown activo |
| Plantar | Bloqueo de la fila del usuario para no superar el máximo de árboles |

Orden de bloqueo: el **usuario siempre se bloquea primero**, y ningún flujo toma el bloqueo de un árbol para luego pedir el del usuario, por lo que no hay interbloqueos.
El frontend deshabilita los botones durante la solicitud y reutiliza la misma `Idempotency-Key` si hay que reintentar.

La prueba de concurrencia real (8 procesos simultáneos contra PostgreSQL) está en
[`docs/verificacion/concurrency-check.php`](docs/verificacion/concurrency-check.php).

## Integridad de datos

La base de datos protege las reglas críticas aunque falle la validación de la aplicación:

| Tabla | Restricción |
|---|---|
| `inventories` | `UNIQUE(user_id, item_id)` y `CHECK (quantity >= 0)` |
| `users` | `CHECK (coins >= 0)` |
| `items` | `CHECK (cost >= 0)` |
| `trees` | `CHECK` de salud 0–100, nivel 0–10, progreso ≥ 0 y estado válido |
| `purchases`, `item_uses` | `UNIQUE(user_id, idempotency_key)` |
| `active_effects` | Índice `(tree_id, item_id, expires_at)` |
| `trees`, `purchases`, `item_uses` → `users` | `RESTRICT`: un usuario con historial no puede borrarse |

> Los `CHECK` y los cambios de llaves foráneas solo se aplican en PostgreSQL; las pruebas (SQLite en memoria) se saltan esa parte.

Política de borrado de cuentas: no existe eliminación de usuarios. Si se agrega, se usará anonimización o *soft delete* para conservar árboles `DEAD`/`HARVESTED` y compras.

## Riego automático y Scheduler

El efecto del Riego automático se calcula con `AutoCareService`, que **reproduce los cuidados que debieron ocurrir** desde el inicio del efecto.
Por eso es idempotente y da el mismo resultado lo ejecute el Scheduler, una petición del usuario o ambos:

- Comando: `php artisan trees:auto-care` (programado cada minuto en `routes/console.php`).
- En Render, `scripts/render-start.sh` inicia `php artisan schedule:work` en segundo plano.
- Además, cuidar, cosechar y usar ítems "ponen al día" el árbol antes de validar, de modo que el resultado es correcto aunque el Scheduler no esté corriendo (por ejemplo, con el servicio gratuito suspendido).
- Para trabajar en local: `php artisan schedule:work`.

## Estados de la interfaz y flujo Fetch

El dashboard (ruta `/`, `resources/views/home.blade.php`) consume el API con Fetch, sin recargar la página.
Actualiza saldo, árboles, tienda, inventario y efectos después de **cada** acción, y vuelve a consultar al terminar un contador.

| Acción | Antes | Durante | Éxito | Error |
|---|---|---|---|---|
| Listar árboles / tienda / inventario | — | "Cargando…" | Lista | Vacío con mensaje · error con mensaje · 401 vuelve al login |
| Ver detalle | "Selecciona un árbol…" | "Cargando detalle…" | Datos del árbol | 403, 404 u otro mensaje |
| Plantar | Formulario habilitado | Botón deshabilitado | "Árbol plantado." y lista actualizada | Mensaje (límite, 422) |
| Cuidar | Botón habilitado (o contador de cooldown) | Botón deshabilitado | Mensaje, nuevo contador | 409 con el mensaje del servidor |
| Cosechar | Botón visible solo en árboles `MATURE` | **Confirmación** + botón deshabilitado | "+N monedas" y saldo actualizado | Mensaje del servidor |
| Comprar | Botón deshabilitado si el saldo no alcanza | Botón deshabilitado + `Idempotency-Key` | Saldo e inventario actualizados | Mensaje (saldo insuficiente, etc.) |
| Usar ítem | Selector de árbol activo | **Confirmación** + botón deshabilitado | Efecto activo con tiempo restante | Mensaje (efecto repetido, ítem no disponible…) |
| Login / registro | Formulario | Botón deshabilitado | Pasa al dashboard | Mensaje de error |

Accesibilidad: etiquetas en todos los campos, navegación por teclado, indicadores de foco, enlace "Saltar al contenido",
mensajes en regiones `aria-live`, estados con texto e ícono (no solo color), barras `<progress>` con etiqueta y diseño adaptable (CSS Grid).

## Pruebas

```powershell
php artisan test
```

| Archivo | Cubre |
|---|---|
| `AuthApiTest` | Registro, login, logout, `me`, validaciones |
| `TreeApiTest` | Listado, detalle, plantar, autorización por propiedad, valores del cliente ignorados |
| `TreeCareTest` | Cuidado, salud, cooldown, ascenso de nivel, madurez, estados terminales, acceso cruzado |
| `HarvestTest` | Cosecha única, recompensa del servidor, estados inválidos, acceso cruzado |
| `ShopTest` | Catálogo, compra atómica, saldo insuficiente, idempotencia, precios del cliente ignorados |
| `InventoryTest` | Inventario, Acelerador (reduce cooldown, vence, no repite), semilla especial, validaciones, idempotencia |
| `AutoCareTest` | Riego automático (cadencia, expiración, cooldown compartido, idempotencia, comando programado) |
| `TreePlantingTest` | Límite de árboles activos, semillas de tienda, `seed-types` |
| `SeedersTest` | Seeders repetibles y cuentas demo |

La CI usa SQLite en memoria. Las verificaciones sobre PostgreSQL (concurrencia real y recorrido del dashboard) están en `docs/verificacion/`.

## Despliegue en Render

- Servicio Docker (FrankenPHP) definido en `render.yaml`; rama `main`; health check `/up`; despliegue automático cuando pasan los checks de CI.
- Secretos en las variables de entorno de Render: `APP_KEY` (exclusiva de producción) y `DB_URL` (conexión directa de Neon `production`).
- Al arrancar, `scripts/render-start.sh` ejecuta `php artisan migrate --force`, optimiza Laravel e inicia el Scheduler y FrankenPHP.
- Ambientes separados: local con Neon `development`, CI con SQLite en memoria y Render con Neon `production`. No se comparten credenciales.
- El plan gratuito se suspende por inactividad: abra la URL y espere a que responda antes de una demostración.

### Datos de producción para evaluación

El catálogo de la tienda y las cuentas demo se crean en cada arranque con `php artisan db:seed --force`
(`scripts/render-start.sh`). Los seeders son idempotentes (`updateOrCreate`), por lo que no duplican datos.
No se necesita ejecutar nada desde la computadora contra `production`. Para desactivarlo, defina `SEED_ON_START=false` en Render.

## Versiones evaluadas

| Sprint | Tag |
|---|---|
| 1 | `sprint-1-final` |
| 2 | `sprint-2-final` |
| 3 | `sprint-3-final` |

```powershell
git fetch --tags
git checkout sprint-3-final
```

## Equipo y detalles

- Yoel Gonzales Gonzales
- Ivan Oviedo Marin

Declaración de uso de IA y recursos externos: [`docs/DECLARACION_USO_IA.md`](docs/DECLARACION_USO_IA.md).
