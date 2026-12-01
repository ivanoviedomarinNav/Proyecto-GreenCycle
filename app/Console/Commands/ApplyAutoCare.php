<?php

namespace App\Console\Commands;

use App\Models\ActiveEffect;
use App\Models\Item;
use App\Services\AutoCareService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class ApplyAutoCare extends Command
{
    protected $signature = 'trees:auto-care';

    protected $description = 'Aplica los cuidados del riego automático que ya debieron ocurrir (idempotente).';

    public function handle(AutoCareService $autoCare): int
    {
        $treeIds = ActiveEffect::query()
            ->whereNotNull('tree_id')
            ->whereHas('item', fn (Builder $q) => $q->where('effect_type', Item::AUTO_WATER))
            ->pending()
            ->distinct()
            ->pluck('tree_id');

        $applied = 0;
        foreach ($treeIds as $treeId) {
            $applied += $autoCare->sync($treeId);
        }

        $this->info("Árboles revisados: {$treeIds->count()} · Cuidados aplicados: $applied");

        return self::SUCCESS;
    }
}
