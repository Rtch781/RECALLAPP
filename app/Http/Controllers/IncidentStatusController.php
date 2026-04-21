<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class IncidentStatusController extends Controller
{
    public function update(Request $request, Incident $incident)
    {
        // Validar que solo coordinador (role_id = 4) puede enviar a comité
        if (Auth::user()->role_id != 4) {
            return redirect()->route('incidents.show', $incident->id)
                ->with('error', 'No tienes permiso para enviar a comité.');
        }
        
        // Validar que el incidente esté evaluado
        if ($incident->status != 'evaluated') {
            return redirect()->route('incidents.show', $incident->id)
                ->with('error', 'Solo incidentes evaluados pueden enviarse a comité.');
        }
        
        // Validar que se solicite cambiar a committee
        if ($request->status != 'committee') {
            return redirect()->route('incidents.show', $incident->id)
                ->with('error', 'Estado no válido.');
        }
        
        // Actualizar estado
        $incident->update(['status' => 'committee']);
        
        return redirect()->route('incidents.show', $incident->id)
            ->with('success', 'Incidente enviado al comité exitosamente.');
    }
}