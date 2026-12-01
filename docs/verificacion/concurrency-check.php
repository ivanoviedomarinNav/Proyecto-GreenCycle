<?php

/**
 * Verificación de concurrencia REAL (no se ejecuta en CI).
 *
 * Lanza varios procesos PHP a la vez contra la base de datos configurada en
 * `.env` y comprueba que cada operación crítica ocurre una sola vez:
 *
 *   php docs/verificacion/concurrency-check.php [procesos=8]
 *
 * - Usar SOLO con la rama `development` de Neon (se rechaza APP_ENV=production).
 *
 * - Crea usuarios temporales (`concurrency-*@example.test`) y los elimina al terminar.
 * - Requiere PostgreSQL (los bloqueos de fila no se prueban con SQLite) y haber
 *   ejecutado antes `php artisan migrate --seed`.
 *
 * Si `php` no está en el PATH del proceso hijo, define PHP_CMD (por ejemplo, PHP_CMD="php").
 */

use App\Exceptions\BusinessRuleException;
use App\Exceptions\TreeOnCooldownException;
use App\Models\ActiveEffect;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\ItemUse;
use App\Models\Purchase;
use App\Models\SeedType;
use App\Models\Tree;
use App\Models\User;
use App\Services\HarvestService;
use App\Services\ItemUseService;
use App\Services\ShopService;
use App\Services\TreeCareService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

// ---------------------------------------------------------------- trabajador
if (($argv[1] ?? '') === 'worker') {
    [, , $operation, $id, $startAt, $extra] = array_pad($argv, 6, null);

    while (microtime(true) < (float) $startAt) {
        usleep(200);
    }

    try {
        switch ($operation) {
            case 'harvest':
                app(HarvestService::class)->harvest(Tree::findOrFail((int) $id));
                echo "OK\n";
                break;
            case 'buy':
                app(ShopService::class)->purchase(User::findOrFail((int) $id), Item::where('effect_type', Item::ACCELERATOR)->firstOrFail(), null);
                echo "OK\n";
                break;
            case 'buy-key':
                $result = app(ShopService::class)->purchase(User::findOrFail((int) $id), Item::where('effect_type', Item::ACCELERATOR)->firstOrFail(), 'llave-concurrencia');
                echo $result['replayed'] ? "REPLAY\n" : "OK\n";
                break;
            case 'care':
                app(TreeCareService::class)->care(Tree::findOrFail((int) $id));
                echo "OK\n";
                break;
            case 'use-accelerator':
                $tree = Tree::findOrFail((int) $extra);
                app(ItemUseService::class)->use(User::findOrFail((int) $id), Item::where('effect_type', Item::ACCELERATOR)->firstOrFail(), $tree, null);
                echo "OK\n";
                break;
        }
    } catch (BusinessRuleException $e) {
        echo "RECHAZO {$e->errorCode}\n";
    } catch (TreeOnCooldownException) {
        echo "RECHAZO TREE_ON_COOLDOWN\n";
    } catch (Throwable $e) {
        echo 'ERROR '.get_class($e).': '.$e->getMessage()."\n";
    }

    exit(0);
}

// -------------------------------------------------------------- orquestador
if (app()->environment('production')) {
    fwrite(STDERR, "Se rechaza la ejecución: APP_ENV=production. Use la rama development de Neon.\n");
    exit(1);
}

if (DB::getDriverName() !== 'pgsql') {
    fwrite(STDERR, "Se requiere PostgreSQL: los bloqueos de fila no se prueban con SQLite.\n");
    exit(1);
}

$processes = max(2, (int) ($argv[1] ?? 8));
$php = getenv('PHP_CMD') ?: PHP_BINARY;

if (Item::where('effect_type', Item::ACCELERATOR)->doesntExist()) {
    fwrite(STDERR, "El catálogo está vacío. Ejecute primero: php artisan migrate --seed\n");
    exit(1);
}

/**
 * Lanza N procesos que arrancan en el mismo instante y devuelve el conteo de resultados.
 *
 * @return array<string, int>
 */
function fire(string $php, int $processes, string $operation, int $id, ?int $extra = null): array
{
    $startAt = microtime(true) + 4;
    $running = [];

    for ($i = 0; $i < $processes; $i++) {
        $command = [...explode(' ', $php), __FILE__, 'worker', $operation, (string) $id, (string) $startAt, (string) $extra];
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        $running[] = [$process, $pipes];
    }

    $results = [];
    foreach ($running as [$process, $pipes]) {
        $output = trim((string) stream_get_contents($pipes[1]));
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);
        $results[$output] = ($results[$output] ?? 0) + 1;
    }

    ksort($results);

    return $results;
}

$failures = 0;
$report = function (string $title, array $results, array $expectations) use (&$failures): void {
    echo "\n$title\n";
    foreach ($results as $result => $count) {
        echo "  $count x $result\n";
    }
    foreach ($expectations as $label => [$actual, $expected]) {
        $ok = $actual === $expected;
        $failures += $ok ? 0 : 1;
        echo '  '.($ok ? 'OK   ' : 'FALLO ')."$label: $actual (esperado $expected)\n";
    }
};

$userIds = [];
$basic = SeedType::where('is_starter', true)->firstOrFail();
$accelerator = Item::where('effect_type', Item::ACCELERATOR)->firstOrFail();

$makeUser = function (int $coins) use (&$userIds): User {
    $user = User::create([
        'name' => 'Concurrencia',
        'email' => 'concurrency-'.bin2hex(random_bytes(4)).'@example.test',
        'password' => 'no-se-usa-12345',
    ]);
    $user->forceFill(['coins' => $coins])->save();
    $userIds[] = $user->id;

    return $user;
};

try {
    // 1. Cosecha
    $user = $makeUser(0);
    $tree = $user->trees()->create(['seed_type_id' => $basic->id, 'nivel' => 10, 'salud' => 100, 'progreso' => 0, 'estado' => Tree::MATURE]);
    $results = fire($php, $processes, 'harvest', $tree->id);
    $report("1. $processes cosechas simultáneas del mismo árbol maduro", $results, [
        'cosechas exitosas' => [$results['OK'] ?? 0, 1],
        'monedas acreditadas' => [$user->fresh()->coins, $basic->monedas_cosecha],
        'estado final' => [$tree->fresh()->estado, Tree::HARVESTED],
    ]);

    // 2. Compra con saldo para una sola
    $user = $makeUser($accelerator->cost);
    $results = fire($php, $processes, 'buy', $user->id);
    $report("2. $processes compras simultáneas con saldo para una sola", $results, [
        'compras exitosas' => [$results['OK'] ?? 0, 1],
        'saldo final' => [$user->fresh()->coins, 0],
        'unidades en inventario' => [(int) Inventory::where('user_id', $user->id)->sum('quantity'), 1],
        'registros de compra' => [Purchase::where('user_id', $user->id)->count(), 1],
    ]);

    // 3. Misma llave de idempotencia
    $user = $makeUser($accelerator->cost * 10);
    $results = fire($php, $processes, 'buy-key', $user->id);
    $report("3. $processes compras simultáneas con la MISMA Idempotency-Key", $results, [
        'compras nuevas' => [$results['OK'] ?? 0, 1],
        'repeticiones sin cobro' => [$results['REPLAY'] ?? 0, $processes - 1],
        'saldo final' => [$user->fresh()->coins, $accelerator->cost * 9],
    ]);

    // 4. Cuidado manual
    $user = $makeUser(0);
    $tree = $user->trees()->create(['seed_type_id' => $basic->id, 'nivel' => 0, 'salud' => 100, 'progreso' => 0, 'estado' => Tree::ACTIVE]);
    $results = fire($php, $processes, 'care', $tree->id);
    $report("4. $processes cuidados manuales simultáneos del mismo árbol", $results, [
        'cuidados aplicados' => [$results['OK'] ?? 0, 1],
        'progreso final' => [$tree->fresh()->progreso, 1],
    ]);

    // 5. Efecto repetido
    $user = $makeUser(0);
    $tree = $user->trees()->create(['seed_type_id' => $basic->id, 'nivel' => 0, 'salud' => 100, 'progreso' => 0, 'estado' => Tree::ACTIVE]);
    Inventory::create(['user_id' => $user->id, 'item_id' => $accelerator->id, 'quantity' => $processes]);
    $results = fire($php, $processes, 'use-accelerator', $user->id, $tree->id);
    $report("5. $processes usos simultáneos del Acelerador sobre el mismo árbol", $results, [
        'efectos creados' => [ActiveEffect::where('tree_id', $tree->id)->count(), 1],
        'unidades restantes' => [(int) Inventory::where('user_id', $user->id)->value('quantity'), $processes - 1],
    ]);
} finally {
    // Limpieza de los datos temporales.
    ItemUse::whereIn('user_id', $userIds)->delete();
    ActiveEffect::whereIn('user_id', $userIds)->delete();
    Inventory::whereIn('user_id', $userIds)->delete();
    Purchase::whereIn('user_id', $userIds)->delete();
    Tree::whereIn('user_id', $userIds)->delete();
    User::whereIn('id', $userIds)->delete();
}

echo $failures === 0 ? "\nRESULTADO: todas las operaciones críticas ocurrieron una sola vez.\n" : "\nRESULTADO: $failures verificaciones fallaron.\n";
exit($failures === 0 ? 0 : 1);
