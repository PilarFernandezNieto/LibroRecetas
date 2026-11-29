<?php

namespace Tests\Feature;

use App\Models\Anotacion;
use App\Models\Receta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnotacionTest extends TestCase
{

    use RefreshDatabase;
    /**
     * A basic feature test example.
     */
    public function test_el_listado_de_notas_es_publico(): void
    {
        // Preparar una receta con dos notas

        $receta = Receta::factory()->create();
        Anotacion::factory()->count(2)->create(['receta_id' => $receta->id]);

        // Actuar: pedir el listado sin iniciar sesión
        $response = $this->getJson("/api/recetas/{$receta->slug}/anotaciones");

        // Comprobar: responde 200 y devuelve las dos notas
        $response->assertOk();
        $response->assertJsonCount(2, 'data');
        $response->assertJsonMissingPath('data.0.autor.email'); // comprueba que el email del autor no llega en el json
    }
}
