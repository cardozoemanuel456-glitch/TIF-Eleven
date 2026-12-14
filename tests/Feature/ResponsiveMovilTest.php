<?php

namespace Tests\Feature;

use App\Enums\AnioCursada;
use App\Enums\Rol;
use App\Models\Aviso;
use App\Models\Tif;
use App\Models\User;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pruebas de regresión para la adaptación de vistas y componentes en dispositivos móviles. */
class ResponsiveMovilTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolSeeder::class);
    }

    public function test_el_calendario_incluye_estilos_y_etiquetas_adaptadas_a_movil(): void
    {
        $alumno = User::factory()->alumno(AnioCursada::Primero)->create();

        $this->actingAs($alumno)
            ->get(route('calendario.index'))
            ->assertOk()
            ->assertSee('.fc-header-toolbar .fc-toolbar-chunk:nth-child(2)', false)
            ->assertSee('textosBotonesCalendario', false)
            ->assertSee('windowResize', false)
            ->assertSee('overflow-hidden', false)
            ->assertSee('max-h-[90vh]', false);
    }

    public function test_el_formulario_de_tif_soporta_burbujas_de_palabras_clave_en_movil_y_modo_oscuro(): void
    {
        $alumno = User::factory()->alumno(AnioCursada::Segundo)->create();

        $this->actingAs($alumno)
            ->get(route('tif.create'))
            ->assertOk()
            ->assertSee('etiquetasPalabrasClave(', false)
            ->assertSee('enterkeyhint="done"', false)
            ->assertSee('procesarEntrada()', false)
            ->assertSee('Agregar', false)
            ->assertSee('data-campo-etiqueta', false)
            ->assertSee('data-contenedor-etiquetas', false)
            ->assertSee('html.dark input[data-campo-etiqueta]', false);

        $tif = Tif::factory()->create([
            'creado_por' => $alumno->id,
            'palabras_clave' => 'movil, usabilidad',
        ]);

        $this->actingAs($alumno)
            ->get(route('tif.edit', ['tif' => $tif]))
            ->assertOk()
            ->assertSee('etiquetasPalabrasClave(', false)
            ->assertSee('enterkeyhint="done"', false)
            ->assertSee('data-contenedor-etiquetas', false);
    }

    public function test_el_layout_tiene_navegacion_movil_colapsable_y_notificaciones_acotadas_al_viewport(): void
    {
        $alumno = User::factory()->alumno(AnioCursada::Segundo)->create();

        $this->actingAs($alumno)
            ->get(route('inicio'))
            ->assertOk()
            ->assertSee('aria-controls="menu-navegacion-movil"', false)
            ->assertSee('left-3 right-3 top-full', false)
            ->assertSee('<span class="barra-texto">Repositorio TIF</span>', false)
            ->assertSee('<svg class="h-5 w-5 shrink-0"', false);
    }

    public function test_las_fichas_de_avisos_y_alumnos_protegen_contra_desborde_en_movil(): void
    {
        $alumno = User::factory()->alumno(AnioCursada::Primero)->create();
        $aviso = Aviso::factory()->create();
        $preceptor = User::factory()->conRol(Rol::Preceptor)->create();

        $this->actingAs($alumno)
            ->get(route('avisos.show', $aviso))
            ->assertOk()
            ->assertSee('break-words [overflow-wrap:anywhere]', false);

        $this->actingAs($preceptor)
            ->get(route('alumnos.show', ['alumno' => $alumno]))
            ->assertOk()
            ->assertSee('grid-cols-1 gap-y-2 text-sm sm:grid-cols-[8rem_1fr]', false)
            ->assertSee('min-w-0 break-words', false);
    }
}
