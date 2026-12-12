<?php

namespace Tests\Feature;

use App\Enums\AnioCursada;
use App\Enums\EstadoTif;
use App\Enums\Rol;
use App\Models\Tecnologia;
use App\Models\Tif;
use App\Models\User;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Repositorio académico de TIF (Jira SCRUM-34 a SCRUM-40, HU 24 a HU 30). */
class RepositorioTifTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolSeeder::class);
    }

    /** Los alumnos de prueba son de segundo año, salvo que se pida otro. */
    private function usuario(Rol $rol, AnioCursada $anio = AnioCursada::Segundo): User
    {
        return $rol === Rol::Alumno
            ? User::factory()->alumno($anio)->create()
            : User::factory()->conRol($rol)->create();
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
            'tecnologias' => 'Laravel, MySQL, laravel',
            'palabras_clave' => 'turnos, comedor',
            'repositorio_url' => 'https://github.com/eleven/turnos',
            'documentacion_url' => '',
        ], $cambios);
    }

    // ------------------------------------------------- SCRUM-34 · Consulta (HU 24)

    public function test_un_invitado_es_enviado_al_login(): void
    {
        $this->get(route('tif.index'))->assertRedirect(route('login'));
    }

    public function test_alumnos_de_segundo_y_profesores_ven_solo_los_tif_publicados(): void
    {
        Tif::factory()->publicado()->create(['titulo' => 'Trabajo Publicado']);
        Tif::factory()->create(['titulo' => 'Trabajo Pendiente']);
        Tif::factory()->rechazado()->create(['titulo' => 'Trabajo Rechazado']);

        foreach ([$this->usuario(Rol::Alumno), $this->usuario(Rol::Profesor)] as $usuario) {
            $this->actingAs($usuario)->get(route('tif.index'))
                ->assertOk()
                ->assertSee('Trabajo Publicado')
                ->assertDontSee('Trabajo Pendiente')
                ->assertDontSee('Trabajo Rechazado');
        }
    }

    public function test_el_repositorio_no_se_muestra_a_alumnos_de_primero_ni_a_personal(): void
    {
        Tif::factory()->publicado()->create(['titulo' => 'Trabajo Publicado']);

        $this->actingAs($this->usuario(Rol::Alumno, AnioCursada::Primero))->get(route('tif.index'))->assertForbidden();
        $this->actingAs($this->usuario(Rol::Administrador))->get(route('tif.index'))->assertForbidden();
        $this->actingAs($this->usuario(Rol::Preceptor))->get(route('tif.index'))->assertForbidden();
    }

    public function test_sin_trabajos_publicados_se_muestra_un_mensaje(): void
    {
        Tif::factory()->create();

        $this->actingAs($this->usuario(Rol::Alumno))->get(route('tif.index'))
            ->assertOk()
            ->assertSee('Todavía no hay trabajos publicados');
    }

    // ------------------------------------------------- SCRUM-35 · Búsqueda (HU 25)

    public function test_busca_por_titulo_palabras_clave_y_tecnologia(): void
    {
        Tif::factory()->publicado()->conTecnologias(['Flutter'])->create(['titulo' => 'App de comedor', 'palabras_clave' => 'turnos']);
        Tif::factory()->publicado()->conTecnologias(['Laravel'])->create(['titulo' => 'Biblioteca digital', 'palabras_clave' => 'apuntes']);
        Tif::factory()->conTecnologias(['Flutter'])->create(['titulo' => 'Comedor oculto', 'palabras_clave' => 'turnos']);

        $alumno = $this->usuario(Rol::Alumno);

        $this->actingAs($alumno)->get(route('tif.index', ['q' => 'comedor']))
            ->assertSee('App de comedor')->assertDontSee('Biblioteca digital')->assertDontSee('Comedor oculto');
        $this->actingAs($alumno)->get(route('tif.index', ['q' => 'apuntes']))
            ->assertSee('Biblioteca digital')->assertDontSee('App de comedor');
        $this->actingAs($alumno)->get(route('tif.index', ['q' => 'flutter']))
            ->assertSee('App de comedor')->assertDontSee('Comedor oculto');
    }

    public function test_sin_coincidencias_se_informa(): void
    {
        Tif::factory()->publicado()->create();

        $this->actingAs($this->usuario(Rol::Alumno))->get(route('tif.index', ['q' => 'zzz-inexistente']))
            ->assertOk()
            ->assertSee('No encontramos trabajos que coincidan');
    }

    // ------------------------------------------------- SCRUM-36 · Filtros (HU 26)

    public function test_los_filtros_se_combinan(): void
    {
        Tif::factory()->publicado()->conTecnologias(['Laravel'])->create(['titulo' => 'Coincide', 'cohorte' => 2024, 'tutor' => 'Laura Díaz']);
        Tif::factory()->publicado()->conTecnologias(['Laravel'])->create(['titulo' => 'Otra cohorte', 'cohorte' => 2023, 'tutor' => 'Laura Díaz']);
        Tif::factory()->publicado()->conTecnologias(['React'])->create(['titulo' => 'Otra tecnologia', 'cohorte' => 2024, 'tutor' => 'Laura Díaz']);
        Tif::factory()->publicado()->conTecnologias(['Laravel'])->create(['titulo' => 'Otro tutor', 'cohorte' => 2024, 'tutor' => 'Carlos Ruiz']);

        $laravel = Tecnologia::where('nombre', 'Laravel')->first();

        $this->actingAs($this->usuario(Rol::Profesor))
            ->get(route('tif.index', ['cohorte' => 2024, 'tecnologia' => $laravel->id, 'tutor' => 'Laura Díaz']))
            ->assertOk()
            ->assertSee('Coincide')
            ->assertDontSee('Otra cohorte')
            ->assertDontSee('Otra tecnologia')
            ->assertDontSee('Otro tutor')
            ->assertSee('Quitar filtros');
    }

    public function test_los_filtros_no_ofrecen_datos_de_trabajos_no_publicados(): void
    {
        Tif::factory()->publicado()->create(['tutor' => 'Tutor Visible']);
        Tif::factory()->create(['tutor' => 'Tutor Oculto']);

        $this->actingAs($this->usuario(Rol::Alumno))->get(route('tif.index'))
            ->assertSee('Tutor Visible')
            ->assertDontSee('Tutor Oculto');
    }

    // ------------------------------------- SCRUM-37 y SCRUM-38 · Ficha y enlaces

    public function test_la_ficha_muestra_los_datos_y_los_enlaces(): void
    {
        $tif = Tif::factory()->publicado()->conTecnologias(['Laravel'])->create([
            'titulo' => 'Sistema de turnos',
            'integrantes' => "Ana Pérez\nLuis Gómez",
            'tutor' => 'Laura Díaz',
            'repositorio_url' => 'https://github.com/eleven/turnos',
            'documentacion_url' => null,
        ]);

        $this->actingAs($this->usuario(Rol::Alumno))->get(route('tif.show', ['tif' => $tif, 'q' => 'turnos']))
            ->assertOk()
            ->assertSee('Sistema de turnos')
            ->assertSee('Ana Pérez')
            ->assertSee('Laura Díaz')
            ->assertSee('Laravel')
            ->assertSee('href="https://github.com/eleven/turnos"', false)
            ->assertSee('No hay enlace registrado')
            ->assertSee(route('tif.index', ['q' => 'turnos']), false)
            ->assertDontSee('Revisión');
    }

    public function test_la_ficha_tolera_campos_vacios_y_no_enlaza_direcciones_invalidas(): void
    {
        $tif = Tif::factory()->publicado()->create([
            'descripcion' => null,
            'integrantes' => null,
            'tutor' => null,
            'cohorte' => null,
            'palabras_clave' => null,
            'repositorio_url' => 'javascript:alert(1)',
        ]);

        $this->actingAs($this->usuario(Rol::Alumno))->get(route('tif.show', ['tif' => $tif]))
            ->assertOk()
            ->assertSee('Sin información registrada')
            ->assertDontSee('javascript:alert(1)', false);
    }

    public function test_un_tif_no_publicado_solo_lo_ven_su_autor_y_los_profesores(): void
    {
        $autor = $this->usuario(Rol::Alumno);
        $tif = Tif::factory()->create(['creado_por' => $autor->id]);

        $this->actingAs($autor)->get(route('tif.show', ['tif' => $tif]))->assertOk()->assertSee('Pendiente de revisión');
        $this->actingAs($this->usuario(Rol::Profesor))->get(route('tif.show', ['tif' => $tif]))->assertOk();
        $this->actingAs($this->usuario(Rol::Alumno))->get(route('tif.show', ['tif' => $tif]))->assertForbidden();
        $this->actingAs($this->usuario(Rol::Administrador))->get(route('tif.show', ['tif' => $tif]))->assertForbidden();
        $this->actingAs($this->usuario(Rol::Alumno))->get(route('tif.show', ['tif' => Tif::factory()->rechazado()->create()]))
            ->assertForbidden();
    }

    // ------------------------------------------- SCRUM-39 · Carga y corrección por el alumno

    public function test_alumno_de_segundo_sube_su_tif_y_queda_pendiente(): void
    {
        $alumno = $this->usuario(Rol::Alumno);

        $this->actingAs($alumno)->post(route('tif.store'), $this->datosValidos())
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $tif = Tif::firstOrFail();
        $this->assertSame(EstadoTif::Pendiente, $tif->estado);
        $this->assertSame($alumno->id, $tif->creado_por);
        $this->assertNull($tif->documentacion_url);
        $this->assertSame(['Laravel', 'MySQL'], $tif->tecnologias->pluck('nombre')->all());
    }

    public function test_solo_alumnos_de_segundo_suben_un_tif(): void
    {
        $this->actingAs($this->usuario(Rol::Alumno, AnioCursada::Primero))->get(route('tif.create'))->assertForbidden();
        $this->actingAs($this->usuario(Rol::Alumno, AnioCursada::Primero))->post(route('tif.store'), $this->datosValidos())
            ->assertForbidden();
        $this->assertDatabaseCount('tifs', 0);
    }

    public function test_valida_los_campos_obligatorios_y_los_enlaces(): void
    {
        $this->actingAs($this->usuario(Rol::Alumno))
            ->post(route('tif.store'), $this->datosValidos([
                'titulo' => '',
                'integrantes' => " \n ",
                'cohorte' => 'abc',
                'repositorio_url' => 'github.com/sin-esquema',
            ]))
            ->assertSessionHasErrors(['titulo', 'integrantes', 'cohorte', 'repositorio_url']);

        $this->assertDatabaseCount('tifs', 0);
    }

    public function test_el_autor_corrige_su_tif_pendiente_y_se_refleja_en_la_ficha(): void
    {
        $autor = $this->usuario(Rol::Alumno);
        $tif = Tif::factory()->create(['creado_por' => $autor->id]);

        $this->actingAs($autor)->put(route('tif.update', ['tif' => $tif]), $this->datosValidos(['titulo' => 'Título corregido']))
            ->assertRedirect(route('tif.show', ['tif' => $tif, 'desde' => 'gestion']));

        $this->assertSame('Título corregido', $tif->fresh()->titulo);
        $this->actingAs($this->usuario(Rol::Profesor))->get(route('tif.show', ['tif' => $tif]))->assertSee('Título corregido');
    }

    public function test_corregir_un_tif_rechazado_lo_vuelve_a_dejar_pendiente(): void
    {
        $autor = $this->usuario(Rol::Alumno);
        $tif = Tif::factory()->rechazado()->create(['creado_por' => $autor->id]);

        $this->actingAs($autor)->put(route('tif.update', ['tif' => $tif]), $this->datosValidos());

        $tif->refresh();
        $this->assertSame(EstadoTif::Pendiente, $tif->estado);
        $this->assertNull($tif->motivo_rechazo);
    }

    public function test_nadie_corrige_un_tif_ajeno_ni_uno_ya_publicado(): void
    {
        $autor = $this->usuario(Rol::Alumno);
        $tifAjeno = Tif::factory()->create(['creado_por' => $autor->id]);
        $tifPublicado = Tif::factory()->publicado()->create(['creado_por' => $autor->id]);
        $tituloAjeno = $tifAjeno->titulo;
        $tituloPublicado = $tifPublicado->titulo;

        $this->actingAs($this->usuario(Rol::Alumno))->put(route('tif.update', ['tif' => $tifAjeno]), $this->datosValidos())
            ->assertForbidden();
        $this->actingAs($autor)->put(route('tif.update', ['tif' => $tifPublicado]), $this->datosValidos())
            ->assertForbidden();

        $this->assertSame($tituloAjeno, $tifAjeno->fresh()->titulo);
        $this->assertSame($tituloPublicado, $tifPublicado->fresh()->titulo);
    }

    public function test_personal_y_profesores_no_cargan_tifs(): void
    {
        $tif = Tif::factory()->create();

        foreach ([Rol::Administrador, Rol::Preceptor, Rol::Profesor] as $rol) {
            $usuario = $this->usuario($rol);
            $this->actingAs($usuario)->get(route('tif.create'))->assertForbidden();
            $this->actingAs($usuario)->post(route('tif.store'), $this->datosValidos())->assertForbidden();
            $this->actingAs($usuario)->put(route('tif.update', ['tif' => $tif]), $this->datosValidos())->assertForbidden();
        }

        $this->assertDatabaseCount('tifs', 1);
    }

    // --------------------------------------------------- SCRUM-40 · Revisión por profesores

    public function test_solo_profesores_acceden_a_la_bandeja_de_revision(): void
    {
        $this->actingAs($this->usuario(Rol::Alumno))->get(route('tif.gestion.index'))->assertForbidden();
        $this->actingAs($this->usuario(Rol::Administrador))->get(route('tif.gestion.index'))->assertForbidden();
        $this->actingAs($this->usuario(Rol::Preceptor))->get(route('tif.gestion.index'))->assertForbidden();
        $this->actingAs($this->usuario(Rol::Profesor))->get(route('tif.gestion.index'))->assertOk();
    }

    public function test_el_profesor_ve_los_pendientes_y_aprueba_que_pasa_al_repositorio(): void
    {
        $profesor = $this->usuario(Rol::Profesor);
        $tif = Tif::factory()->create(['titulo' => 'Para revisar']);

        $this->actingAs($profesor)->get(route('tif.gestion.index', ['estado' => 'pendiente']))
            ->assertOk()->assertSee('Para revisar');

        $this->actingAs($profesor)->post(route('tif.aprobar', ['tif' => $tif]))->assertRedirect();

        $tif->refresh();
        $this->assertSame(EstadoTif::Publicado, $tif->estado);
        $this->assertSame($profesor->id, $tif->revisado_por);
        $this->actingAs($this->usuario(Rol::Alumno))->get(route('tif.index'))->assertSee('Para revisar');
    }

    public function test_el_profesor_rechaza_con_devolucion_y_el_autor_la_ve(): void
    {
        $autor = $this->usuario(Rol::Alumno);
        $tif = Tif::factory()->create(['creado_por' => $autor->id]);

        $this->actingAs($this->usuario(Rol::Profesor))->post(route('tif.rechazar', ['tif' => $tif]), ['motivo' => ' '])
            ->assertSessionHasErrors('motivo');

        $this->actingAs($this->usuario(Rol::Profesor))
            ->post(route('tif.rechazar', ['tif' => $tif]), ['motivo' => 'Falta describir la metodología.'])
            ->assertSessionHasNoErrors();

        $tif->refresh();
        $this->assertSame(EstadoTif::Rechazado, $tif->estado);
        $this->assertSame('Falta describir la metodología.', $tif->motivo_rechazo);
        $this->actingAs($autor)->get(route('tif.show', ['tif' => $tif]))->assertSee('Falta describir la metodología.');
    }

    public function test_el_profesor_retira_un_tif_publicado_con_motivo(): void
    {
        $profesor = $this->usuario(Rol::Profesor);
        $tif = Tif::factory()->publicado()->create(['titulo' => 'A retirar']);

        $this->actingAs($profesor)->post(route('tif.rechazar', ['tif' => $tif]), ['motivo' => 'Enlaces caídos.'])
            ->assertSessionHasNoErrors();

        $tif->refresh();
        $this->assertSame(EstadoTif::Rechazado, $tif->estado);
        $this->assertNull($tif->publicado_en);
        $this->actingAs($this->usuario(Rol::Alumno))->get(route('tif.index'))->assertDontSee('A retirar');
    }

    public function test_un_tif_rechazado_no_se_puede_aprobar_sin_corregirlo(): void
    {
        $tif = Tif::factory()->rechazado()->create();

        $this->actingAs($this->usuario(Rol::Profesor))->post(route('tif.aprobar', ['tif' => $tif]))->assertForbidden();
        $this->assertSame(EstadoTif::Rechazado, $tif->fresh()->estado);
    }

    public function test_solo_profesores_revisan(): void
    {
        $tif = Tif::factory()->create();

        foreach ([Rol::Alumno, Rol::Administrador, Rol::Preceptor] as $rol) {
            $usuario = $this->usuario($rol);
            $this->actingAs($usuario)->post(route('tif.aprobar', ['tif' => $tif]))->assertForbidden();
            $this->actingAs($usuario)->post(route('tif.rechazar', ['tif' => $tif]), ['motivo' => 'x'])->assertForbidden();
        }

        $this->assertSame(EstadoTif::Pendiente, $tif->fresh()->estado);
    }
}
