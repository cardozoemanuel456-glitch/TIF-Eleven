<?php

namespace Tests\Feature;

use App\Enums\AnioCursada;
use App\Enums\Rol;
use App\Models\Tif;
use App\Models\User;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Ajustes de usabilidad: ojo en contraseñas, enlaces en la barra lateral y un TIF por alumno. */
class AjustesRapidosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolSeeder::class);
    }

    public function test_el_login_tiene_el_boton_para_ver_la_contrasena(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-mostrar-password="password"', false);
    }

    public function test_el_registro_tiene_el_boton_para_ver_la_contrasena(): void
    {
        $this->get(route('registro.create'))
            ->assertOk()
            ->assertSee('data-mostrar-password="password_confirmation"', false);
    }

    public function test_el_cambio_de_contrasena_tiene_el_boton_para_ver_la_contrasena(): void
    {
        $alumno = User::factory()->conRol(Rol::Alumno)->create();

        $this->actingAs($alumno)
            ->get(route('password.cambiar'))
            ->assertOk()
            ->assertSee('data-mostrar-password="password_actual"', false);
    }

    public function test_la_administracion_de_usuarios_esta_en_la_barra_lateral_solo_para_administracion(): void
    {
        $administrador = User::factory()->conRol(Rol::Administrador)->create();
        $profesor = User::factory()->conRol(Rol::Profesor)->create();

        $this->actingAs($administrador)->get(route('inicio'))
            ->assertOk()
            ->assertSee('href="'.route('admin.usuarios.index').'"', false);

        $this->actingAs($profesor)->get(route('inicio'))
            ->assertOk()
            ->assertDontSee('href="'.route('admin.usuarios.index').'"', false);
    }

    public function test_un_alumno_de_segundo_con_tif_no_puede_subir_otro(): void
    {
        $alumno = User::factory()->alumno(AnioCursada::Segundo)->create();
        Tif::factory()->create(['creado_por' => $alumno->id]);

        $this->actingAs($alumno)->get(route('tif.create'))->assertForbidden();
        $this->actingAs($alumno)->post(route('tif.store'), [])->assertForbidden();
        $this->assertDatabaseCount('tifs', 1);
    }

    public function test_mi_tif_lleva_al_trabajo_del_alumno_o_a_la_carga(): void
    {
        $alumno = User::factory()->alumno(AnioCursada::Segundo)->create();

        $this->actingAs($alumno)->get(route('tif.mio'))->assertRedirect(route('tif.create'));

        $tif = Tif::factory()->create(['creado_por' => $alumno->id]);

        $this->actingAs($alumno)->get(route('tif.mio'))
            ->assertRedirect(route('tif.show', ['tif' => $tif, 'desde' => 'gestion']));
    }

    public function test_el_formulario_de_tif_carga_las_palabras_clave_como_burbujas(): void
    {
        $alumno = User::factory()->alumno(AnioCursada::Segundo)->create();
        $tif = Tif::factory()->create(['creado_por' => $alumno->id, 'palabras_clave' => 'gestión escolar, asistencia']);

        $this->actingAs($alumno)->get(route('tif.edit', ['tif' => $tif]))
            ->assertOk()
            ->assertSee('etiquetasPalabrasClave(', false)
            ->assertSee('asistencia', false)
            ->assertSee('name="palabras_clave"', false);
    }

    public function test_los_enlaces_de_la_barra_lateral_muestran_su_icono(): void
    {
        $alumno = User::factory()->alumno(AnioCursada::Segundo)->create();

        $this->actingAs($alumno)->get(route('inicio'))
            ->assertOk()
            ->assertSee('<span class="barra-texto">Repositorio TIF</span>', false)
            ->assertSee('<svg class="h-5 w-5 shrink-0"', false);
    }

    public function test_mi_tif_no_esta_disponible_para_personal(): void
    {
        $this->actingAs(User::factory()->conRol(Rol::Administrador)->create())
            ->get(route('tif.mio'))
            ->assertForbidden();
    }
}
