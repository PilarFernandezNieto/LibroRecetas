<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Categoria;
use App\Models\Dificultad;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Receta>
 */
class RecetaFactory extends Factory
{

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->unique()->sentence(3),
            'intro' => fake()->sentence(),
            'instrucciones' => '<p>' . fake()->paragraph() . '</p>',
            'tiempo' => '30 minutos',
            'comensales' => fake()->numberBetween(1, 8),
            'origen' => fake()->randomElement(['Facebook', 'Instagram', 'YouTube', 'Un libro']),
            'categoria_id' => Categoria::factory(),
            'dificultad_id' => Dificultad::factory()
        ];
    }
}
