# Diagrama entidad-relación (Sprint 3)

El diagrama se visualiza directamente en GitHub (Mermaid).

```mermaid
erDiagram
    USERS ||--o{ TREES : "planta"
    SEED_TYPES ||--o{ TREES : "define reglas"
    SEED_TYPES ||--o{ ITEMS : "semilla que planta (opcional)"
    USERS ||--o{ INVENTORIES : "posee"
    ITEMS ||--o{ INVENTORIES : "cantidad por usuario"
    USERS ||--o{ PURCHASES : "compra"
    ITEMS ||--o{ PURCHASES : "se compra"
    USERS ||--o{ ACTIVE_EFFECTS : "recibe"
    ITEMS ||--o{ ACTIVE_EFFECTS : "origen del efecto"
    TREES ||--o{ ACTIVE_EFFECTS : "afecta a"
    USERS ||--o{ ITEM_USES : "usa"
    ITEMS ||--o{ ITEM_USES : "se usa"
    TREES |o--o{ ITEM_USES : "objetivo o resultado"
    ACTIVE_EFFECTS |o--o{ ITEM_USES : "efecto creado"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        int coins "saldo; CHECK >= 0"
    }
    SEED_TYPES {
        bigint id PK
        string name
        tinyint cuidados_por_nivel
        int monedas_cosecha
        bool is_starter "false = solo se obtiene en la tienda"
    }
    TREES {
        bigint id PK
        bigint user_id FK "RESTRICT"
        bigint seed_type_id FK
        tinyint nivel "CHECK 0..10"
        tinyint salud "CHECK 0..100"
        tinyint progreso "CHECK >= 0"
        string estado "ACTIVE MATURE DEAD HARVESTED"
        timestamp last_cared_at
        timestamp next_care_at
        timestamp last_decay_at
        timestamp harvested_at
    }
    ITEMS {
        bigint id PK
        string name
        text description
        int cost "CHECK >= 0"
        string effect_type "ACCELERATOR AUTO_WATER SPECIAL_SEED"
        int duration_minutes
        bool is_active
        bigint seed_type_id FK "solo SPECIAL_SEED"
    }
    INVENTORIES {
        bigint id PK
        bigint user_id FK
        bigint item_id FK
        int quantity "CHECK >= 0; UNIQUE(user_id, item_id)"
    }
    PURCHASES {
        bigint id PK
        bigint user_id FK "RESTRICT"
        bigint item_id FK
        int price_paid
        string idempotency_key "UNIQUE(user_id, idempotency_key)"
    }
    ACTIVE_EFFECTS {
        bigint id PK
        bigint user_id FK
        bigint item_id FK
        bigint tree_id FK
        timestamp expires_at
        timestamp last_processed_at "riego automático ya procesado hasta aquí"
    }
    ITEM_USES {
        bigint id PK
        bigint user_id FK "RESTRICT"
        bigint item_id FK
        bigint tree_id FK "objetivo o árbol plantado"
        bigint active_effect_id FK
        string idempotency_key "UNIQUE(user_id, idempotency_key)"
    }
```

## Notas de diseño

- **`users.coins`** es el saldo. Solo el servidor lo modifica (no es asignable en masa).
- **`trees.estado`** es una máquina de estados: `ACTIVE → MATURE → HARVESTED` y `ACTIVE → DEAD`. Los estados `DEAD` y `HARVESTED` permanecen como historial.
- **`items` + `seed_types`:** la Semilla especial es un ítem (`SPECIAL_SEED`) que apunta a un tipo de semilla no inicial; al usarla se planta un árbol de ese tipo.
- **`inventories`** guarda una fila por usuario e ítem (`UNIQUE`), de modo que repetir una compra solo suma cantidad.
- **`active_effects`** modela los efectos con vencimiento. `last_processed_at` permite que el riego automático sea idempotente.
- **`purchases` e `item_uses`** son registros históricos y de idempotencia: la pareja `(user_id, idempotency_key)` es única, por lo que una misma llave nunca genera dos operaciones.
- **Historial:** `trees.user_id`, `purchases.user_id` e `item_uses.user_id` usan `RESTRICT`; un usuario con historial no puede borrarse.
- Las tablas `personal_access_tokens`, `sessions`, `cache`, `jobs` y similares son de infraestructura de Laravel y no se muestran.
