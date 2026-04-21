@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row">
        <div class="col-md-12">
            <!-- Botón Volver -->
            <div class="mb-3">
                <a href="{{ route('incidents.index') }}" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Volver a la lista
                </a>
            </div>
            
            <!-- Tarjeta Principal -->
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">Incidente #{{ $incident->id }}</h4>
                </div>
                
                <div class="card-body">
                    <!-- Alertas -->
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif
                    
                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif
                    
                    <!-- Información General -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h5 class="border-bottom pb-2">Información General</h5>
                            <table class="table table-sm">
                                <tr>
                                    <th width="40%">Producto:</th>
                                    <td>{{ $incident->product->name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Lote:</th>
                                    <td>{{ $incident->batch->lot_code ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Tipo:</th>
                                    <td>
                                        @if($incident->type == 'recall')
                                            <span class="badge bg-danger">Recall</span>
                                        @elseif($incident->type == 'withdrawal')
                                            <span class="badge bg-warning text-dark">Withdrawal</span>
                                        @else
                                            <span class="badge bg-secondary">Otro</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Estado:</th>
                                    <td>
                                        @php
                                            $statusColors = [
                                                'detected' => 'info',
                                                'evaluated' => 'primary', 
                                                'committee' => 'warning',
                                                'executing' => 'danger',
                                                'verifying' => 'success',
                                                'closed' => 'secondary'
                                            ];
                                        @endphp
                                        <span class="badge bg-{{ $statusColors[$incident->status] ?? 'secondary' }}">
                                            {{ ucfirst($incident->status) }}
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        
                        <div class="col-md-6">
                            <h5 class="border-bottom pb-2">Detalles</h5>
                            <table class="table table-sm">
                                <tr>
                                    <th width="40%">Reportado por:</th>
                                    <td>{{ $incident->user->name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Fecha creación:</th>
                                    <td>{{ $incident->created_at->format('d/m/Y H:i') }}</td>
                                </tr>
                                <tr>
                                    <th>Última actualización:</th>
                                    <td>{{ $incident->updated_at->format('d/m/Y H:i') }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    
                    <!-- Descripción -->
                    <div class="mb-4">
                        <h5 class="border-bottom pb-2">Descripción del Problema</h5>
                        <div class="p-3 bg-light rounded">
                            {{ $incident->description }}
                        </div>
                    </div>
                    
                    <!-- Evidencia -->
                    @if($incident->evidence_file)
                    <div class="mb-4">
                        <h5 class="border-bottom pb-2">Evidencia Adjunta</h5>
                        <div class="p-3 bg-light rounded">
                            <i class="fas fa-file-pdf text-danger"></i>
                            <a href="{{ asset('storage/' . $incident->evidence_file) }}" target="_blank">

                                Ver archivo adjunto
                            </a>
                        </div>
                    </div>
                    @endif
                    <!-- Sección de Acciones -->
<div class="card mt-4">
    <div class="card-header bg-light">
        <h5 class="mb-0">Acciones Disponibles</h5>
    </div>
    <div class="card-body">
        @if($incident->status == 'detected' && auth()->user()->role_id == 3)
            <!-- QA puede evaluar -->
            <a href="{{ route('incidents.risk-evaluate.create', $incident) }}" 
               class="btn btn-warning btn-lg">
               <i class="fas fa-clipboard-check"></i> Evaluar Riesgo (QA)
            </a>
            
       @elseif($incident->status == 'evaluated' && auth()->user()->role_id == 4)
    <!-- Coordinador envía a comité -->
    <form action="{{ route('incidents.status.update', $incident) }}" method="POST" class="d-inline">
        @csrf
        <input type="hidden" name="status" value="committee">
        <button type="submit" class="btn btn-primary btn-lg">
            <i class="fas fa-users"></i> Enviar a Comité
        </button>
    </form>
            
        @elseif($incident->status == 'committee' && auth()->user()->role_id == 5)
            <!-- Comité decide -->
            <a href="{{ route('incidents.committee-decide.create', $incident) }}" 
               class="btn btn-danger btn-lg">
               <i class="fas fa-gavel"></i> Tomar Decisión (Comité)
            </a>
            
        @elseif($incident->status == 'executing' && auth()->user()->role_id == 6)
            <!-- Logística recupera -->
            <a href="{{ route('incidents.recover.create', $incident) }}" 
               class="btn btn-info btn-lg">
               <i class="fas fa-truck"></i> Registrar Recuperación
            </a>
            
        @elseif($incident->status == 'verifying' && auth()->user()->role_id == 7)
            <!-- Auditor verifica -->
            <a href="{{ route('incidents.verify.create', $incident) }}" 
               class="btn btn-success btn-lg">
               <i class="fas fa-check-circle"></i> Verificar y Cerrar
            </a>
            
        @elseif($incident->status == 'closed')
            <div class="alert alert-success">
                <i class="fas fa-lock"></i> Este incidente ha sido cerrado.
            </div>
        @else
            <p class="text-muted">Esperando acción del siguiente responsable...</p>
            <small class="text-muted">
                Estado actual: <strong>{{ ucfirst($incident->status) }}</strong>
            </small>
        @endif
    </div>
</div>
                    
                    
                </div>
            </div>
        </div>
    </div>
</div>
@endsection