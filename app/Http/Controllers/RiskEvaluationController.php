<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\RiskEvaluation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RiskEvaluationController extends Controller
{
    public function create(Incident $incident)
    {
        // Verificar que el incidente esté en estado 'detected'
        if ($incident->status !== 'detected') {
            return redirect()->route('incidents.show', $incident->id)
                ->with('error', 'Este incidente ya fue evaluado.');
        }
        
        // Verificar que el usuario sea QA (role_id = 3 según tu vista)
        if (Auth::user()->role_id != 3) {
            return redirect()->route('incidents.show', $incident->id)
                ->with('error', 'No tienes permiso para evaluar riesgos.');
        }
        
        return view('incidents.evaluate', compact('incident'));
    }

    public function store(Request $request, Incident $incident)
    {
        // Validaciones
        $request->validate([
            'risk_level' => 'required|in:low,medium,high,critical',
            'notes' => 'required|string|min:10',
            'recommendation' => 'required|string|min:10'
        ]);
        
        // Verificar permisos y estado
        if ($incident->status !== 'detected') {
            return back()->with('error', 'Este incidente ya fue evaluado.');
        }
        
        if (Auth::user()->role_id != 3) {
            return back()->with('error', 'No tienes permiso para evaluar riesgos.');
        }
        
        // Crear evaluación
        RiskEvaluation::create([
            'incident_id' => $incident->id,
            'qa_user_id' => Auth::id(),
            'risk_level' => $request->risk_level,
            'notes' => $request->notes,
            'recommendation' => $request->recommendation
        ]);
        
        // Actualizar estado del incidente
        $incident->update(['status' => 'evaluated']);
        
        return redirect()->route('incidents.show', $incident->id)
            ->with('success', 'Evaluación de riesgo completada exitosamente.');
    }
}