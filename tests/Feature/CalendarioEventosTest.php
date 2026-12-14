<?php

namespace Tests\Feature;

use App\Enums\AnioCursada;
use App\Enums\Rol;
use App\Enums\TipoEvento;
use App\Models\Aviso;
use App\Models\Evento;
use App\Models\User;
use App\Notifications\EventoReprogramadoNotification;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CalendarioEventosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolSeeder::class);
    }

    // ------------------------------------------------------ Permisos (HU 12-14)

    public function test_todos_los_roles_activos_consultan_el_calendario(): void
    {
        foreach (Rol::cases() as $rol) {
            $usuario = $rol === Rol::Alumno
                ? User::factory()->alumno(AnioCursada::Primero)->create()
                : User::factory()->conRol($rol)->create();

            $this->actingAs($usuario)->get('/calendario')->assertOk();
            $this->actingAs($usuario)->get('/calendario/eventos')->assertOk();
        }
    }

    public function test_alumnos_y_profesores_reciben_403_al_intentar_gestionar_eventos(): void
    {
        $evento = Evento::factory()->create();

        foreach ([
            User::factory()->alumno(AnioCursada::Primero)->create(),
            User::factory()->conRol(Rol::Profesor)->create(),
        ] as $usuarioSinPermiso) {
            $this->actingAs($usuarioSinPermiso)->get('/gestion/eventos')->assertForbidden();
            $this->actingAs($usuarioSinPermiso)->get('/gestion/eventos/crear')->assertForbidden();
            $this->actingAs($usuarioSinPermiso)->post('/gestion/eventos', [
                'titulo' => 'Intento no autorizado',
                'tipo' => TipoEvento::Otro->value,
                'fecha_inicio' => '2026-11-20',
            ])->assertForbidden();
            $this->actingAs($usuarioSinPermiso)->get("/gestion/eventos/{$evento->id}/editar")->assertForbidden();
            $this->actingAs($usuarioSinPermiso)->put("/gestion/eventos/{$evento->id}", [
                'titulo' => 'Modificado',
                'tipo' => TipoEvento::Otro->value,
                'fecha_inicio' => '2026-11-21',
            ])->assertForbidden();
            $this->actingAs($usuarioSinPermiso)->delete("/gestion/eventos/{$evento->id}")->assertForbidden();
        }
    }

    public function test_preceptoria_y_administracion_crean_editan_y_eliminan_eventos(): void
    {
        foreach ([Rol::Preceptor, Rol::Administrador] as $rolAutorizado) {
            $actor = User::factory()->conRol($rolAutorizado)->create();

            $this->actingAs($actor)
                ->post('/gestion/eventos', [
                    'titulo' => 'Feriado institucional '.$rolAutorizado->value,
                    'descripcion' => 'Sin actividad',
                    'tipo' => TipoEvento::Feriado->value,
                    'fecha_inicio' => '2026-11-15',
                    'fecha_fin' => '',
                    'hora' => '',
                    'anio_cursada' => '',
                ])
                ->assertRedirect(route('gestion.eventos.index'));

            $evento = Evento::where('titulo', 'Feriado institucional '.$rolAutorizado->value)->firstOrFail();

            // M2-01: si fecha_fin se omite, toma por defecto fecha_inicio.
            $this->assertSame('2026-11-15', $evento->fecha_fin->format('Y-m-d'));
            $this->assertNull($evento->anio_cursada);

            $this->actingAs($actor)
                ->put("/gestion/eventos/{$evento->id}", [
                    'titulo' => 'Receso actualizado '.$rolAutorizado->value,
                    'descripcion' => 'Dos días',
                    'tipo' => TipoEvento::Receso->value,
                    'fecha_inicio' => '2026-11-15',
                    'fecha_fin' => '2026-11-16',
                    'anio_cursada' => '1',
                ])
                ->assertRedirect(route('gestion.eventos.index'));

            $this->assertSame(AnioCursada::Primero, $evento->fresh()->anio_cursada);

            $this->actingAs($actor)
                ->delete("/gestion/eventos/{$evento->id}")
                ->assertRedirect(route('gestion.eventos.index'));

            $this->assertDatabaseMissing('eventos', ['id' => $evento->id]);
        }
    }

    // --------------------------------------------- Visibilidad por año (M2-02)

    public function test_el_endpoint_json_segmenta_eventos_segun_anio_del_alumno_y_permite_filtrar_al_personal(): void
    {
        $general = Evento::factory()->create([
            'titulo' => 'Inicio ciclo lectivo',
            'tipo' => TipoEvento::InicioClases,
            'anio_cursada' => null,
            'fecha_inicio' => '2026-11-10',
            'fecha_fin' => '2026-11-10',
        ]);
        $primero = Evento::factory()->paraAnio(AnioCursada::Primero)->parcial()->create([
            'titulo' => 'Parcial Matemática I',
            'fecha_inicio' => '2026-11-12',
            'fecha_fin' => '2026-11-12',
        ]);
        $segundo = Evento::factory()->paraAnio(AnioCursada::Segundo)->parcial()->create([
            'titulo' => 'Parcial Base de Datos II',
            'fecha_inicio' => '2026-11-14',
            'fecha_fin' => '2026-11-14',
        ]);

        $alumnoPrimero = User::factory()->alumno(AnioCursada::Primero)->create();
        $profesor = User::factory()->conRol(Rol::Profesor)->create();

        $respuestaAlumno = $this->actingAs($alumnoPrimero)
            ->getJson('/calendario/eventos?start=2026-11-01&end=2026-11-30')
            ->assertOk()
            ->json();

        $idsAlumno = array_column($respuestaAlumno, 'id');
        $this->assertContains((string) $general->id, $idsAlumno);
        $this->assertContains((string) $primero->id, $idsAlumno);
        $this->assertNotContains((string) $segundo->id, $idsAlumno);

        // M2-03: cada ítem incluye color y rótulo de texto del tipo.
        $this->assertNotEmpty($respuestaAlumno[0]['backgroundColor']);
        $this->assertNotEmpty($respuestaAlumno[0]['extendedProps']['tipo_etiqueta']);
        $this->assertFalse($respuestaAlumno[0]['extendedProps']['puede_gestionar']);

        // El personal ve todos y puede filtrar por Segundo año.
        $respuestaProfesorTodos = $this->actingAs($profesor)
            ->getJson('/calendario/eventos?start=2026-11-01&end=2026-11-30')
            ->assertOk()
            ->json();
        $this->assertCount(3, $respuestaProfesorTodos);

        $respuestaProfesorSegundo = $this->actingAs($profesor)
            ->getJson('/calendario/eventos?start=2026-11-01&end=2026-11-30&anio=2')
            ->assertOk()
            ->json();
        $this->assertCount(1, $respuestaProfesorSegundo);
        $this->assertSame((string) $segundo->id, $respuestaProfesorSegundo[0]['id']);
    }

    // ----------------------------------------- Validaciones y reprogramación

    public function test_valida_campos_obligatorios_y_rango_de_fechas_en_eventos(): void
    {
        $admin = User::factory()->conRol(Rol::Administrador)->create();

        $this->actingAs($admin)
            ->post('/gestion/eventos', [
                'titulo' => '',
                'tipo' => 'invalido',
                'fecha_inicio' => '2026-11-20',
                'fecha_fin' => '2026-11-18',
            ])
            ->assertSessionHasErrors(['titulo', 'tipo', 'fecha_fin']);
    }

    public function test_cambiar_fecha_de_parcial_o_mesa_notifica_reprogramacion_y_reinicia_recordatorio(): void
    {
        Notification::fake();

        $preceptor = User::factory()->conRol(Rol::Preceptor)->create();
        $alumnoPrimeroActivo = User::factory()->alumno(AnioCursada::Primero)->create();
        $alumnoPrimeroInactivo = User::factory()->alumno(AnioCursada::Primero)->inactivo()->create();
        $alumnoSegundoActivo = User::factory()->alumno(AnioCursada::Segundo)->create();

        $parcial = Evento::factory()->paraAnio(AnioCursada::Primero)->parcial()->create([
            'titulo' => 'Parcial Programación I',
            'fecha_inicio' => '2026-11-15',
            'fecha_fin' => '2026-11-15',
            'recordado_en' => now()->subHour(),
        ]);

        // Editar sin cambiar fecha_inicio no notifica reprogramación ni borra recordado_en.
        $this->actingAs($preceptor)->put("/gestion/eventos/{$parcial->id}", [
            'titulo' => 'Parcial Programación I (Aula 2)',
            'descripcion' => 'Traer DNI',
            'tipo' => TipoEvento::Parcial->value,
            'fecha_inicio' => '2026-11-15',
            'fecha_fin' => '2026-11-15',
            'anio_cursada' => '1',
        ]);
        Notification::assertNothingSent();
        $this->assertNotNull($parcial->fresh()->recordado_en);

        // Cambiar fecha_inicio sí reinicia recordado_en y notifica solo a activos de 1.° año.
        $this->actingAs($preceptor)->put("/gestion/eventos/{$parcial->id}", [
            'titulo' => 'Parcial Programación I (Aula 2)',
            'descripcion' => 'Traer DNI',
            'tipo' => TipoEvento::Parcial->value,
            'fecha_inicio' => '2026-11-22',
            'fecha_fin' => '2026-11-22',
            'anio_cursada' => '1',
        ]);

        $this->assertNull($parcial->fresh()->recordado_en);
        Notification::assertSentTo($alumnoPrimeroActivo, EventoReprogramadoNotification::class);
        Notification::assertNotSentTo($alumnoPrimeroInactivo, EventoReprogramadoNotification::class);
        Notification::assertNotSentTo($alumnoSegundoActivo, EventoReprogramadoNotification::class);
    }

    public function test_eliminar_evento_no_notifica_y_desvincula_avisos_asociados(): void
    {
        Notification::fake();

        $admin = User::factory()->conRol(Rol::Administrador)->create();
        User::factory()->alumno(AnioCursada::Primero)->create();

        $evento = Evento::factory()->mesaExamen()->create();
        $aviso = Aviso::factory()->create(['evento_id' => $evento->id]);

        $this->actingAs($admin)
            ->delete("/gestion/eventos/{$evento->id}")
            ->assertRedirect(route('gestion.eventos.index'));

        Notification::assertNothingSent();
        $this->assertNull($aviso->fresh()->evento_id);
    }

    public function test_configuracion_permite_personalizar_y_restablecer_colores_de_eventos(): void
    {
        $admin = User::factory()->conRol(Rol::Administrador)->create();

        Evento::factory()->parcial()->create([
            'titulo' => 'Parcial con color personalizado',
            'fecha_inicio' => '2026-11-12',
            'fecha_fin' => '2026-11-12',
        ]);

        $this->actingAs($admin)
            ->get('/configuracion')
            ->assertOk()
            ->assertSee('Personalización de colores de eventos')
            ->assertSee('Cambiar contraseña')
            ->assertSee('Cerrar sesión');

        $nuevosColores = [];
        foreach (TipoEvento::cases() as $tipo) {
            $nuevosColores[$tipo->value] = $tipo === TipoEvento::Parcial ? '#112233' : $tipo->colorPorDefecto();
        }

        $this->actingAs($admin)
            ->put('/configuracion/colores-eventos', ['colores' => $nuevosColores])
            ->assertRedirect(route('configuracion.index'));

        $this->assertSame('#112233', TipoEvento::Parcial->color($admin->fresh()));

        $eventosJson = $this->actingAs($admin)
            ->getJson('/calendario/eventos?start=2026-11-01&end=2026-11-30')
            ->assertOk()
            ->json();

        $this->assertSame('#112233', $eventosJson[0]['backgroundColor']);

        $this->actingAs($admin)
            ->delete('/configuracion/colores-eventos')
            ->assertRedirect(route('configuracion.index'));

        $this->assertSame(TipoEvento::Parcial->colorPorDefecto(), TipoEvento::Parcial->color($admin->fresh()));
    }

    public function test_los_colores_de_eventos_son_de_cada_usuario(): void
    {
        $admin = User::factory()->conRol(Rol::Administrador)->create();
        $preceptor = User::factory()->conRol(Rol::Preceptor)->create();

        Evento::factory()->parcial()->create([
            'fecha_inicio' => '2026-11-12',
            'fecha_fin' => '2026-11-12',
        ]);

        $colores = [];
        foreach (TipoEvento::cases() as $tipo) {
            $colores[$tipo->value] = $tipo === TipoEvento::Parcial ? '#112233' : $tipo->colorPorDefecto();
        }

        $this->actingAs($admin)->put('/configuracion/colores-eventos', ['colores' => $colores])->assertRedirect();

        $propio = $this->actingAs($admin)->getJson('/calendario/eventos?start=2026-11-01&end=2026-11-30')->json();
        $ajeno = $this->actingAs($preceptor)->getJson('/calendario/eventos?start=2026-11-01&end=2026-11-30')->json();

        $this->assertSame('#112233', $propio[0]['backgroundColor']);
        $this->assertSame(TipoEvento::Parcial->colorPorDefecto(), $ajeno[0]['backgroundColor']);
        $this->assertNull($preceptor->fresh()->colores_eventos);

        $this->actingAs($preceptor)->delete('/configuracion/colores-eventos')->assertRedirect();
        $this->assertSame('#112233', TipoEvento::Parcial->color($admin->fresh()));
    }

    public function test_botones_de_nuevo_evento_y_nuevo_aviso_solo_aparecen_en_sus_vistas_respectivas(): void
    {
        $admin = User::factory()->conRol(Rol::Administrador)->create();

        $this->actingAs($admin)
            ->get('/inicio')
            ->assertOk()
            ->assertDontSee('Nuevo evento')
            ->assertDontSee('Nuevo aviso');

        $this->actingAs($admin)
            ->get('/calendario')
            ->assertOk()
            ->assertSee('Nuevo evento')
            ->assertDontSee('Nuevo aviso');

        $this->actingAs($admin)
            ->get('/avisos')
            ->assertOk()
            ->assertSee('Nuevo aviso')
            ->assertDontSee('Nuevo evento');
    }

    public function test_calendario_activa_indicador_hover_de_creacion_solo_para_preceptoria_y_admin(): void
    {
        foreach ([Rol::Preceptor, Rol::Administrador] as $rolAutorizado) {
            $actor = User::factory()->conRol($rolAutorizado)->create();

            $this->actingAs($actor)
                ->get('/calendario')
                ->assertOk()
                ->assertSee('id="calendario-eleven" class="min-h-[520px] fc-puede-crear"', false);
        }

        foreach ([
            User::factory()->alumno(AnioCursada::Primero)->create(),
            User::factory()->conRol(Rol::Profesor)->create(),
        ] as $soloLectura) {
            $this->actingAs($soloLectura)
                ->get('/calendario')
                ->assertOk()
                ->assertSee('id="calendario-eleven" class="min-h-[520px]"', false);
        }
    }

    public function test_calendario_incluye_filtros_en_vivo_con_refetch_events_y_responde_proximos_en_json(): void
    {
        $profesor = User::factory()->conRol(Rol::Profesor)->create();
        $alumnoPrimero = User::factory()->alumno(AnioCursada::Primero)->create();

        Evento::factory()->paraAnio(AnioCursada::Primero)->parcial()->create([
            'titulo' => 'Parcial Filtrado Primero',
            'fecha_inicio' => today()->addDays(2)->toDateString(),
            'fecha_fin' => today()->addDays(2)->toDateString(),
        ]);
        Evento::factory()->paraAnio(AnioCursada::Segundo)->parcial()->create([
            'titulo' => 'Parcial Filtrado Segundo',
            'fecha_inicio' => today()->addDays(3)->toDateString(),
            'fecha_fin' => today()->addDays(3)->toDateString(),
        ]);
        Evento::factory()->create([
            'titulo' => 'Feriado Filtrado',
            'tipo' => TipoEvento::Feriado,
            'fecha_inicio' => today()->addDays(4)->toDateString(),
            'fecha_fin' => today()->addDays(4)->toDateString(),
        ]);

        $this->actingAs($profesor)
            ->get('/calendario')
            ->assertOk()
            ->assertSee('calendario.refetchEvents()', false);

        // El personal puede filtrar en vivo por año=1 y tipo=parcial.
        $respProfesor = $this->actingAs($profesor)
            ->getJson('/calendario?anio=1&tipo=parcial')
            ->assertOk()
            ->json('proximos');

        $this->assertCount(1, $respProfesor);
        $this->assertSame('Parcial Filtrado Primero', $respProfesor[0]['titulo']);

        // Un alumno de 1.° año no puede ver eventos de 2.° año aunque envíe anio=2 en la URL.
        $respAlumno = $this->actingAs($alumnoPrimero)
            ->getJson('/calendario?anio=2&tipo=parcial')
            ->assertOk()
            ->json('proximos');

        $titulosAlumno = array_column($respAlumno, 'titulo');
        $this->assertContains('Parcial Filtrado Primero', $titulosAlumno);
        $this->assertNotContains('Parcial Filtrado Segundo', $titulosAlumno);
    }
}
