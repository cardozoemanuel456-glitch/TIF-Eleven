<?php

namespace Tests\Feature;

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

    private function usuario(Rol $rol): User
    {
        return $rol === Rol::Alumno
            ? User::factory()->alumno()->create()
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

    public function test_alumnos_y_profesores_ven_solo_los_tif_publicados(): void
    {
        Tif::factory()->publicado()->create(['titulo' => 'Trabajo Publicado']);
        Tif::factory()->create(['titulo' => 'Trabajo Pendiente']);
        Tif::factory()->rechazado()->create(['titulo' => 'Trabajo Rechazado']);

        foreach ([Rol::Alumno, Rol::Profesor] as $rol) {
            $this->actingAs($this->usuario($rol))->get(route('tif.index'))
                ->assertOk()
                ->assertSee('Trabajo Publicado')
                ->assertDontSee('Trabajo Pendiente')
                ->assertDontSee('Trabajo Rechazado');
        }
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
            ->assertDontSee('Gestión');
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

    public function test_un_tif_no_publicado_no_se_puede_consultar(): void
    {
        $alumno = $this->usuario(Rol::Alumno);

        foreach ([Tif::factory()->create(), Tif::factory()->rechazado()->create()] as $tif) {
            $this->actingAs($alumno)->get(route('tif.show', ['tif' => $tif]))->assertForbidden();
        }
    }

    // ------------------------------------------- SCRUM-39 · Registro y edición

    public function test_preceptoria_registra_un_tif_que_queda_pendiente(): void
    {
        $preceptor = $this->usuario(Rol::Preceptor);

        $this->actingAs($preceptor)->post(route('tif.store'), $this->datosValidos())
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $tif = Tif::firstOrFail();
        $this->assertSame(EstadoTif::Pendiente, $tif->estado);
        $this->assertSame($preceptor->id, $tif->creado_por);
        $this->assertNull($tif->documentacion_url);
        $this->assertSame(['Laravel', 'MySQL'], $tif->tecnologias->pluck('nombre')->all());
    }

    public function test_valida_los_campos_obligatorios_y_los_enlaces(): void
    {
        $this->actingAs($this->usuario(Rol::Administrador))
            ->post(route('tif.store'), $this->datosValidos([
                'titulo' => '',
                'integrantes' => " \n ",
                'cohorte' => 'abc',
                'repositorio_url' => 'github.com/sin-esquema',
            ]))
            ->assertSessionHasErrors(['titulo', 'integrantes', 'cohorte', 'repositorio_url']);

        $this->assertDatabaseCount('tifs', 0);
    }

    public function test_los_cambios_se_reflejan_en_la_ficha(): void
    {
        $admin = $this->usuario(Rol::Administrador);
        $tif = Tif::factory()->publicado()->create();

        $this->actingAs($admin)->put(route('tif.update', ['tif' => $tif]), $this->datosValidos(['titulo' => 'Título corregido']))
            ->assertRedirect(route('tif.show', ['tif' => $tif, 'desde' => 'gestion']));

        $this->assertSame(EstadoTif::Publicado, $tif->fresh()->estado);
        $this->actingAs($this->usuario(Rol::Alumno))->get(route('tif.show', ['tif' => $tif]))->assertSee('Título corregido');
    }

    public function test_corregir_un_tif_rechazado_lo_vuelve_a_dejar_pendiente(): void
    {
        $tif = Tif::factory()->rechazado()->create();

        $this->actingAs($this->usuario(Rol::Preceptor))->put(route('tif.update', ['tif' => $tif]), $this->datosValidos());

        $tif->refresh();
        $this->assertSame(EstadoTif::Pendiente, $tif->estado);
        $this->assertNull($tif->motivo_rechazo);
    }

    public function test_alumnos_y_profesores_no_pueden_gestionar(): void
    {
        $tif = Tif::factory()->create();

        foreach ([Rol::Alumno, Rol::Profesor] as $rol) {
            $usuario = $this->usuario($rol);
            $this->actingAs($usuario)->get(route('tif.gestion.index'))->assertForbidden();
            $this->actingAs($usuario)->get(route('tif.create'))->assertForbidden();
            $this->actingAs($usuario)->post(route('tif.store'), $this->datosValidos())->assertForbidden();
            $this->actingAs($usuario)->get(route('tif.edit', ['tif' => $tif]))->assertForbidden();
            $this->actingAs($usuario)->put(route('tif.update', ['tif' => $tif]), $this->datosValidos())->assertForbidden();
        }

        $this->assertDatabaseCount('tifs', 1);
    }

    // --------------------------------------------------- SCRUM-40 · Revisión

    public function test_administracion_ve_los_pendientes_y_los_aprueba(): void
    {
        $admin = $this->usuario(Rol::Administrador);
        $tif = Tif::factory()->create(['titulo' => 'Para revisar']);

        $this->actingAs($admin)->get(route('tif.gestion.index', ['estado' => 'pendiente']))
            ->assertOk()->assertSee('Para revisar');

        $this->actingAs($admin)->post(route('tif.aprobar', ['tif' => $tif]))->assertRedirect();

        $tif->refresh();
        $this->assertSame(EstadoTif::Publicado, $tif->estado);
        $this->assertSame($admin->id, $tif->revisado_por);
        $this->actingAs($this->usuario(Rol::Alumno))->get(route('tif.index'))->assertSee('Para revisar');
    }

    public function test_rechazar_exige_motivo_y_saca_el_tif_del_repositorio(): void
    {
        $admin = $this->usuario(Rol::Administrador);
        $tif = Tif::factory()->publicado()->create(['titulo' => 'A retirar']);

        $this->actingAs($admin)->post(route('tif.rechazar', ['tif' => $tif]), ['motivo' => ' '])
            ->assertSessionHasErrors('motivo');
        $this->assertSame(EstadoTif::Publicado, $tif->fresh()->estado);

        $this->actingAs($admin)->post(route('tif.rechazar', ['tif' => $tif]), ['motivo' => 'Enlaces caídos.'])
            ->assertSessionHasNoErrors();

        $tif->refresh();
        $this->assertSame(EstadoTif::Rechazado, $tif->estado);
        $this->assertSame('Enlaces caídos.', $tif->motivo_rechazo);
        $this->assertNull($tif->publicado_en);
        $this->actingAs($this->usuario(Rol::Alumno))->get(route('tif.index'))->assertDontSee('A retirar');
    }

    public function test_un_tif_rechazado_no_se_puede_aprobar_sin_corregirlo(): void
    {
        $tif = Tif::factory()->rechazado()->create();

        $this->actingAs($this->usuario(Rol::Administrador))->post(route('tif.aprobar', ['tif' => $tif]))->assertForbidden();
        $this->assertSame(EstadoTif::Rechazado, $tif->fresh()->estado);
    }

    public function test_solo_administracion_revisa(): void
    {
        $tif = Tif::factory()->create();

        foreach ([Rol::Alumno, Rol::Profesor, Rol::Preceptor] as $rol) {
            $usuario = $this->usuario($rol);
            $this->actingAs($usuario)->post(route('tif.aprobar', ['tif' => $tif]))->assertForbidden();
            $this->actingAs($usuario)->post(route('tif.rechazar', ['tif' => $tif]), ['motivo' => 'x'])->assertForbidden();
        }

        $this->assertSame(EstadoTif::Pendiente, $tif->fresh()->estado);
    }
}
