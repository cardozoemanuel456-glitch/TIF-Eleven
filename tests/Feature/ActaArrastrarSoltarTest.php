<?php

namespace Tests\Feature;

use App\Enums\Rol;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaUsuarios;
use Tests\TestCase;

/**
 * Zonas de arrastrar y soltar en la carga del acta y la planilla.
 */
class ActaArrastrarSoltarTest extends TestCase
{
    use CreaUsuarios, RefreshDatabase;

    public function test_la_subida_muestra_una_zona_de_arrastre_para_el_acta_y_para_la_planilla(): void
    {
        $preceptor = $this->crearUsuario(Rol::Preceptor);

        $respuesta = $this->actingAs($preceptor)
            ->get('/actas/subir')
            ->assertOk()
            ->assertSee('Arrastrá el archivo acá')
            ->assertSee('name="acta_pdf"', false)
            ->assertSee('name="planilla"', false);

        $this->assertSame(2, substr_count($respuesta->getContent(), 'data-zona-archivo'));
    }

    public function test_las_zonas_de_arrastre_conservan_las_extensiones_permitidas(): void
    {
        $preceptor = $this->crearUsuario(Rol::Preceptor);

        $this->actingAs($preceptor)
            ->get('/actas/subir')
            ->assertOk()
            ->assertSee('accept=".pdf,application/pdf"', false)
            ->assertSee('accept=".xlsx"', false);
    }
}
