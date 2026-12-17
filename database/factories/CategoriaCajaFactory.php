<?php

namespace Database\Factories;

use App\Models\CategoriaCaja;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CategoriaCaja>
 */
class CategoriaCajaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->unique()->words(2, true),
            'tipo' => fake()->randomElement([CategoriaCaja::TIPO_INGRESO, CategoriaCaja::TIPO_SALIDA]),
            'descripcion' => fake()->optional()->sentence(),
            'estado' => true,
        ];
    }

    public function ingreso(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tipo' => CategoriaCaja::TIPO_INGRESO,
        ]);
    }

    public function salida(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tipo' => CategoriaCaja::TIPO_SALIDA,
        ]);
    }

    public function inactiva(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => false,
        ]);
    }
}
