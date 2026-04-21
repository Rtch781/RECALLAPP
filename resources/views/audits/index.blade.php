@extends('layouts.app')

@section('title', 'Auditoría del Sistema')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-clipboard-list text-primary"></i>
                Auditoría del Sistema
            </h1>
            <p class="text-muted mb-0">Registro completo de todas las actividades</p>
        </div>
        
        <!-- Filtros -->
        <div class="dropdown">
            <button class="btn btn-outline-primary dropdown-toggle" type="button" 
                    id="filterDropdown" data-toggle="dropdown">
                <i class="fas fa-filter"></i> Filtrar
            </button>
            <div class="dropdown-menu dropdown-menu-right p-3" style="min-width: 300px;">
                <form method="GET" action="{{ route('audits.index') }}">
                    <div class="form-group">
                        <label class="small">Evento</label>
                        <select name="event" class="form-control form-control-sm">
                            <option value="">Todos los eventos</option>
                            <option value="created" {{ request('event') == 'created' ? 'selected' : '' }}>Creado</option>
                            <option value="updated" {{ request('event') == 'updated' ? 'selected' : '' }}>Actualizado</option>
                            <option value="deleted" {{ request('event') == 'deleted' ? 'selected' : '' }}>Eliminado</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="small">Desde</label>
                        <input type="date" name="date_from" 
                               value="{{ request('date_from') }}"
                               class="form-control form-control-sm">
                    </div>
                    
                    <div class="form-group">
                        <label class="small">Hasta</label>
                        <input type="date" name="date_to" 
                               value="{{ request('date_to') }}"
                               class="form-control form-control-sm">
                    </div>
                    
                    <div class="d-flex justify-content-between mt-3">
                        <button type="submit" class="btn btn-sm btn-primary">
                            <i class="fas fa-check"></i> Aplicar
                        </button>
                        <a href="{{ route('audits.index') }}" 
                           class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-times"></i> Limpiar
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Resumen -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h1 class="display-4">{{ \OwenIt\Auditing\Models\Audit::count() }}</h1>
                    <p class="mb-0">Total de Registros</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h1 class="display-4">{{ \OwenIt\Auditing\Models\Audit::where('event', 'created')->count() }}</h1>
                    <p class="mb-0">Creaciones</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-dark">
                <div class="card-body text-center">
                    <h1 class="display-4">{{ \OwenIt\Auditing\Models\Audit::where('event', 'updated')->count() }}</h1>
                    <p class="mb-0">Actualizaciones</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body text-center">
                    <h1 class="display-4">{{ \OwenIt\Auditing\Models\Audit::where('event', 'deleted')->count() }}</h1>
                    <p class="mb-0">Eliminaciones</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla de auditorías -->
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th width="10%">Evento</th>
                            <th width="20%">Usuario</th>
                            <th width="25%">Modelo/Objeto</th>
                            <th width="20%">Fecha</th>
                            <th width="15%">IP</th>
                            <th width="10%">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($audits as $audit)
                        <tr>
                            <td>
                                <span class="badge badge-{{ getEventBadgeColor($audit->event) }}">
                                    {{ strtoupper($audit->event) }}
                                </span>
                            </td>
                            <td>
                                @if($audit->user)
                                    <i class="fas fa-user mr-2"></i>
                                    {{ $audit->user->name }}
                                @else
                                    <span class="text-muted">
                                        <i class="fas fa-user-slash mr-2"></i>
                                        Sistema
                                    </span>
                                @endif
                            </td>
                            <td>
                                <div>
                                    <strong>
                                        {{ class_basename($audit->auditable_type ?? 'Desconocido') }}
                                    </strong>
                                    @if($audit->auditable)
                                        <br>
                                        <small class="text-muted">
                                            ID: {{ $audit->auditable_id }}
                                        </small>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div>
                                    {{ $audit->created_at->format('d/m/Y') }}
                                    <br>
                                    <small class="text-muted">
                                        {{ $audit->created_at->format('H:i:s') }}
                                    </small>
                                </div>
                            </td>
                            <td>
                                <small class="text-monospace">
                                    {{ $audit->ip_address }}
                                </small>
                            </td>
                            <td>
                                @if($audit->auditable_type == 'App\\Models\\RecallDecision')
                                <a href="{{ route('recall-decisions.history', $audit->auditable_id) }}"
                                   class="btn btn-sm btn-outline-primary"
                                   title="Ver detalles">
                                    <i class="fas fa-eye"></i>
                                </a>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            
            <!-- Paginación -->
            @if($audits->hasPages())
            <div class="card-footer">
                {{ $audits->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .table-hover tbody tr:hover {
        background-color: rgba(0, 123, 255, 0.05);
    }
    
    .card.bg-primary, .card.bg-success, .card.bg-warning, .card.bg-danger {
        border: none;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
</style>
@endpush

@php
    function getEventBadgeColor($event) {
        switch($event) {
            case 'created': return 'success';
            case 'updated': return 'warning';
            case 'deleted': return 'danger';
            default: return 'secondary';
        }
    }
@endphp