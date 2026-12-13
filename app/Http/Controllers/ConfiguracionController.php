<?php

namespace App\Http\Controllers;

use App\Enums\TipoEvento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConfiguracionController extends Controller
{
    public function index(Request $request): View
    {
        return view('configuracion.index', [
            'usuario' => $request->user()->loadMissing('role'),
            'tiposEvento' => TipoEvento::cases(),
            'usaColoresPersonalizados' => TipoEvento::usaColoresPersonalizados($request->user()),
        ]);
    }

    public function actualizarColoresEventos(Request $request): RedirectResponse
    {
        $reglas = [
            'colores' => ['required', 'array'],
        ];

        foreach (TipoEvento::cases() as $tipo) {
            $reglas["colores.{$tipo->value}"] = ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'];
        }

        $validados = $request->validate($reglas, [
            'colores.*.regex' => 'Cada color debe tener formato hexadecimal válido (#RRGGBB).',
        ]);

        $colores = [];
        foreach (TipoEvento::cases() as $tipo) {
            $colores[$tipo->value] = strtoupper((string) $validados['colores'][$tipo->value]);
        }

        $request->user()->forceFill(['colores_eventos' => $colores])->save();

        return redirect()->route('configuracion.index')
            ->with('estado', 'Se guardaron tus colores para los eventos del calendario.');
    }

    public function restablecerColoresEventos(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['colores_eventos' => null])->save();

        return redirect()->route('configuracion.index')
            ->with('estado', 'Se restablecieron tus colores a la leyenda original del calendario.');
    }
}
