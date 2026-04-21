@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-warning text-dark">
                    <h4 class="mb-0">
                        <i class="fas fa-edit"></i> Editar Incidente #{{ $incident->id }}
                    </h4>
                </div>

                <div class="card-body">
                    <!-- Verificación de estado -->
                    @if($incident->status !== 'detected')
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>No se puede editar:</strong> Este incidente ya fue evaluado.
                            Estado actual: <span class="badge bg-info">{{ ucfirst($incident->status) }}</span>
                        </div>
                        <a href="{{ route('incidents.show', $incident->id) }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Volver al detalle
                        </a>
                    @else
                        <!-- Mostrar errores de validación -->
                        @if($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <!-- Formulario de edición -->
                        <form action="{{ route('incidents.update', $incident) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')

                            <!-- Producto -->
                            <div class="mb-3">
                                <label for="product_id" class="form-label fw-bold">Producto *</label>
                                <select name="product_id" id="product_id" class="form-select @error('product_id') is-invalid @enderror" required>
                                    <option value="">Seleccione un producto</option>
                                    @foreach($products as $product)
                                        <option value="{{ $product->id }}" 
                                            {{ old('product_id', $incident->product_id) == $product->id ? 'selected' : '' }}>
                                            {{ $product->code }} - {{ $product->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('product_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Lote -->
                            <div class="mb-3">
                                <label for="batch_id" class="form-label fw-bold">Lote *</label>
                                <select name="batch_id" id="batch_id" class="form-select @error('batch_id') is-invalid @enderror" required>
                                    <option value="">Seleccione un lote</option>
                                    @foreach($batches as $batch)
                                        <option value="{{ $batch->id }}" 
                                            {{ old('batch_id', $incident->batch_id) == $batch->id ? 'selected' : '' }}>
                                            {{ $batch->lot_code }}
                                            (Fab: {{ $batch->manufacture_date ? date('d/m/Y', strtotime($batch->manufacture_date)) : 'N/A' }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('batch_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Tipo de Incidente -->
                            <div class="mb-3">
                                <label class="form-label fw-bold">Tipo de Incidente *</label>
                                <div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="type" id="type_recall" 
                                               value="recall" {{ old('type', $incident->type) == 'recall' ? 'checked' : '' }} required>
                                        <label class="form-check-label" for="type_recall">Recall</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="type" id="type_withdrawal" 
                                               value="withdrawal" {{ old('type', $incident->type) == 'withdrawal' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="type_withdrawal">Withdrawal</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="type" id="type_other" 
                                               value="other" {{ old('type', $incident->type) == 'other' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="type_other">Otro</label>
                                    </div>
                                </div>
                                @error('type')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Descripción -->
                            <div class="mb-3">
                                <label for="description" class="form-label fw-bold">Descripción del Problema *</label>
                                <textarea name="description" id="description" class="form-control @error('description') is-invalid @enderror" 
                                          rows="5" placeholder="Describa el problema detalladamente..." required>{{ old('description', $incident->description) }}</textarea>
                                @error('description')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Archivo Actual -->
                            @if($incident->evidence_file)
                            <div class="mb-3">
                                <label class="form-label fw-bold">Archivo Actual</label>
                                <div class="p-3 bg-light rounded border">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <i class="fas fa-paperclip text-primary"></i>
                                            <span class="ms-2">{{ basename($incident->evidence_file) }}</span>
                                        </div>
                                        <div>
                                            <a href="{{ asset('storage/' . $incident->evidence_file) }}" 
                                               target="_blank" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i> Ver
                                            </a>
                                            <button type="button" class="btn btn-sm btn-outline-danger" 
                                                    onclick="document.getElementById('remove_file').value = '1'; 
                                                            document.getElementById('current_file_info').style.display = 'none';
                                                            document.getElementById('file_removed_alert').style.display = 'block';">
                                                <i class="fas fa-trash"></i> Eliminar
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Campo oculto para eliminar archivo -->
                                <input type="hidden" name="remove_file" id="remove_file" value="0">
                                
                                <!-- Alertas -->
                                <div id="file_removed_alert" class="alert alert-warning mt-2" style="display: none;">
                                    <i class="fas fa-exclamation-triangle"></i> El archivo será eliminado al guardar los cambios.
                                </div>
                                <div id="current_file_info">
                                    <small class="text-muted">El archivo actual se conservará si no selecciona uno nuevo.</small>
                                </div>
                            </div>
                            @endif

                            <!-- Nuevo Archivo -->
                            <div class="mb-4">
                                <label for="evidence_file" class="form-label fw-bold">
                                    {{ $incident->evidence_file ? 'Nuevo Archivo (opcional)' : 'Archivo de Evidencia (opcional)' }}
                                </label>
                                <input type="file" name="evidence_file" id="evidence_file" 
                                       class="form-control @error('evidence_file') is-invalid @enderror"
                                       accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                                <div class="form-text">
                                    Formatos aceptados: PDF, JPG, PNG, DOC, DOCX (máx. 5MB)
                                    @if($incident->evidence_file)
                                        <br>Seleccione un archivo para reemplazar el actual.
                                    @endif
                                </div>
                                @error('evidence_file')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Botones -->
                            <div class="d-flex justify-content-between pt-3 border-top">
                                <a href="{{ route('incidents.show', $incident->id) }}" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Cancelar
                                </a>
                                <button type="submit" class="btn btn-warning">
                                    <i class="fas fa-save"></i> Guardar Cambios
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript para actualizar lotes cuando cambia el producto -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const productSelect = document.getElementById('product_id');
    const batchSelect = document.getElementById('batch_id');
    
    // Si cambia el producto, necesitamos recargar los lotes
    productSelect.addEventListener('change', function() {
        const productId = this.value;
        
        if (!productId) {
            batchSelect.innerHTML = '<option value="">Seleccione un producto primero</option>';
            return;
        }
        
        // URL para obtener lotes del producto seleccionado
        const url = `{{ url("/") }}/api/products/${productId}/batches`;
        
        fetch(url)
            .then(response => response.json())
            .then(data => {
                batchSelect.innerHTML = '<option value="">Seleccione un lote</option>';
                data.forEach(batch => {
                    const option = document.createElement('option');
                    option.value = batch.id;
                    const fabDate = batch.manufacture_date ? new Date(batch.manufacture_date).toLocaleDateString('es-ES') : 'N/A';
                    option.textContent = `${batch.lot_code} (Fab: ${fabDate})`;
                    batchSelect.appendChild(option);
                });
            })
            .catch(error => {
                console.error('Error al cargar lotes:', error);
                batchSelect.innerHTML = '<option value="">Error al cargar lotes</option>';
            });
    });
});
</script>
@endsection