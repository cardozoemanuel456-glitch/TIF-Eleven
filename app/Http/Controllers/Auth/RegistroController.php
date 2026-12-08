<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AnioCursada;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegistroAlumnoRequest;
use App\Services\RegistroAlumnoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** M3-01 · Registro público de alumnos (/registro). */
class RegistroController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user() !== null) {
            return $this->avisarSesionIniciada($request);
        }

        return view('auth.registro', ['anios' => AnioCursada::cases()]);
    }

    public function store(RegistroAlumnoRequest $request, RegistroAlumnoService $servicio): RedirectResponse
    {
        if ($request->user() !== null) {
            return $this->avisarSesionIniciada($request);
        }

        $servicio->registrar($request->validated());

        return redirect()->route('login')->with(
            'estado',
            'Te enviamos un correo para verificar tu dirección. Después, Preceptoría revisará tu registro y te avisará cuando tu cuenta esté activa.'
        );
    }

    /**
     * Con una sesión abierta no se puede registrar otra cuenta: se explica el motivo
     * en lugar de llevar al panel sin aviso.
     */
    private function avisarSesionIniciada(Request $request): RedirectResponse
    {
        return redirect()->route('inicio')->with(
            'estado',
            'Ya iniciaste sesión como '.$request->user()->email.'. Para registrar una cuenta de alumno, primero cerrá sesión.'
        );
    }
}
