@extends('layouts.app')

@section('title', 'Historial de Auditoría - Decisión #' . $decision->id)

@section('content')
<div class="container-fluid py-4">
    <!-- Encabezado -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-history text-primary"></i>
                Historial de Auditoría
            </h1>
            <p class="text-muted mb-0">Decisión #{{ $decision->id }}</p>
        </div>
        <div>
            <a href="{{ route('incidents.show', $decision->incident_id) }}" 
               class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Volver al Incidente
            </a>
        </div>
    </div>

    <!-- Tarjeta de información de la decisión -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-light">
            <h5 class="mb-0">
                <i class="fas fa-info-circle text-info"></i>
                Información de la Decisión
            </h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <p class="mb-2"><strong>ID Decisión:</strong></p>
                    <p class="mb-2"><strong>Incidente:</strong></p>
                    <p class="mb-2"><strong>Decisión:</strong></p>
                    <p class="mb-2"><strong>Creada por:</strong></p>
                </div>
                <div class="col-md-9">
                    <p class="mb-2">#{{ $decision->id }}</p>
                    <p class="mb-2">
                        <a href="{{ route('incidents.show', $decision->incident_id) }}">
                            Incidente #{{ $decision->incident_id }}
                        </a>
                    </p>
                    <p class="mb-2">
                        <span class="badge badge-{{ $decision->decision == 'recall' ? 'danger' : ($decision->decision == 'no_recall' ? 'success' : 'warning') }}">
                            {{ ucfirst(str_replace('_', ' ', $decision->decision)) }}
                        </span>
                    </p>
                    <p class="mb-2">
                        @if($decision->committeeUser)
                            <i class="fas fa-user"></i> {{ $decision->committeeUser->name }}
                        @else
                            <i class="fas fa-user-slash"></i> Usuario no disponible
                        @endif
                    </p>
                </div>
            </div>
            
            @if($decision->justification)
            <div class="mt-3">
                <strong>Justificación:</strong>
                <p class="mb-0 mt-2 p-3 bg-light rounded">{{ $decision->justification }}</p>
            </div>
            @endif
            
            @if($decision->acta_file)
            <div class="mt-3">
                <strong>Archivo Acta:</strong>
                <p class="mb-0 mt-2">
                    <a href="{{ Storage::url($decision->acta_file) }}" 
                       target="_blank" 
                       class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-file-pdf"></i> Ver Acta
                    </a>
                </p>
            </div>
            @endif
        </div>
    </div>

    <!-- Lista de auditorías -->
    <div class="card shadow-sm">
        <div class="card-header bg-light">
            <h5 class="mb-0">
                <i class="fas fa-list text-primary"></i>
                Registros de Auditoría ({{ $audits->count() }})
            </h5>
        </div>
        <div class="card-body p-0">
            @forelse($audits as $audit)
            <div class="audit-item border-bottom p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <!-- Badge del evento -->
                        <span class="badge badge-{{ getEventBadgeColor($audit->event) }} mr-2">
                            {{ strtoupper($audit->event) }}
                        </span>
                        
                        <!-- Información del usuario -->
                        <span class="text-muted">
                            <i class="fas fa-user mr-1"></i>
                            @if($audit->user)
                                {{ $audit->user->name }}
                            @else
                                Sistema
                            @endif
                        </span>
                        
                        <!-- IP -->
                        <span class="text-muted ml-3">
                            <i class="fas fa-desktop mr-1"></i>
                            {{ $audit->ip_address }}
                        </span>
                    </div>
                    
                    <!-- Fecha -->
                    <div class="text-muted">
                        <i class="far fa-clock mr-1"></i>
                        {{ $audit->created_at->format('d/m/Y H:i:s') }}
                    </div>
                </div>
                
                <!-- Detalles de cambios -->
                @if($audit->event == 'updated' && $audit->old_values && $audit->new_values)
                <div class="changes-container">
                    <h6 class="text-muted mb-3">
                        <i class="fas fa-exchange-alt mr-2"></i>Cambios realizados:
                    </h6>
                    
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered">
                            <thead class="thead-light">
                                <tr>
                                    <th width="30%">Campo</th>
                                    <th width="35%">Valor Anterior</th>
                                    <th width="35%">Valor Nuevo</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $oldValues = json_decode($audit->old_values, true);
                                    $newValues = json_decode($audit->new_values, true);
                                @endphp
                                
                                @foreach($newValues as $field => $newValue)
                                    @if(isset($oldValues[$field]) && $oldValues[$field] != $newValue)
                                    <tr>
                                        <td>
                                            <strong>{{ formatFieldName($field) }}</strong>
                                        </td>
                                        <td class="text-danger">
                                            <del>{{ formatFieldValue($field, $oldValues[$field]) }}</del>
                                        </td>
                                        <td class="text-success">
                                            {{ formatFieldValue($field, $newValue) }}
                                        </td>
                                    </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @elseif($audit->event == 'created')
                <div class="alert alert-success mb-0">
                    <i class="fas fa-plus-circle mr-2"></i>
                    <strong>Registro creado</strong>
                    <p class="mb-0 mt-2">
                        Se creó una nueva decisión con los siguientes valores:
                    </p>
                    @php
                        $newValues = json_decode($audit->new_values, true);
                    @endphp
                    <ul class="mb-0 mt-2">
                        @foreach($newValues as $field => $value)
                            <li>
                                <strong>{{ formatFieldName($field) }}:</strong> 
                                {{ formatFieldValue($field, $value) }}
                            </li>
                        @endforeach
                    </ul>
                </div>
                @elseif($audit->event == 'deleted')
                <div class="alert alert-danger mb-0">
                    <i class="fas fa-trash-alt mr-2"></i>
                    <strong>Registro eliminado</strong>
                    <p class="mb-0 mt-2">
                        Se eliminó esta decisión. Valores al momento de eliminación:
                    </p>
                    @php
                        $oldValues = json_decode($audit->old_values, true);
                    @endphp
                    <ul class="mb-0 mt-2">
                        @foreach($oldValues as $field => $value)
                            <li>
                                <strong>{{ formatFieldName($field) }}:</strong> 
                                {{ formatFieldValue($field, $value) }}
                            </li>
                        @endforeach
                    </ul>
                </div>
                @endif
                
                <!-- Información adicional -->
                <div class="mt-3 pt-3 border-top">
                    <div class="row">
                        <div class="col-md-6">
                            <small class="text-muted">
                                <i class="fas fa-globe mr-1"></i>
                                <strong>URL:</strong> 
                                {{ Str::limit($audit->url, 60) }}
                            </small>
                        </div>
                        <div class="col-md-6">
                            <small class="text-muted">
                                <i class="fas fa-window-maximize mr-1"></i>
                                <strong>User Agent:</strong> 
                                {{ Str::limit($audit->user_agent, 80) }}
                            </small>
                        </div>
                    </div>
                </div>
            </div>
            @empty
            <div class="text-center py-5">
                <i class="fas fa-history fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No hay registros de auditoría</h5>
                <p class="text-muted">Aún no se han registrado cambios para esta decisión.</p>
            </div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .audit-item {
        transition: background-color 0.2s;
    }
    
    .audit-item:hover {
        background-color: #f8f9fa;
    }
    
    .badge-created {
        background-color: #28a745;
    }
    
    .badge-updated {
        background-color: #ffc107;
        color: #212529;
    }
    
    .badge-deleted {
        background-color: #dc3545;
    }
    
    .changes-container {
        background-color: #f8f9fa;
        border-radius: 5px;
        padding: 15px;
    }
    
    .table-sm th, .table-sm td {
        padding: 8px 12px;
    }
</style>
@endpush

@php
    // Funciones helpers para formatear
    function getEventBadgeColor($event) {
        switch($event) {
            case 'created': return 'success';
            case 'updated': return 'warning';
            case 'deleted': return 'danger';
            default: return 'secondary';
        }
    }
    
    function formatFieldName($field) {
        $names = [
            'incident_id' => 'Incidente ID',
            'committee_user_id' => 'Usuario del Comité',
            'decision' => 'Decisión',
            'justification' => 'Justificación',
            'acta_file' => 'Archivo Acta',
            'created_at' => 'Fecha Creación',
            'updated_at' => 'Fecha Actualización',
        ];
        
        return $names[$field] ?? ucfirst(str_replace('_', ' ', $field));
    }
    
    function formatFieldValue($field, $value) {
        if ($field == 'decision') {
            $decisions = [
                'recall' => 'Realizar Recall',
                'no_recall' => 'No realizar Recall',
                'investigation' => 'Requiere Investigación',
            ];
            return $decisions[$value] ?? $value;
        }
        
        if (empty($value)) {
            return '<span class="text-muted">(Vacío)</span>';
        }
        
        return $value;
    }
@endphp