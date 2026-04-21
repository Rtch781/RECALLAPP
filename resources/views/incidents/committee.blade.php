@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card border-danger">
                <div class="card-header bg-danger text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-gavel"></i> Decisión del Comité - Incidente #{{ $incident->id }}
                    </h4>
                </div>

                <div class="card-body">
                    <!-- Resumen del incidente -->
                    <div class="alert alert-info">
                        <h5><i class="fas fa-info-circle"></i> Resumen del Incidente</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Producto:</strong> {{ $incident->product->name ?? 'N/A' }}</p>
                                <p><strong>Lote:</strong> {{ $incident->batch->lot_code ?? 'N/A' }}</p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Tipo:</strong> 
                                    <span class="badge bg-{{ $incident->type == 'recall' ? 'danger' : 'warning' }}">
                                        {{ ucfirst($incident->type) }}
                                    </span>
                                </p>
                                <p><strong>Evaluación de Riesgo:</strong> 
                                    @if($incident->riskEvaluation)
                                    <span class="badge bg-{{ 
                                        $incident->riskEvaluation->risk_level == 'low' ? 'success' : 
                                        ($incident->riskEvaluation->risk_level == 'medium' ? 'warning' : 
                                        ($incident->riskEvaluation->risk_level == 'high' ? 'danger' : 'dark')) 
                                    }}">
                                        {{ ucfirst($incident->riskEvaluation->risk_level) }}
                                    </span>
                                    @else
                                    <span class="badge bg-secondary">No evaluado</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                        @if($incident->riskEvaluation)
                        <div class="mt-2">
                            <p><strong>Recomendación QA:</strong> {{ $incident->riskEvaluation->recommendation }}</p>
                        </div>
                        @endif
                    </div>
                    
                    <!-- Formulario de decisión -->
                    <form action="{{ route('incidents.committee-decide', $incident) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        
                        <!-- Decisión -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">Decisión del Comité *</label>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <div class="card border-success h-100">
                                        <div class="card-body text-center">
                                            <input class="form-check-input" type="radio" name="decision" 
                                                   id="decision_no_recall" value="no_recall" 
                                                   {{ old('decision') == 'no_recall' ? 'checked' : '' }} required>
                                            <label class="form-check-label" for="decision_no_recall">
                                                <h4 class="text-success"><i class="fas fa-check-circle"></i></h4>
                                                <h5 class="text-success">No Recall</h5>
                                                <small class="text-muted">Cerrar el caso</small>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="card border-warning h-100">
                                        <div class="card-body text-center">
                                            <input class="form-check-input" type="radio" name="decision" 
                                                   id="decision_withdrawal" value="withdrawal" 
                                                   {{ old('decision') == 'withdrawal' ? 'checked' : '' }}>
                                            <label class="form-check-label" for="decision_withdrawal">
                                                <h4 class="text-warning"><i class="fas fa-exclamation-triangle"></i></h4>
                                                <h5 class="text-warning">Withdrawal</h5>
                                                <small class="text-muted">Retiro controlado</small>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="card border-danger h-100">
                                        <div class="card-body text-center">
                                            <input class="form-check-input" type="radio" name="decision" 
                                                   id="decision_recall" value="recall" 
                                                   {{ old('decision') == 'recall' ? 'checked' : '' }}>
                                            <label class="form-check-label" for="decision_recall">
                                                <h4 class="text-danger"><i class="fas fa-exclamation-circle"></i></h4>
                                                <h5 class="text-danger">Recall</h5>
                                                <small class="text-muted">Recuperación total</small>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @error('decision')
                                <div class="text-danger small">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <!-- Justificación -->
                        <div class="mb-3">
                            <label for="justification" class="form-label fw-bold">Justificación *</label>
                            <textarea name="justification" id="justification" class="form-control @error('justification') is-invalid @enderror" 
                                      rows="4" placeholder="Justifique la decisión tomada..." required>{{ old('justification') }}</textarea>
                            @error('justification')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <!-- Acta del Comité -->
                        <div class="mb-4">
                            <label for="acta_file" class="form-label fw-bold">Acta del Comité (opcional)</label>
                            <input type="file" name="acta_file" id="acta_file" 
                                   class="form-control @error('acta_file') is-invalid @enderror"
                                   accept=".pdf">
                            <div class="form-text">Suba el acta firmada del comité (solo PDF)</div>
                            @error('acta_file')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <!-- Advertencia -->
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Advertencia:</strong> Esta acción es irreversible. Una vez tomada la decisión, 
                            no podrá ser modificada.
                        </div>
                        
                        <!-- Botones -->
                        <div class="d-flex justify-content-between mt-4">
                            <a href="{{ route('incidents.show', $incident->id) }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Cancelar
                            </a>
                            <button type="submit" class="btn btn-danger">
                                <i class="fas fa-gavel"></i> Registrar Decisión
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript para mostrar advertencia según decisión -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const decisionRadios = document.querySelectorAll('input[name="decision"]');
    const justificationText = document.getElementById('justification');
    
    decisionRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.value === 'recall') {
                justificationText.placeholder = "Justifique por qué se requiere un RECALL completo...";
            } else if (this.value === 'withdrawal') {
                justificationText.placeholder = "Justifique por qué se requiere un WITHDRAWAL controlado...";
            } else {
                justificationText.placeholder = "Justifique por qué NO se requiere recall ni withdrawal...";
            }
        });
    });
});
</script>
@endsection