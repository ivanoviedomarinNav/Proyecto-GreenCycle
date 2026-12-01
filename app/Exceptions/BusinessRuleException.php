<?php

namespace App\Exceptions;

use App\Models\Item;
use Carbon\CarbonInterface;
use Exception;
use Illuminate\Http\JsonResponse;

/**
 * Regla de negocio violada. Se responde como JSON con un código estable
 * (`code`) que el frontend puede interpretar sin leer el mensaje.
 */
class BusinessRuleException extends Exception
{
    /**
     * @param  array<string, mixed>  $extra
     */
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $httpStatus = 409,
        public readonly array $extra = [],
    ) {
        parent::__construct($message);
    }

    public static function treeNotHarvestable(string $status): self
    {
        return new self('TREE_NOT_HARVESTABLE', match ($status) {
            'HARVESTED' => 'Este árbol ya fue cosechado.',
            'DEAD' => 'Un árbol muerto no puede cosecharse.',
            default => 'El árbol aún no alcanzó la madurez y no puede cosecharse.',
        }, 409, ['status' => $status]);
    }

    public static function insufficientCoins(int $price, int $balance): self
    {
        return new self(
            'INSUFFICIENT_COINS',
            'Monedas insuficientes para realizar la compra.',
            422,
            ['price' => $price, 'coins' => $balance],
        );
    }

    public static function idempotencyKeyReused(): self
    {
        return new self(
            'IDEMPOTENCY_KEY_REUSED',
            'La llave de idempotencia ya se usó para otra operación.',
            409,
        );
    }

    public static function itemNotInInventory(Item $item): self
    {
        return new self(
            'ITEM_NOT_IN_INVENTORY',
            'No tienes este ítem en tu inventario.',
            409,
            ['item_id' => $item->id],
        );
    }

    public static function treeNotActive(string $status): self
    {
        return new self(
            'TREE_NOT_ACTIVE',
            'El ítem solo puede aplicarse a un árbol activo.',
            409,
            ['status' => $status],
        );
    }

    public static function effectAlreadyActive(Item $item, CarbonInterface $expiresAt): self
    {
        return new self(
            'EFFECT_ALREADY_ACTIVE',
            'Este efecto ya está vigente en el árbol seleccionado.',
            409,
            ['item_id' => $item->id, 'expires_at' => $expiresAt->toIso8601ZuluString()],
        );
    }

    public static function treeRequired(): self
    {
        return new self('TREE_REQUIRED', 'Este ítem requiere indicar un árbol (tree_id).', 422);
    }

    public static function treeLimitReached(int $max): self
    {
        return new self(
            'TREE_LIMIT_REACHED',
            "Alcanzaste el máximo de $max árboles activos. Cosecha alguno para plantar otro.",
            409,
            ['max_active_trees' => $max],
        );
    }

    /**
     * Es un error esperado del dominio: no se registra en el log.
     */
    public function report(): void
    {
        //
    }

    public function render(): JsonResponse
    {
        return response()->json(
            array_merge(['error' => $this->getMessage(), 'code' => $this->errorCode], $this->extra),
            $this->httpStatus,
        );
    }
}
