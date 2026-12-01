<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Solo las semillas "starter" se pueden plantar libremente; las demás se obtienen en la tienda.
        Schema::table('seed_types', function (Blueprint $table) {
            $table->boolean('is_starter')->default(true)->after('monedas_cosecha');
        });

        // Catálogo: descripción, disponibilidad y (para la semilla especial) el tipo de semilla que planta.
        Schema::table('items', function (Blueprint $table) {
            $table->text('description')->nullable()->after('name');
            $table->boolean('is_active')->default(true)->after('duration_minutes');
            $table->foreignId('seed_type_id')->nullable()->after('is_active')->constrained()->nullOnDelete();
        });

        // Idempotencia de compras: la misma llave del mismo usuario nunca genera dos compras.
        Schema::table('purchases', function (Blueprint $table) {
            $table->string('idempotency_key', 64)->nullable()->after('price_paid');
            $table->unique(['user_id', 'idempotency_key']);
        });

        // Hasta qué instante ya se procesó el riego automático de un efecto.
        Schema::table('active_effects', function (Blueprint $table) {
            $table->timestamp('last_processed_at')->nullable()->after('expires_at');
        });

        // Registro de cada uso de ítem (auditoría + idempotencia del consumo).
        Schema::create('item_uses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('tree_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('active_effect_id')->nullable()->constrained('active_effects')->nullOnDelete();
            $table->string('idempotency_key', 64)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'idempotency_key']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_uses');

        Schema::table('active_effects', function (Blueprint $table) {
            $table->dropColumn('last_processed_at');
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'idempotency_key']);
            $table->dropColumn('idempotency_key');
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('seed_type_id');
            $table->dropColumn(['description', 'is_active']);
        });

        Schema::table('seed_types', function (Blueprint $table) {
            $table->dropColumn('is_starter');
        });
    }
};
