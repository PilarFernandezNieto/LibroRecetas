<?php

namespace Tests\Feature;

use App\Models\Anotacion;
use App\Models\Receta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AnotacionTest extends TestCase
{

    use RefreshDatabase;
    /** DATOS VÁLIDOS para crear una nota; cada test puede cambiar lo que necesite */
    private function datosValidos(array $cambios = []): array
    {
        return array_merge([
            'texto' => 'Me salió muy bien, la próxima vez con menos sal',
            'valoracion' => 4,
            'fecha_prueba' => '2026-11-20'
        ], $cambios);
    }

    /* DATOS NO VÁLIDOS: casos que la validación debe rechazar: [campo, valor] */
    public static function datosNoValidos(): array
    {
        return [
            'texto vacío' => ['texto', ''],
            'texto de más de 2000 caracteres' => ['texto', str_repeat('a', 2001)],
            'sin valoración' => ['valoracion', null],
            'valoración 0' => ['valoracion', 0],
            'valoración 6' => ['valoracion', 6],
            'valoración negativa' => ['valoracion', -1],
            'valoración con decimales' => ['valoracion', 3.5],
            'valoración que no es un número' => ['valoracion', 'mucho'],
            'sin fecha' => ['fecha_prueba', null],
            'fecha que no es una fecha' => ['fecha_prueba', 'no-es-una-fecha'],
            'fecha futura' => ['fecha_prueba', ' 2999-01-01']
        ];
    }
    /** VALORES EN EL LÍMITE DE LO PERMITIDO, que deben aceptarse */
    public static function valoresLimiteValidos(): array
    {
        return [
            'valoracion mínima (1' => ['valoracion', 1],
            'valoración máxima (5)' => ['valoracion', 5],
            'texto de 2000 caracteres justos' => ['texto', str_repeat('a', 2000)]
        ];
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
    #[DataProvider('datosNoValidos')]
    public function test_no_se_crea_una_nota_con_datos_no_validos(string $campo, mixed $valor): void
    {

        $receta = Receta::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson(
            "/api/recetas/{$receta->slug}/anotaciones",
            $this->datosValidos([$campo => $valor]),
        );
        $response->assertUnprocessable();
        $response->assertJsonValidationErrors($campo);
        $this->assertDatabaseCount('anotaciones', 0);
    }
    #[DataProvider('valoresLimiteValidos')]
    public function test_se_aceptan_los_valores_limite(string $campo, mixed $valor): void
    {
        $receta = Receta::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson(
            "/api/recetas/{$receta->slug}/anotaciones",
            $this->datosValidos([$campo => $valor]),
        );
        $response->assertCreated();
        $this->assertDatabaseCount('anotaciones', 1);
    }

    public function test_el_autor_puede_editar_su_nota(): void
    {
        $anotacion = Anotacion::factory()->create();
        Sanctum::actingAs($anotacion->user);

        $response = $this->putJson("/api/anotaciones/{$anotacion->id}", $this->datosValidos(['texto' => 'Texto corregido']));

        $response->assertOk();
        $this->assertDatabaseHas('anotaciones', [
            'id' => $anotacion->id,
            'texto' => 'Texto corregido'
        ]);
    }
    public function test_el_autor_puede_borrar_su_nota(): void
    {
        $anotacion = Anotacion::factory()->create();
        Sanctum::actingAs($anotacion->user);

        $response = $this->deleteJson("/api/anotaciones/{$anotacion->id}");

        $response->assertOk();
        $this->assertModelMissing($anotacion);
    }

    public function test_otro_usuario_no_puede_editar_en_nota_ajena(): void
    {
        $anotacion = Anotacion::factory()->create(['texto' => 'Texto original']);
        Sanctum::actingAs(User::factory()->create());

        $response = $this->putJson("/api/anotaciones/{$anotacion->id}", $this->datosValidos(['texto' => 'Intento de cambio']));

        $response->assertForbidden(); // 403
        $this->assertDatabaseHas('anotaciones', [
            'id' => $anotacion->id,
            'texto' => 'Texto original'
        ]);
    }

    public function test_otro_usuario_no_puede_borrar_nota_ajena(): void
    {
        $anotacion = Anotacion::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $response = $this->deleteJson("/api/anotaciones/{$anotacion->id}");

        $response->assertForbidden(); // 403
        $this->assertModelExists($anotacion);
    }

    public function test_un_admin_puede_editar_en_nota_ajena(): void
    {
        $anotacion = Anotacion::factory()->create(['texto' => 'Texto original']);
        Sanctum::actingAs(User::factory()->admin()->create());

        $response = $this->putJson("/api/anotaciones/{$anotacion->id}", $this->datosValidos(['texto' => 'Editado por el admin']));

        $response->assertOk();
        $this->assertDatabaseHas('anotaciones', [
            'id' => $anotacion->id,
            'texto' => 'Editado por el admin'
        ]);
    }

    public function test_un_admin_puede_borrar_nota_ajena(): void
    {
        $anotacion = Anotacion::factory()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $response = $this->deleteJson("/api/anotaciones/{$anotacion->id}");

        $response->assertOk();
        $this->assertModelMissing($anotacion);
    }
    public function test_un_invitado_no_puede_borrar_ni_editar_notas(): void
    {
        $anotacion = Anotacion::factory()->create();

        $response = $this->putJson("/api/anotaciones/{$anotacion->id}", $this->datosValidos())->assertUnauthorized();
        $response = $this->deleteJson("/api/anotaciones/{$anotacion->id}")->assertUnauthorized();

        $this->assertModelExists($anotacion);
    }

    public function test_borrar_una_receta_borra_sus_notas(): void
    {
        $receta = Receta::factory()->create();
        Anotacion::factory()->count(2)->create(['receta_id' => $receta->id]);

        $receta->delete();

        $this->assertDatabaseCount('anotaciones', 0);
    }

    public function test_la_ficha_devuelve_la_media_y_el_numero_de_notas(): void
    {
        $receta = Receta::factory()->create();
        Anotacion::factory()->create(['receta_id' => $receta->id, 'valoracion' => 4]);
        Anotacion::factory()->create(['receta_id' => $receta->id, 'valoracion' => 5]);

        $response = $this->getJson("/api/recetas/{$receta->slug}");

        $response->assertOk();
        $response->assertJsonPath('anotaciones_count', 2);
        $this->assertEquals(4.5, (float) $response->json('anotaciones_avg_valoracion'));
    }

    public function test_una_receta_sin_notas_tiene_la_media_vacia(): void
    {
        // Preparar
        $receta = Receta::factory()->create();


        // Actuar
        $response = $this->getJson("/api/recetas/{$receta->slug}");

        // Comprobar
        $response->assertOk();
        $response->assertJsonPath('anotaciones_count', 0);
        $response->assertJsonPath('anotaciones_avg_valoracion', null);
    }

    public function test_el_listado_de_recetas_devuelve_la_media_de_cada_una(): void
    {
        $receta = Receta::factory()->create();
        Anotacion::factory()->create(['receta_id' => $receta->id, 'valoracion' => 2]);
        Anotacion::factory()->create(['receta_id' => $receta->id, 'valoracion' => 5]);

        $response = $this->getJson("/api/recetas");

        $response->assertOk();
        $response->assertJsonPath('data.0.anotaciones_count', 2);
        $this->assertEquals(3.5, (float) $response->json('data.0.anotaciones_avg_valoracion'));
    }
}
