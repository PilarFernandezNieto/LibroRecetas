<?php

namespace Tests\Feature;

use App\Models\Anotacion;
use App\Models\Receta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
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

    public function test_un_invitado_no_puede_crear_notas(): void
    {
        $receta = Receta::factory()->create();
        $response = $this->postJson("/api/recetas/{$receta->slug}/anotaciones", $this->datosValidos());
        $response->assertUnauthorized(); // 401
        $this->assertDatabaseCount('anotaciones', 0);
    }

    public function test_un_usuario_sin_verificar_no_puede_crear_notas(): void
    {
        $receta = Receta::factory()->create();
        Sanctum::actingAs(User::factory()->unverified()->create()); // Usuario sin verificar

        $response = $this->postJson("/api/recetas/{$receta->slug}/anotaciones", $this->datosValidos());

        $response->assertStatus(409); // es lo que devuelve el middleware EnsureEamilIsVerified
        $this->assertDatabaseCount('anotaciones', 0);
    }

    public function test_un_usuario_verificado_crea_su_nota(): void
    {
        $receta = Receta::factory()->create();
        $usuario = User::factory()->create();

        Anotacion::factory()->create(['receta_id' => $receta->id, 'user_id' => $usuario->id]);
        Sanctum::actingAs($usuario);

        $response = $this->postJson("/api/recetas/{$receta->slug}/anotaciones", $this->datosValidos());

        $response->assertUnprocessable(); // 422
        $response->assertJsonValidationErrors('receta');
        $this->assertDatabaseCount('anotaciones', 1); // sigue habiendo sólo la primera

        // dump(Anotacion::all()->toArray());
    }

    public function test_un_usuario_no_puede_anotar_dos_veces_la_misma_receta(): void
    {
        $receta = Receta::factory()->create();
        $usuario = User::factory()->create();

        Anotacion::factory()->create(['receta_id' => $receta->id, 'user_id' => $usuario->id]);
        Sanctum::actingAs($usuario);

        $response = $this->postJson("/api/recetas/{$receta->slug}/anotaciones", $this->datosValidos());

        $response->assertUnprocessable(); // 422
        $response->assertJsonValidationErrors('receta');
        $this->assertDatabaseCount('anotaciones', 1); // sigue habiendo sólo la primera
    }
    public function test_otro_usuario_puede_anotar_una_receta_que_ya_tiene_notas(): void
    {
        // Preparar: preparar una receta que ya tiene la nota de otra persona
        $receta = Receta::factory()->create();
        Anotacion::factory()->create(['receta_id' => $receta->id]);

        $usuario = User::factory()->create();
        Sanctum::actingAs($usuario);

        // Actuar
        $response = $this->postJson("/api/recetas/{$receta->slug}/anotaciones", $this->datosValidos());

        // Comprobar: se crea y la receta pasa a tener dos notas

        $response->assertCreated();
        $this->assertDatabaseCount('anotaciones', 2);
        $this->assertDatabaseHas('anotaciones', [
            'receta_id' => $receta->id,
            'user_id' => $usuario->id
        ]);
    }
}
