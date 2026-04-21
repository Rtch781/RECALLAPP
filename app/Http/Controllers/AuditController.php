<?php

namespace App\Http\Controllers;

use App\Models\RecallDecision;
use OwenIt\Auditing\Models\Audit;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    /**
     * Mostrar historial de auditoría de una decisión específica
     */
    public function showDecisionHistory($decisionId)
    {
        $decision = RecallDecision::with(['incident', 'committeeUser'])
            ->findOrFail($decisionId);
        
        $audits = Audit::where('auditable_type', RecallDecision::class)
            ->where('auditable_id', $decisionId)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();
        
        return view('audits.decision-history', compact('decision', 'audits'));
    }
    
    /**
     * Mostrar todas las auditorías del sistema (opcional)
     */
    public function index(Request $request)
    {
        $query = Audit::with(['auditable', 'user'])
            ->orderBy('created_at', 'desc');
        
        // Filtro por tipo de evento
        if ($request->has('event')) {
            $query->where('event', $request->event);
        }
        
        // Filtro por usuario
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        
        // Filtro por fecha
        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        
        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }
        
        $audits = $query->paginate(20);
        
        return view('audits.index', compact('audits'));
    }
}