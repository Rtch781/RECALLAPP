<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\RiskEvaluation;
use App\Models\RecallDecision;
use App\Models\Recovery;
use App\Models\Verification;
use App\Models\Log;
use App\Models\CorrectiveAction;
use Exception;
use Illuminate\Support\Facades\Auth;

class IncidentService
{
    // Transiciones válidas del workflow
    private $validTransitions = [
        'detected'  => ['evaluated', 'closed'], // closed solo si riesgo bajo
        'evaluated' => ['committee', 'closed'],
        'committee' => ['executing', 'closed'], // closed si no_recall
        'executing' => ['verifying'],
        'verifying' => ['closed'],
    ];

    // Roles que pueden realizar cada transición
    private $rolePermissions = [
        'detected_to_evaluated'  => ['qa'],
        'evaluated_to_committee' => ['coordinador'],
        'evaluated_to_closed'    => ['qa'], // Solo QA puede cerrar si riesgo bajo
        'committee_to_executing' => ['comite'],
        'committee_to_closed'    => ['comite'], // Comité puede cerrar si no_recall
        'executing_to_verifying' => ['logistica', 'coordinador'],
        'verifying_to_closed'    => ['auditor'],
    ];

    /**
     * Cambia el estado de un incidente con todas las validaciones
     */
    public function changeStatus(Incident $incident, string $newStatus, $user)
    {
        // REGLA 5: Caso CLOSED no se puede reabrir jamás
        if ($incident->status === 'closed') {
            throw new Exception("El incidente está cerrado y no puede modificarse.");
        }

        // Validar que la transición es válida
        $allowedStatuses = $this->validTransitions[$incident->status] ?? [];
        if (!in_array($newStatus, $allowedStatuses)) {
            throw new Exception("Transición no permitida de {$incident->status} a {$newStatus}");
        }

        // Validar rol del usuario para esta transición específica
        $transitionKey = "{$incident->status}_to_{$newStatus}";
        $allowedRoles = $this->rolePermissions[$transitionKey] ?? [];
        
        if (!in_array($user->role->name, $allowedRoles)) {
            throw new Exception("Tu rol ({$user->role->name}) no tiene permiso para esta acción. Requiere: " . implode(', ', $allowedRoles));
        }

        // Validaciones específicas según la transición
        $this->validateTransition($incident, $newStatus, $user);

        // Guardar el estado anterior
        $oldStatus = $incident->status;
        
        // Actualizar el incidente
        $incident->status = $newStatus;
        $incident->save();

        // REGLA 7: Logs obligatorios
        $this->logStatusChange($incident, $oldStatus, $newStatus, $user);

        // Ejecutar acciones automáticas después del cambio
        $this->executePostTransitionActions($incident, $newStatus, $user);

        return true;
    }

    /**
     * Validaciones específicas para cada transición
     */
    private function validateTransition(Incident $incident, string $newStatus, $user)
    {
        switch ($incident->status) {
            case 'detected':
                $this->validateDetectedToEvaluated($incident, $newStatus);
                break;
                
            case 'evaluated':
                $this->validateEvaluatedTransition($incident, $newStatus);
                break;
                
            case 'committee':
                $this->validateCommitteeTransition($incident, $newStatus);
                break;
                
            case 'executing':
                $this->validateExecutingToVerifying($incident);
                break;
                
            case 'verifying':
                $this->validateVerifyingToClosed($incident);
                break;
        }
    }

    /**
     * Validación: detected → evaluated
     * REQUISITOS: incident creado, descripción, evidencia, rol QA
     */
    private function validateDetectedToEvaluated(Incident $incident, $newStatus)
    {
        // Validar que tenga descripción
        if (empty($incident->description)) {
            throw new Exception("La descripción es obligatoria.");
        }

        // Validar que tenga evidencia (si es requerido)
        if (empty($incident->evidence_file)) {
            // Podrías hacer esto opcional al inicio
            // throw new Exception("Se requiere evidencia antes de evaluar.");
        }

        // Validar que QA haya creado evaluación de riesgo
        $riskEval = $incident->riskEvaluation;
        if (!$riskEval) {
            throw new Exception("Se requiere evaluación de riesgo antes de pasar a 'evaluated'.");
        }

        // EXCEPCIÓN: Si riesgo es bajo, puede ir directo a closed
        if ($newStatus === 'closed' && $riskEval->risk_level !== 'low') {
            throw new Exception("Solo incidentes con riesgo 'low' pueden cerrarse directamente.");
        }
    }

    /**
     * Validación: evaluated → committee o closed
     */
    private function validateEvaluatedTransition(Incident $incident, $newStatus)
    {
        // REGLA 1: Una vez QA evalúa, producción pierde control
        // Esto se maneja con permisos de roles

        // Validar que exista evaluación completa
        $riskEval = $incident->riskEvaluation;
        if (!$riskEval) {
            throw new Exception("No existe evaluación de riesgo.");
        }

        if (empty($riskEval->notes) || empty($riskEval->recommendation)) {
            throw new Exception("La evaluación debe incluir notas y recomendación.");
        }

        // REGLA 2: Comité solo puede ver incidentes evaluados
        // Esto se maneja en los controladores con middlewares

        if ($newStatus === 'closed') {
            // Solo cerrar si riesgo es bajo
            if ($riskEval->risk_level !== 'low') {
                throw new Exception("Solo incidentes con riesgo 'low' pueden cerrarse desde evaluated.");
            }
        }
    }

    /**
     * Validación: committee → executing o closed
     */
    private function validateCommitteeTransition(Incident $incident, $newStatus)
    {
        $decision = $incident->recallDecision;
        
        if (!$decision) {
            throw new Exception("El comité debe tomar una decisión antes de continuar.");
        }

        if (empty($decision->justification)) {
            throw new Exception("La decisión requiere justificación.");
        }

        // Validar acta del comité si hay recall/withdrawal
        if (($decision->decision === 'recall' || $decision->decision === 'withdrawal') 
            && empty($decision->acta_file)) {
            throw new Exception("Se requiere acta del comité para decisiones de recall/withdrawal.");
        }

        if ($newStatus === 'executing') {
            // Solo pasar a executing si es recall o withdrawal
            if ($decision->decision === 'no_recall') {
                throw new Exception("Decisiones 'no_recall' deben cerrar el incidente, no ejecutar.");
            }
        }

        if ($newStatus === 'closed') {
            // Solo cerrar si la decisión es no_recall
            if ($decision->decision !== 'no_recall') {
                throw new Exception("Solo decisiones 'no_recall' pueden cerrar desde committee.");
            }
        }
    }

    /**
     * Validación: executing → verifying
     */
    private function validateExecutingToVerifying(Incident $incident)
    {
        // Validar que existan recuperaciones
        if ($incident->recoveries->isEmpty()) {
            throw new Exception("Debe registrar al menos una recuperación antes de verificar.");
        }

        // Validar que la cantidad recuperada sea > 0
        $totalRecovered = $incident->recoveries->sum('recovered_quantity');
        if ($totalRecovered <= 0) {
            throw new Exception("La cantidad recuperada debe ser mayor a 0.");
        }
    }

    /**
     * Validación: verifying → closed
     */
    private function validateVerifyingToClosed(Incident $incident)
    {
        $verification = $incident->verification;
        
        if (!$verification) {
            throw new Exception("Se requiere verificación del auditor.");
        }

        if (empty($verification->effectiveness_percent)) {
            throw new Exception("Se requiere porcentaje de efectividad.");
        }

        if ($verification->effectiveness_percent < 0 || $verification->effectiveness_percent > 100) {
            throw new Exception("El porcentaje de efectividad debe estar entre 0 y 100.");
        }

        if (empty($verification->result)) {
            throw new Exception("Se requiere resultado (pass/fail).");
        }

        // Si falla, debe tener acción correctiva
        if ($verification->result === 'fail') {
            $correctiveActions = $incident->correctiveActions;
            if ($correctiveActions->isEmpty()) {
                throw new Exception("Si la verificación falla, se requiere al menos una acción correctiva.");
            }
            
            // Validar que todas las acciones estén cerradas
            $openActions = $correctiveActions->where('status', 'open');
            if ($openActions->isNotEmpty()) {
                throw new Exception("Todas las acciones correctivas deben estar cerradas antes de cerrar el incidente.");
            }
        }
    }

    /**
     * Acciones automáticas después de cambiar estado
     */
    private function executePostTransitionActions(Incident $incident, $newStatus, $user)
    {
        switch ($newStatus) {
            case 'evaluated':
                // Bloquear campos de producción
                $this->lockProductionFields($incident);
                break;
                
            case 'committee':
                // Bloquear evaluación de QA
                $this->lockQAFields($incident);
                break;
                
            case 'executing':
                // Enviar alerta a logística
                $this->notifyLogistics($incident);
                break;
                
            case 'verifying':
                // Notificar al auditor
                $this->notifyAuditor($incident);
                break;
                
            case 'closed':
                // Bloquear todo (solo lectura)
                $this->lockAllFields($incident);
                // Generar PDF automático
                $this->generateFinalReport($incident);
                break;
        }
    }

    /**
     * Bloquear campos de producción (Regla 1)
     */
    private function lockProductionFields(Incident $incident)
    {
        // En un sistema real, esto podría ser un campo 'locked_fields' en la BD
        // Por ahora, lo manejamos con lógica en los controladores
        Log::create([
            'user_id' => Auth::id(),
            'action' => 'lock_fields',
            'table_name' => 'incidents',
            'record_id' => $incident->id,
            'new_data' => json_encode([
                'locked_fields' => ['description', 'type', 'evidence_file'],
                'locked_by_role' => 'qa',
                'locked_at' => now()
            ])
        ]);
    }

    /**
     * Bloquear evaluación QA (Regla 3)
     */
    private function lockQAFields(Incident $incident)
    {
        Log::create([
            'user_id' => Auth::id(),
            'action' => 'lock_qa_evaluation',
            'table_name' => 'risk_evaluations',
            'record_id' => $incident->riskEvaluation->id,
            'new_data' => json_encode(['locked' => true])
        ]);
    }

    /**
     * Notificar a logística
     */
    private function notifyLogistics(Incident $incident)
    {
        // En un sistema real, enviar email o notificación
        Log::create([
            'user_id' => Auth::id(),
            'action' => 'notify_logistics',
            'table_name' => 'incidents',
            'record_id' => $incident->id,
            'new_data' => json_encode([
                'notification' => 'Se requiere ejecución de recall',
                'sent_to' => 'logistics@company.com',
                'sent_at' => now()
            ])
        ]);
    }

    /**
     * Notificar al auditor
     */
    private function notifyAuditor(Incident $incident)
    {
        Log::create([
            'user_id' => Auth::id(),
            'action' => 'notify_auditor',
            'table_name' => 'incidents',
            'record_id' => $incident->id,
            'new_data' => json_encode([
                'notification' => 'Incidente listo para verificación',
                'sent_to' => 'auditor@company.com'
            ])
        ]);
    }

    /**
     * Bloquear todos los campos (solo lectura)
     */
    private function lockAllFields(Incident $incident)
    {
        Log::create([
            'user_id' => Auth::id(),
            'action' => 'lock_all_fields',
            'table_name' => 'incidents',
            'record_id' => $incident->id,
            'new_data' => json_encode([
                'read_only' => true,
                'locked_at' => now(),
                'locked_by' => Auth::id()
            ])
        ]);
    }

    /**
     * Generar reporte final (simulado)
     */
    private function generateFinalReport(Incident $incident)
    {
        Log::create([
            'user_id' => Auth::id(),
            'action' => 'generate_final_report',
            'table_name' => 'incidents',
            'record_id' => $incident->id,
            'new_data' => json_encode([
                'report_generated' => true,
                'report_path' => '/reports/incident_' . $incident->id . '.pdf',
                'generated_at' => now()
            ])
        ]);
    }

    /**
     * Registrar cambio de estado en logs (Regla 7)
     */
    private function logStatusChange(Incident $incident, $oldStatus, $newStatus, $user)
    {
        Log::create([
            'user_id' => $user->id,
            'action' => 'status_change',
            'table_name' => 'incidents',
            'record_id' => $incident->id,
            'previous_data' => json_encode(['status' => $oldStatus]),
            'new_data' => json_encode([
                'status' => $newStatus,
                'changed_by' => $user->name,
                'changed_by_role' => $user->role->name,
                'changed_at' => now()
            ]),
        ]);
    }

    /**
     * Verificar si un usuario puede editar un campo específico
     */
    public function canEditField(Incident $incident, $field, $user)
    {
        // REGLA 4: Auditor NO puede ver el caso si no llegó a verifying
        if ($user->role->name === 'auditor' && $incident->status !== 'verifying') {
            return false;
        }

        // Campos bloqueados según estado
        $lockedFieldsByStatus = [
            'evaluated' => ['description', 'type', 'evidence_file'],
            'committee' => ['description', 'type', 'evidence_file'],
            'executing' => ['description', 'type', 'evidence_file', 'risk_evaluation'],
            'verifying' => ['description', 'type', 'evidence_file', 'risk_evaluation', 'recall_decision', 'recoveries'],
            'closed' => ['*'] // Todos los campos
        ];

        $currentStatus = $incident->status;
        
        if (isset($lockedFieldsByStatus[$currentStatus])) {
            $lockedFields = $lockedFieldsByStatus[$currentStatus];
            
            // Si es '*', todos los campos están bloqueados
            if ($lockedFields[0] === '*') {
                return false;
            }
            
            // Si el campo está en la lista de bloqueados
            if (in_array($field, $lockedFields)) {
                return false;
            }
        }

        return true;
    }
}