<?php

namespace Tests\Feature;

use App\Enums\AnioCursada;
use App\Enums\EstadoSolicitudEdicion;
use App\Enums\EstadoTif;
use App\Enums\Rol;
use App\Models\SolicitudEdicionTif;
use App\Models\Tif;
use App\Models\User;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pedido del alumno para editar un TIF publicado, y su respuesta por parte de un profesor. */
class SolicitudEdicionTifTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolSeeder::class);
    }

    private function alumno(): User
    {
        return User::factory()->alumno(AnioCursada::Segundo)->create();
    }

    private function profesor(): User
    {
        return User::factory()->conRol(Rol::Profesor)->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function datosValidos(array $cambios = []): array
    {
        return array_merge([
            'titulo' => 'Sistema de turnos',
            'descripcion' => 'Gestión de turnos del comedor.',
            'integrantes' => "Ana Pérez\nLuis Gómez",
            'cohorte' => 2024,
            'tutor' => 'Laura Díaz',
            'tecnologias' => 'Laravel, MySQL',
            'palabras_clave' => 'turnos, comedor',
            'repositorio_url' => 'https://github.com/eleven/turnos',
            'documentacion_url' => '',
        ], $cambios);
    }

    public function test_el_autor_pide_editar_su_tif_publicado_y_queda_a_la_espera(): void
    {
        $autor = $this->alumno();
        $tif = Tif::factory()->publicado()->create(['creado_por' => $autor->id]);

        $this->actingAs($autor)
            ->post(route('tif.solicitar-edicion', ['tif' => $tif]), ['motivo' => 'Hay que actualizar las tecnologías.'])
            ->assertRedirect();

        $solicitud = SolicitudEdicionTif::where('tif_id', $tif->id)->first();
        $this->assertNotNull($solicitud);
        $this->assertSame(EstadoSolicitudEdicion::Pendiente, $solicitud->estado);
        $this->assertSame($autor->id, $solicitud->solicitado_por);
        $this->assertSame(EstadoTif::Publicado, $tif->fresh()->estado);
    }

    public function test_solo_se_pide_edicion_de_un_tif_publicado(): void
    {
        $autor = $this->alumno();
        $pendiente = Tif::factory()->create(['creado_por' => $autor->id]);

        $this->actingAs($autor)
            ->post(route('tif.solicitar-edicion', ['tif' => $pendiente]), ['motivo' => 'Cambios'])
            ->assertForbidden();

        $this->assertSame(0, SolicitudEdicionTif::count());
    }

    public function test_solo_el_autor_pide_la_edicion(): void
    {
        $tif = Tif::factory()->publicado()->create(['creado_por' => $this->alumno()->id]);

        $this->actingAs($this->alumno())
            ->post(route('tif.solicitar-edicion', ['tif' => $tif]), ['motivo' => 'Cambios'])
            ->assertForbidden();
    }

    public function test_no_se_abre_un_segundo_pedido_mientras_hay_uno_abierto(): void
    {
        $autor = $this->alumno();
        $tif = Tif::factory()->publicado()->create(['creado_por' => $autor->id]);
        $this->actingAs($autor)->post(route('tif.solicitar-edicion', ['tif' => $tif]), ['motivo' => 'Primero']);

        $this->actingAs($autor)
            ->post(route('tif.solicitar-edicion', ['tif' => $tif]), ['motivo' => 'Segundo'])
            ->assertForbidden();

        $this->assertSame(1, SolicitudEdicionTif::where('tif_id', $tif->id)->count());
    }

    public function test_el_motivo_del_pedido_es_obligatorio(): void
    {
        $autor = $this->alumno();
        $tif = Tif::factory()->publicado()->create(['creado_por' => $autor->id]);

        $this->actingAs($autor)
            ->from(route('tif.show', ['tif' => $tif]))
            ->post(route('tif.solicitar-edicion', ['tif' => $tif]), ['motivo' => '   '])
            ->assertSessionHasErrors('motivo');

        $this->assertSame(0, SolicitudEdicionTif::count());
    }

    public function test_aprobada_la_edicion_el_alumno_edita_una_vez_y_el_tif_vuelve_a_revision(): void
    {
        $autor = $this->alumno();
        $tif = Tif::factory()->publicado()->create(['creado_por' => $autor->id]);
        $this->actingAs($autor)->post(route('tif.solicitar-edicion', ['tif' => $tif]), ['motivo' => 'Cambio de tutor']);

        $this->actingAs($this->profesor())
            ->post(route('tif.aprobar-edicion', ['tif' => $tif]))
            ->assertRedirect();

        $this->assertSame(EstadoSolicitudEdicion::Aprobada, SolicitudEdicionTif::where('tif_id', $tif->id)->first()->estado);

        $this->actingAs($autor)->get(route('tif.edit', ['tif' => $tif]))->assertOk();
        $this->actingAs($autor)
            ->put(route('tif.update', ['tif' => $tif]), $this->datosValidos(['titulo' => 'Título nuevo']))
            ->assertRedirect();

        $tif->refresh();
        $this->assertSame('Título nuevo', $tif->titulo);
        $this->assertSame(EstadoTif::Pendiente, $tif->estado);
        $this->assertSame(EstadoSolicitudEdicion::Usada, SolicitudEdicionTif::where('tif_id', $tif->id)->first()->estado);

        $this->actingAs($autor)->get(route('tif.edit', ['tif' => $tif]))->assertForbidden();
        $this->actingAs($autor)
            ->put(route('tif.update', ['tif' => $tif]), $this->datosValidos(['titulo' => 'Otra vez']))
            ->assertForbidden();
    }

    public function test_sin_aprobacion_el_alumno_no_puede_editar_un_tif_publicado(): void
    {
        $autor = $this->alumno();
        $tif = Tif::factory()->publicado()->create(['creado_por' => $autor->id]);
        $this->actingAs($autor)->post(route('tif.solicitar-edicion', ['tif' => $tif]), ['motivo' => 'Cambios']);

        $this->actingAs($autor)->get(route('tif.edit', ['tif' => $tif]))->assertForbidden();
    }

    public function test_el_profesor_rechaza_el_pedido_con_devolucion_y_el_alumno_la_ve(): void
    {
        $autor = $this->alumno();
        $tif = Tif::factory()->publicado()->create(['creado_por' => $autor->id]);
        $this->actingAs($autor)->post(route('tif.solicitar-edicion', ['tif' => $tif]), ['motivo' => 'Cambios']);

        $this->actingAs($this->profesor())
            ->post(route('tif.rechazar-edicion', ['tif' => $tif]), ['motivo' => 'Terminá la revisión anterior primero.'])
            ->assertRedirect();

        $solicitud = SolicitudEdicionTif::where('tif_id', $tif->id)->first();
        $this->assertSame(EstadoSolicitudEdicion::Rechazada, $solicitud->estado);
        $this->assertSame('Terminá la revisión anterior primero.', $solicitud->respuesta);
        $this->assertSame(EstadoTif::Publicado, $tif->fresh()->estado);

        $this->actingAs($autor)
            ->get(route('tif.show', ['tif' => $tif]))
            ->assertOk()
            ->assertSee('Terminá la revisión anterior primero.')
            ->assertSee('Pedir edición');
        $this->actingAs($autor)->get(route('tif.edit', ['tif' => $tif]))->assertForbidden();
    }

    public function test_el_rechazo_de_un_pedido_exige_el_motivo(): void
    {
        $autor = $this->alumno();
        $tif = Tif::factory()->publicado()->create(['creado_por' => $autor->id]);
        $this->actingAs($autor)->post(route('tif.solicitar-edicion', ['tif' => $tif]), ['motivo' => 'Cambios']);

        $this->actingAs($this->profesor())
            ->from(route('tif.show', ['tif' => $tif]))
            ->post(route('tif.rechazar-edicion', ['tif' => $tif]), ['motivo' => ''])
            ->assertSessionHasErrors('motivo');

        $this->assertSame(EstadoSolicitudEdicion::Pendiente, SolicitudEdicionTif::where('tif_id', $tif->id)->first()->estado);
    }

    public function test_solo_profesores_responden_pedidos_y_solo_si_hay_uno_pendiente(): void
    {
        $autor = $this->alumno();
        $tif = Tif::factory()->publicado()->create(['creado_por' => $autor->id]);

        $this->actingAs($autor)->post(route('tif.aprobar-edicion', ['tif' => $tif]))->assertForbidden();
        $this->actingAs($autor)->post(route('tif.rechazar-edicion', ['tif' => $tif]), ['motivo' => 'No'])->assertForbidden();
        $this->actingAs($this->profesor())->post(route('tif.aprobar-edicion', ['tif' => $tif]))->assertForbidden();
    }

    public function test_la_bandeja_marca_los_tif_que_piden_edicion(): void
    {
        $autor = $this->alumno();
        $tif = Tif::factory()->publicado()->create(['creado_por' => $autor->id, 'titulo' => 'Trabajo con pedido']);
        $this->actingAs($autor)->post(route('tif.solicitar-edicion', ['tif' => $tif]), ['motivo' => 'Cambios']);

        $this->actingAs($this->profesor())
            ->get(route('tif.gestion.index'))
            ->assertOk()
            ->assertSee('Trabajo con pedido')
            ->assertSee('Pide edición');
    }

    public function test_otros_alumnos_no_ven_el_formulario_de_pedido(): void
    {
        $tif = Tif::factory()->publicado()->create(['creado_por' => $this->alumno()->id]);

        $this->actingAs($this->alumno())
            ->get(route('tif.show', ['tif' => $tif]))
            ->assertOk()
            ->assertDontSee('Pedir edición');
    }
}
