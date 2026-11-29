<?php

namespace Tests\Feature;

use App\Models\Anotacion;
use App\Models\Receta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnotacionTest extends TestCase
{

    use RefreshDatabase;
    /** Datos válidos para crear una nota; cada test puede cambiar lo que necesite */

    private function datosValidos(array $cambios = []): array
    {
        return array_merge([
            'texto' => 'Me salió muy bien, la próxima vez con menos sal',
            'valoracion' => 4,
            'fecha_prueba' => '2026-11-20'
        ], $cambios);
    }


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
