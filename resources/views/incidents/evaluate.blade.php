@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card border-warning">
                <div class="card-header bg-warning text-dark">
                    <h4 class="mb-0">
                        <i class="fas fa-clipboard-check"></i> Evaluación de Riesgo - Incidente #{{ $incident->id }}
                    </h4>
                </div>

                <div class="card-body">
                    <!-- Resumen del incidente -->
                    <div class="alert alert-info mb-4">
                        <h5><i class="fas fa-info-circle"></i> Información del Incidente</h5>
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
                                <p><strong>Estado actual:</strong> 
                                    <span class="badge bg-info">{{ ucfirst($incident->status) }}</span>
                                </p>
                            </div>
                        </div>
                        <div class="mt-2">
                            <p><strong>Descripción:</strong> {{ $incident->description }}</p>
                        </div>
                    </div>
                    
                    <!-- Formulario de evaluación -->
                    <form action="{{ route('incidents.risk-evaluate', $incident) }}" method="POST">
                        @csrf
                        
                        <!-- Nivel de Riesgo -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">Nivel de Riesgo *</label>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="card border-success h-100">
                                        <div class="card-body text-center">
                                            <input class="form-check-input" type="radio" name="risk_level" 
                                                   id="risk_low" value="low" {{ old('risk_level') == 'low' ? 'checked' : '' }} required>
                                            <label class="form-check-label" for="risk_low">
                                                <h4 class="text-success"><i class="fas fa-check-circle"></i></h4>
                                                <h5 class="text-success">Bajo</h5>
                                                <small class="text-muted">No requiere acción inmediata</small>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="card border-warning h-100">
                                        <div class="card-body text-center">
                                            <input class="form-check-input" type="radio" name="risk_level" 
                                                   id="risk_medium" value="medium" {{ old('risk_level') == 'medium' ? 'checked' : '' }}>
                                            <label class="form-check-label" for="risk_medium">
                                                <h4 class="text-warning"><i class="fas fa-exclamation-triangle"></i></h4>
                                                <h5 class="text-warning">Medio</h5>
                                                <small class="text-muted">Considerar monitoreo</small>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="card border-danger h-100">
                                        <div class="card-body text-center">
                                            <input class="form-check-input" type="radio" name="risk_level" 
                                                   id="risk_high" value="high" {{ old('risk_level') == 'high' ? 'checked' : '' }}>
                                            <label class="form-check-label" for="risk_high">
                                                <h4 class="text-danger"><i class="fas fa-exclamation-circle"></i></h4>
                                                <h5 class="text-danger">Alto</h5>
                                                <small class="text-muted">Posible recall/withdrawal</small>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="card border-dark h-100">
                                        <div class="card-body text-center">
                                            <input class="form-check-input" type="radio" name="risk_level" 
                                                   id="risk_critical" value="critical" {{ old('risk_level') == 'critical' ? 'checked' : '' }}>
                                            <label class="form-check-label" for="risk_critical">
                                                <h4 class="text-dark"><i class="fas fa-skull-crossbones"></i></h4>
                                                <h5 class="text-dark">Crítico</h5>
                                                <small class="text-muted">Recall inmediato requerido</small>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @error('risk_level')
                                <div class="text-danger small">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <!-- Notas de Evaluación -->
                        <div class="mb-3">
                            <label for="notes" class="form-label fw-bold">Notas de Evaluación *</label>
                            <textarea name="notes" id="notes" class="form-control @error('notes') is-invalid @enderror" 
                                      rows="4" placeholder="Detalle su análisis, hallazgos y consideraciones técnicas..." required>{{ old('notes') }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <!-- Recomendación -->
                        <div class="mb-4">
                            <label for="recommendation" class="form-label fw-bold">Recomendación *</label>
                            <textarea name="recommendation" id="recommendation" class="form-control @error('recommendation') is-invalid @enderror" 
                                      rows="3" placeholder="¿Qué acción recomienda? (Recall, withdrawal, monitoreo, etc.)" required>{{ old('recommendation') }}</textarea>
                            @error('recommendation')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <!-- Información adicional -->
                        <div class="alert alert-warning">
                            <h6><i class="fas fa-exclamation-triangle"></i> Información Importante</h6>
                            <ul class="mb-0">
                                <li>Esta evaluación cambiará el estado del incidente a <strong>"evaluated"</strong></li>
                                <li>Una vez evaluado, el incidente no podrá ser editado por producción</li>
                                <li>Si el riesgo es <strong>"low"</strong>, el caso podría cerrarse directamente</li>
                                <li>Si el riesgo es <strong>"medium" o superior</strong>, pasará a comité</li>
                            </ul>
                        </div>
                        
                        <!-- Botones -->
                        <div class="d-flex justify-content-between mt-4">
                            <a href="{{ route('incidents.show', $incident->id) }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Cancelar
                            </a>
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-clipboard-check"></i> Guardar Evaluación
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript para mostrar información según nivel de riesgo -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const riskRadios = document.querySelectorAll('input[name="risk_level"]');
    const recommendationText = document.getElementById('recommendation');
    
    riskRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.value === 'low') {
                recommendationText.placeholder = "Recomendación (ej: No se requiere acción, solo monitoreo, capacitación al personal, etc.)...";
            } else if (this.value === 'medium') {
                recommendationText.placeholder = "Recomendación (ej: Considerar withdrawal, monitoreo intensivo, investigación adicional, etc.)...";
            } else if (this.value === 'high') {
                recommendationText.placeholder = "Recomendación (ej: Recomendar withdrawal, posible recall, alerta a autoridades, etc.)...";
            } else if (this.value === 'critical') {
                recommendationText.placeholder = "Recomendación (ej: RECALL INMEDIATO REQUERIDO, notificar autoridades, alerta pública, etc.)...";
            }
        });
    });
});
</script>
@endsection