<?php

namespace Tests\Feature;

use App\Enums\AnioCursada;
use App\Enums\Rol;
use App\Models\User;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModoOscuroTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolSeeder::class);
    }

    public function test_el_selector_desplegable_de_tema_aparece_en_la_tuerquita_y_en_configuracion(): void
    {
        $alumno = User::factory()->alumno(AnioCursada::Primero)->create();

        foreach (['/inicio', '/calendario', '/avisos'] as $ruta) {
            $respuesta = $this->actingAs($alumno)->get($ruta)->assertOk();

            $respuesta->assertSee('window.ElevenTema', false);
            $respuesta->assertSee('id="selector-tema-menu"', false);
            $respuesta->assertSee('<option value="sistema">Según dispositivo</option>', false);
            $respuesta->assertSee('<option value="claro">Claro</option>', false);
            $respuesta->assertSee('<option value="oscuro">Oscuro</option>', false);
        }

        $config = $this->actingAs($alumno)->get('/configuracion')->assertOk();
        $config->assertSee('id="selector-tema-menu"', false);
        $config->assertSee('id="selector-tema-config"', false);
    }

    public function test_las_vistas_publicas_y_paginas_de_error_cargan_el_motor_de_tema(): void
    {
        foreach (['/login', '/registro', '/olvide-password'] as $ruta) {
            $this->get($ruta)
                ->assertOk()
                ->assertSee('window.ElevenTema', false)
                ->assertSee("STORAGE_KEY = 'eleven-tema'", false);
        }

        $this->get('/no-existe')
            ->assertNotFound()
            ->assertSee('window.ElevenTema', false);
    }
}
