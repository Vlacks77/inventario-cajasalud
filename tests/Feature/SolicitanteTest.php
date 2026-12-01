<?php

namespace Tests\Feature;

use App\Models\Solicitante;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SolicitanteTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_autenticado_no_puede_acceder_a_solicitantes(): void
    {
        $response = $this->getJson('/api/solicitantes');
        $response->assertStatus(401);

        $responsePost = $this->postJson('/api/solicitantes', ['nombre' => 'Dra. Ana Pérez']);
        $responsePost->assertStatus(401);
    }

    public function test_usuario_puede_crear_y_listar_solicitantes(): void
    {
        $user = User::factory()->create([
            'username' => 'admin_user1',
            'role' => 'admin'
        ]);

        // Crear solicitante
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/solicitantes', [
            'nombre' => 'Dra. Ana Pérez',
            'cargo' => 'Médico General',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('solicitante.nombre', 'Dra. Ana Pérez')
            ->assertJsonPath('solicitante.cargo', 'Médico General');

        $this->assertDatabaseHas('solicitantes', [
            'nombre' => 'Dra. Ana Pérez',
            'cargo' => 'Médico General',
        ]);

        // Listar
        $listResponse = $this->actingAs($user, 'sanctum')->getJson('/api/solicitantes');
        $listResponse->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonPath('0.nombre', 'Dra. Ana Pérez');
    }

    public function test_busqueda_filtra_solicitantes_por_nombre_o_cargo(): void
    {
        $user = User::factory()->create([
            'username' => 'admin_user2',
            'role' => 'admin'
        ]);

        Solicitante::create(['nombre' => 'Dr. Carlos Mendoza', 'cargo' => 'Pediatra']);
        Solicitante::create(['nombre' => 'Lic. María Gomez', 'cargo' => 'Enfermera Jefa']);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/solicitantes?buscar=carlos');
        $response->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonPath('0.nombre', 'Dr. Carlos Mendoza');

        $responseCargo = $this->actingAs($user, 'sanctum')->getJson('/api/solicitantes?buscar=enfermera');
        $responseCargo->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonPath('0.nombre', 'Lic. María Gomez');
    }

    public function test_no_permite_duplicados_mismo_nombre(): void
    {
        $user = User::factory()->create([
            'username' => 'admin_user3',
            'role' => 'admin'
        ]);

        Solicitante::create(['nombre' => 'Dra. Laura Flores', 'cargo' => 'Cirujano']);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/solicitantes', [
            'nombre' => 'dra. laura flores',
            'cargo' => 'Otro cargo',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['nombre']);
    }
}
