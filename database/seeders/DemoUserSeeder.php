<?php

namespace Database\Seeders;

use App\Models\SeedType;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    /**
     * Cuentas demo documentadas en el README, con datos para probar todos los
     * flujos. Es repetible: no duplica usuarios ni árboles.
     */
    public function run(): void
    {
        $basic = SeedType::where('name', 'Árbol básico')->first();

        $demo = $this->demoUser('UsuarioPrueba@gmail.com', 'UsuarioPr', 20);

        if ($basic !== null && $demo->trees()->doesntExist()) {
            // Árbol recién plantado, listo para cuidar.
            $this->tree($demo, $basic, ['nivel' => 0, 'progreso' => 0, 'salud' => 100]);
            // A un cuidado de madurar (nivel 9, progreso 4).
            $this->tree($demo, $basic, ['nivel' => 9, 'progreso' => 4, 'salud' => 80]);
            // Maduro: listo para cosechar.
            $this->tree($demo, $basic, ['nivel' => 10, 'progreso' => 0, 'salud' => 100, 'estado' => Tree::MATURE]);
        }

        // Segunda cuenta para comprobar que no se puede operar sobre árboles ajenos.
        $other = $this->demoUser('UsuarioDos@gmail.com', 'UsuarioDos', 0);

        if ($basic !== null && $other->trees()->doesntExist()) {
            $this->tree($other, $basic, ['nivel' => 0, 'progreso' => 0, 'salud' => 100]);
        }
    }

    private function demoUser(string $email, string $name, int $coins): User
    {
        $user = User::updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => 'Prueba123'],
        );

        if ($user->wasRecentlyCreated) {
            // `coins` no es asignable en masa a propósito: solo el servidor lo modifica.
            $user->forceFill(['coins' => $coins])->save();
        }

        return $user;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function tree(User $user, SeedType $seedType, array $attributes): void
    {
        $user->trees()->create(array_merge([
            'seed_type_id' => $seedType->id,
            'nivel' => 0,
            'salud' => 100,
            'progreso' => 0,
            'estado' => Tree::ACTIVE,
        ], $attributes));
    }
}
