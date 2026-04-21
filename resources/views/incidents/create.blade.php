@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">Crear Nuevo Incidente</h4>
                </div>

                <div class="card-body">
                    <form action="{{ route('incidents.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <!-- Producto -->
                        <div class="mb-3">
                            <label for="product_id" class="form-label">Producto *</label>
                            <select name="product_id" id="product_id" class="form-select @error('product_id') is-invalid @enderror" required>
                                <option value="">Seleccione un producto</option>
                                @foreach($products as $product)
                                    <option value="{{ $product->id }}" {{ old('product_id') == $product->id ? 'selected' : '' }}>
                                        {{ $product->code }} - {{ $product->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('product_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Lote (se actualizará con JavaScript según producto) -->
                        <div class="mb-3">
                            <label for="batch_id" class="form-label">Lote *</label>
                            <select name="batch_id" id="batch_id" class="form-select @error('batch_id') is-invalid @enderror" required disabled>
                                <option value="">Primero seleccione un producto</option>
                            </select>
                            @error('batch_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Tipo de Incidente -->
                        <div class="mb-3">
                            <label class="form-label">Tipo de Incidente *</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="type" id="type_recall" value="recall" {{ old('type') == 'recall' ? 'checked' : '' }} required>
                                <label class="form-check-label" for="type_recall">Recall</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="type" id="type_withdrawal" value="withdrawal" {{ old('type') == 'withdrawal' ? 'checked' : '' }}>
                                <label class="form-check-label" for="type_withdrawal">Withdrawal</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="type" id="type_other" value="other" {{ old('type') == 'other' ? 'checked' : '' }}>
                                <label class="form-check-label" for="type_other">Otro</label>
                            </div>
                            @error('type')
                                <div class="text-danger small">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Descripción -->
                        <div class="mb-3">
                            <label for="description" class="form-label">Descripción del Problema *</label>
                            <textarea name="description" id="description" class="form-control @error('description') is-invalid @enderror" 
                                      rows="4" placeholder="Describa el problema detalladamente..." required>{{ old('description') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Archivo de Evidencia -->
                        <div class="mb-3">
                            <label for="evidence_file" class="form-label">Archivo de Evidencia (opcional)</label>
                            <input type="file" name="evidence_file" id="evidence_file" 
                                   class="form-control @error('evidence_file') is-invalid @enderror"
                                   accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                            <div class="form-text">Formatos aceptados: PDF, JPG, PNG, DOC, DOCX (máx. 5MB)</div>
                            @error('evidence_file')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Botones -->
                        <div class="d-flex justify-content-between">
                            <a href="{{ route('incidents.index') }}" class="btn btn-secondary">Cancelar</a>
                            <button type="submit" class="btn btn-primary">Crear Incidente</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript para cargar lotes según producto -->
<script>
console.log('🔧 Iniciando script de cargar lotes...');

document.addEventListener('DOMContentLoaded', function() {
    console.log('✅ DOM cargado');
    
    const productSelect = document.getElementById('product_id');
    const batchSelect = document.getElementById('batch_id');
    
    if (!productSelect) {
        console.error('❌ No se encontró productSelect');
        return;
    }
    if (!batchSelect) {
        console.error('❌ No se encontró batchSelect');
        return;
    }
    
    console.log('✅ Elementos encontrados');
    
    productSelect.addEventListener('change', function() {
        const productId = this.value;
        console.log('📦 Cambio detectado. Product ID:', productId);
        
        if (!productId) {
            console.log('⚠️ No hay productId, deshabilitando lote');
            batchSelect.innerHTML = '<option value="">Primero seleccione un producto</option>';
            batchSelect.disabled = true;
            return;
        }
        
        // URL ABSOLUTA - esto es importante
        const url = `http://localhost/recallApp/laravel/public/api/products/${productId}/batches`;
        console.log('🌐 URL a solicitar:', url);
        
        batchSelect.innerHTML = '<option value="">Cargando lotes...</option>';
        batchSelect.disabled = false;
        
        // Mostrar que está intentando
        console.log('🔄 Intentando fetch a:', url);
        
        fetch(url)
            .then(response => {
                console.log('📥 Respuesta recibida. Status:', response.status);
                console.log('Headers:', [...response.headers.entries()]);
                return response.json();
            })
            .then(data => {
                console.log('✅ Datos recibidos:', data);
                console.log('Cantidad de lotes:', data.length);
                
                if (data && data.length > 0) {
                    batchSelect.innerHTML = '<option value="">Seleccione un lote</option>';
                    data.forEach(batch => {
                        const option = document.createElement('option');
                        option.value = batch.id;
                        option.textContent = batch.lot_code;
                        batchSelect.appendChild(option);
                    });
                    console.log(`✅ ${data.length} lotes cargados en el select`);
                } else {
                    batchSelect.innerHTML = '<option value="">No hay lotes disponibles</option>';
                    console.log('⚠️ No hay lotes para este producto');
                }
            })
            .catch(error => {
                console.error('❌ Error en fetch:', error);
                console.error('Detalle del error:', error.message);
                batchSelect.innerHTML = '<option value="">Error al cargar lotes</option>';
            });
    });
    
    console.log('✅ Event listener configurado correctamente');
    
    // Probar manualmente desde consola:
    console.log('Para probar manualmente, escribe en consola: productSelect.value = 1; productSelect.dispatchEvent(new Event("change"))');
});
</script>
@endsection