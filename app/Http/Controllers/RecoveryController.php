<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Incident;

class RecoveryController extends Controller
{
    /**
     * Mostrar formulario de recuperación
     */
    public function create(Incident $incident)
    {
        return view('incidents.recover.create', compact('incident'));
    }

    /**
     * Guardar recuperación
     */
    public function store(Request $request, Incident $incident)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1',
            'notes' => 'nullable|string',
        ]);

        // EJEMPLO: aquí luego puedes guardar en BD
        // Recovery::create([...]);

        // Opcional: actualizar estado del incidente
        // $incident->update(['status' => 'verifying']);

        return redirect()
            ->route('incidents.show', $incident)
            ->with('success', 'Recuperación registrada correctamente.');
    }
}
