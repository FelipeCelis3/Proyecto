<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'correo' => fake()->unique()->safeEmail(),
            'password' => Hash::make('Temporal123'),
            'rol_id' => Role::query()->firstOrCreate(
                ['slug' => 'usuario'],
                ['nombre' => 'Usuario']
            )->id,
            'activo' => true,
            'debe_cambiar_password' => true,
            'ultimo_acceso' => null,
            'remember_token' => Str::random(10),
        ];
    }

    public function sinCambioObligatorio(): static
    {
        return $this->state(fn (array $attributes) => [
            'debe_cambiar_password' => false,
        ]);
    }

    public function inactivo(): static
    {
        return $this->state(fn (array $attributes) => [
            'activo' => false,
        ]);
    }
}
