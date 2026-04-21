<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\IncidentStatusController;
use App\Http\Controllers\RiskEvaluationController;
use App\Http\Controllers\CommitteeController;
use App\Http\Controllers\RecoveryController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\CommunicationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\AuditController;

Route::get('/', function () {
    return redirect()->route('incidents.index');
});

Auth::routes();

Route::middleware(['auth'])->group(function () {
    // Dashboard
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    
    // Incidentes - CRUD completo
    Route::resource('incidents', IncidentController::class);
    
    // Cambiar estado del incidente
    Route::post('/incidents/{incident}/status', [IncidentStatusController::class, 'update'])
        ->name('incidents.status.update');
    
        // Mostrar formulario de evaluación de riesgo
    Route::get('/incidents/{incident}/risk-evaluate', [RiskEvaluationController::class, 'create'])
        ->name('incidents.risk-evaluate.create');
    
        // Evaluación de riesgo (QA)
    Route::post('/incidents/{incident}/risk-evaluate', [RiskEvaluationController::class, 'store'])
        ->name('incidents.risk-evaluate');
    
    // Decisión del comité
    Route::post('/incidents/{incident}/committee-decide', [CommitteeController::class, 'store'])
        ->name('incidents.committee-decide');
    
    // Recuperación de producto (Logística) - FORMULARIO
    Route::get('/incidents/{incident}/recover', [RecoveryController::class, 'create'])
        ->name('incidents.recover.create');

    // Recuperación de producto (Logística)
    Route::post('/incidents/{incident}/recover', [RecoveryController::class, 'store'])
        ->name('incidents.recover');
    
    // Verificación y cierre (Auditoría)
    Route::post('/incidents/{incident}/verify', [VerificationController::class, 'store'])
        ->name('incidents.verify');
    
    // Comunicaciones
    Route::post('/incidents/{incident}/communicate', [CommunicationController::class, 'store'])
        ->name('incidents.communicate');
});
Route::get('/api/products/{product}/batches', function ($productId) {
    $batches = \App\Models\Batch::where('product_id', $productId)->get();
    return response()->json($batches);
});
// Ruta específica para editar (si no funciona el resource)
Route::get('/incidents/{incident}/edit', [IncidentController::class, 'edit'])
    ->name('incidents.edit');

// Decisiones del comité
Route::get('/incidents/{incident}/committee-decide', [CommitteeController::class, 'create'])
    ->name('incidents.committee-decide.create');
    
Route::post('/incidents/{incident}/committee-decide', [CommitteeController::class, 'store'])
    ->name('incidents.committee-decide');

// Historial de auditoría para una decisión específica
Route::get('/recall-decisions/{decision}/history', [AuditController::class, 'showDecisionHistory'])
    ->name('recall-decisions.history')
    ->middleware('auth');

// Todas las auditorías del sistema (opcional)
Route::get('/audits', [AuditController::class, 'index'])
    ->name('audits.index')
    ->middleware('auth');