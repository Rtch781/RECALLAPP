<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\RecallDecision;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class CommitteeController extends Controller
{
    public function create(Incident $incident)
    {
        // Verificar que el incidente esté en estado 'committee'
        if ($incident->status !== 'committee') {
            return redirect()->route('incidents.show', $incident->id)
                ->with('error', 'Este incidente no está listo para decisión del comité.');
        }
        
        // Verificar que el usuario sea del comité (role_id = 5)
        if (Auth::user()->role_id != 5) {
            return redirect()->route('incidents.show', $incident->id)
                ->with('error', 'No tienes permiso para tomar decisiones del comité.');
        }
        
        // Verificar que existe evaluación de riesgo
        if (!$incident->riskEvaluation) {
            return redirect()->route('incidents.show', $incident->id)
                ->with('error', 'No se puede decidir sobre un incidente sin evaluación de riesgo.');
        }
        
        return view('incidents.committee', compact('incident'));
    }

    public function store(Request $request, Incident $incident)
    {
        // Validaciones
        $request->validate([
            'decision' => 'required|in:no_recall,withdrawal,recall',
            'justification' => 'required|string|min:10',
            'acta_file' => 'nullable|file|mimes:pdf|max:5120'
        ]);
        
        // Verificar permisos y estado
        if ($incident->status !== 'committee') {
            return back()->with('error', 'Este incidente no está listo para decisión del comité.');
        }
        
        if (Auth::user()->role_id != 5) {
            return back()->with('error', 'No tienes permiso para tomar decisiones del comité.');
        }
        
        // Guardar archivo de acta si existe
        $actaPath = null;
        if ($request->hasFile('acta_file')) {
            $actaPath = $request->file('acta_file')->store('actas', 'public');
        }
        
        // Crear decisión del comité
        RecallDecision::create([
            'incident_id' => $incident->id,
            'committee_user_id' => Auth::id(),
            'decision' => $request->decision,
            'justification' => $request->justification,
            'acta_file' => $actaPath
        ]);
        
        // Actualizar estado del incidente
        $newStatus = $request->decision == 'no_recall' ? 'closed' : 'executing';
        $incident->update(['status' => $newStatus]);
        
        $message = $request->decision == 'no_recall' 
            ? 'Decisión registrada: No se requiere recall. Incidente cerrado.'
            : 'Decisión registrada. Proceder con ' . ($request->decision == 'recall' ? 'recall' : 'withdrawal');
            
        return redirect()->route('incidents.show', $incident->id)
            ->with('success', $message);
    }
}