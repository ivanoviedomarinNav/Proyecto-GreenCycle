# API de GreenCycle

Base: `/api` (ejemplo local: `http://proyecto-greencycle.test/api`). Todas las respuestas son JSON.
Las rutas privadas requieren el encabezado `Authorization: Bearer <token>` (token de Laravel Sanctum
obtenido en `/api/register` o `/api/login`). Envíe `Accept: application/json` en todas las peticiones.

La colección de Postman equivalente está en [`GreenCycle.postman_collection.json`](GreenCycle.postman_collection.json).

## Convenciones

### Códigos HTTP

| Código | Significado en GreenCycle |
|---|---|
| 200 / 201 | Operación realizada (201 al crear) |
| 401 | Sin token válido |
| 403 | El recurso pertenece a otro usuario |
| 404 | El recurso no existe |
| 409 | Conflicto con el estado actual (cooldown, estado terminal, efecto repetido, ítem no disponible…) |
| 422 | Validación de entrada o regla de negocio sobre los datos enviados (p. ej. saldo insuficiente) |

### Errores

- **Validación (422):** `{ "message": "...", "errors": { "campo": ["..."] } }`
- **Regla de negocio (409/422):** `{ "error": "mensaje legible", "code": "CODIGO_ESTABLE", ...datos extra }`.
  El frontend debe basarse en `code`, no en el texto del mensaje.
- **401 y 403:** respuesta estándar de Laravel (`{ "message": "..." }`).

| `code` | HTTP | Cuándo |
|---|---|---|
| `TREE_ON_COOLDOWN` | 409 | Cuidado antes de `next_care_at` (incluye `next_care_at`) |
| `TREE_NOT_CAREABLE` | 409 | Cuidado a un árbol que no está `ACTIVE` (incluye `status`) |
| `TREE_NOT_HARVESTABLE` | 409 | Cosecha de un árbol que no está `MATURE` o ya fue cosechado (incluye `status`) |
| `TREE_LIMIT_REACHED` | 409 | Se alcanzó el máximo de árboles activos (incluye `max_active_trees`) |
| `INSUFFICIENT_COINS` | 422 | Saldo menor al precio (incluye `price` y `coins`) |
| `ITEM_NOT_IN_INVENTORY` | 409 | Se usa un ítem que no está en el inventario |
| `TREE_NOT_ACTIVE` | 409 | Se aplica un efecto a un árbol que no está `ACTIVE` |
| `EFFECT_ALREADY_ACTIVE` | 409 | El mismo efecto ya está vigente en ese árbol (incluye `expires_at`) |
| `IDEMPOTENCY_KEY_REUSED` | 409 | La llave ya se usó con otro ítem |

### Fechas e idempotencia

- Las fechas se devuelven en UTC, formato `2026-10-18T09:22:00Z`, y siempre las calcula el servidor.
- Compras y usos de ítems aceptan el encabezado opcional `Idempotency-Key` (hasta 64 caracteres: letras,
  números, `.`, `_`, `-`). Repetir la misma solicitud con la misma llave devuelve el resultado original
  (`"replayed": true`, HTTP 200) **sin cobrar ni consumir de nuevo**.

### Objeto árbol

```json
{
  "id": 1,
  "seed_type": { "id": 1, "name": "Árbol básico", "cuidados_por_nivel": 5, "monedas_cosecha": 10 },
  "level": 0,
  "health": 100,
  "progress": 0,
  "status": "ACTIVE",
  "last_cared_at": null,
  "next_care_at": null,
  "harvested_at": null,
  "created_at": "2026-10-18T08:22:00Z"
}
```

`status` ∈ `ACTIVE`, `MATURE`, `DEAD`, `HARVESTED`. El cliente nunca envía `level`, `health`, `progress`, `status` ni fechas.

---

## Autenticación

### `POST /api/register`
Body: `name`, `email`, `password` (mínimo 8), `password_confirmation`.
**201** `{ "user": { "id", "name", "email", "coins": 0 }, "token": "1|..." }` · **422** validación.

### `POST /api/login`
Body: `email`, `password`. **200** `{ "user": {...}, "token": "..." }` · **422** credenciales inválidas.

### `POST /api/logout` 🔒
Revoca el token actual. **200** `{ "message": "Sesión cerrada." }` · **401**.

### `GET /api/me` 🔒
**200** `{ "id", "name", "email", "coins" }` · **401**.

---

## Árboles

### `GET /api/trees` 🔒
Lista los árboles del usuario autenticado (más recientes primero). **200** `[ árbol, ... ]` · **401**.

### `GET /api/trees/{tree}` 🔒
**200** árbol · **401** · **403** (de otro usuario) · **404**.

### `GET /api/seed-types` 🔒
Semillas que se pueden plantar libremente. **200** `[ { "id", "name", "cuidados_por_nivel", "monedas_cosecha" } ]`.

### `POST /api/trees` 🔒
Body: `seed_type_id` (solo semillas iniciales). Nivel 0, salud 100, progreso 0 y estado `ACTIVE` los fija el servidor.
**201** árbol · **401** · **409** `TREE_LIMIT_REACHED` · **422** semilla inválida o que solo se obtiene en la tienda.

### `POST /api/trees/{tree}/care` 🔒
Sin body. Orden de validación: propiedad → estado → cooldown → cuidado.

**200**
```json
{
  "message": "Cuidado aplicado con éxito",
  "tree": { "id": 1, "level": 1, "health": 100, "progress": 0, "status": "ACTIVE", "next_care_at": "2026-10-18T09:22:00Z" }
}
```
**409** cooldown
```json
{ "error": "El árbol se encuentra en período de enfriamiento.", "code": "TREE_ON_COOLDOWN", "next_care_at": "2026-10-18T09:22:00Z" }
```
**409** estado terminal
```json
{ "error": "El árbol está muerto y ya no puede recibir cuidados.", "code": "TREE_NOT_CAREABLE", "status": "DEAD" }
```
**401** · **403** · **404**.

Reglas: +1 progreso, +20 salud (máx. 100); al completar los cuidados del tipo de semilla sube de nivel y el progreso vuelve a 0;
al llegar al nivel 10 pasa a `MATURE`; `next_care_at = ahora + 60 min` (30 min con el Acelerador vigente).

### `POST /api/trees/{tree}/harvest` 🔒
Sin body. Solo un árbol `MATURE`, una única vez. La recompensa sale del tipo de semilla (servidor).

**200** `{ "message": "Cosecha realizada con éxito", "reward": 10, "coins": 30, "tree": { ..., "status": "HARVESTED" } }`
**409** `TREE_NOT_HARVESTABLE` (incluye `status`) · **401** · **403** · **404**.

---

## Tienda

### `GET /api/shop/items` 🔒
Catálogo activo, ordenado por precio. **200**
```json
[
  { "id": 1, "name": "Acelerador", "description": "...", "cost": 5, "effect_type": "ACCELERATOR",
    "duration_minutes": 120, "targets_tree": true, "seed_type": null },
  { "id": 3, "name": "Semilla especial", "description": "...", "cost": 15, "effect_type": "SPECIAL_SEED",
    "duration_minutes": null, "targets_tree": false,
    "seed_type": { "id": 2, "name": "Semilla especial", "cuidados_por_nivel": 3, "monedas_cosecha": 7 } }
]
```

### `POST /api/shop/purchases` 🔒
Encabezado opcional `Idempotency-Key`. Body: `item_id` (el precio y la cantidad los define el servidor; se compra 1 unidad por solicitud).

**201** (o **200** si es una repetición)
```json
{ "message": "Compra realizada con éxito", "replayed": false,
  "purchase": { "id": 7, "item_id": 1, "price_paid": 5, "created_at": "2026-10-18T08:30:00Z" },
  "coins": 15, "quantity": 1 }
```
**422** `INSUFFICIENT_COINS` o ítem inexistente/inactivo · **409** `IDEMPOTENCY_KEY_REUSED` · **401**.
La compra es atómica: descuento, inventario y registro ocurren juntos o no ocurren.

---

## Inventario

### `GET /api/inventory` 🔒
**200**
```json
{
  "coins": 15,
  "items": [ { "item": { "id": 1, "name": "Acelerador", "...": "..." }, "quantity": 1 } ],
  "active_effects": [
    { "id": 3, "item": { "id": 1, "name": "Acelerador", "effect_type": "ACCELERATOR" }, "tree_id": 1,
      "starts_at": "2026-10-18T08:30:00Z", "expires_at": "2026-10-18T10:30:00Z", "remaining_seconds": 7200 }
  ]
}
```

### `POST /api/inventory/{item}/use` 🔒
Encabezado opcional `Idempotency-Key`. Body: `tree_id` (obligatorio para Acelerador y Riego automático; la Semilla especial no lo usa).
Consume **una** unidad y aplica el ítem:

- **Acelerador:** crea un efecto de 120 min sobre el árbol; los cuidados manuales posteriores esperan 30 min.
- **Riego automático:** crea un efecto de 360 min; cuida el árbol cada hora (comparte el cooldown con el cuidado manual).
- **Semilla especial:** planta un árbol nuevo del tipo de semilla del ítem.

**200**
```json
{ "message": "Ítem utilizado con éxito", "replayed": false,
  "item": { "id": 1, "name": "Acelerador", "effect_type": "ACCELERATOR" }, "quantity": 0,
  "tree": { "id": 1, "...": "..." },
  "effect": { "id": 3, "tree_id": 1, "expires_at": "2026-10-18T10:30:00Z", "remaining_seconds": 7200 } }
```
**401** · **403** (árbol de otro usuario) · **404** (ítem inexistente) ·
**409** `ITEM_NOT_IN_INVENTORY`, `TREE_NOT_ACTIVE`, `EFFECT_ALREADY_ACTIVE`, `TREE_LIMIT_REACHED`, `IDEMPOTENCY_KEY_REUSED` ·
**422** `tree_id` ausente o inexistente.
Si alguna validación falla no se consume nada.
