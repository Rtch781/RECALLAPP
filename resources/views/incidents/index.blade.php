@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">Lista de Incidentes</h4>
                    <a href="{{ route('incidents.create') }}" class="btn btn-light btn-sm">
                        <i class="fas fa-plus"></i> Nuevo Incidente
                    </a>
                </div>

                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif
                    
                    @if($incidents->isEmpty())
                        <div class="text-center py-5">
                            <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                            <h5>No hay incidentes registrados</h5>
                            <p class="text-muted">Comienza creando tu primer incidente</p>
                            <a href="{{ route('incidents.create') }}" class="btn btn-primary">Crear Primer Incidente</a>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Producto</th>
                                        <th>Lote</th>
                                        <th>Tipo</th>
                                        <th>Estado</th>
                                        <th>Fecha</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($incidents as $incident)
                                    <tr>
                                        <td>#{{ $incident->id }}</td>
                                        <td>{{ $incident->product->name ?? 'N/A' }}</td>
                                        <td>{{ $incident->batch->lot_code ?? 'N/A' }}</td>
                                        <td>
                                            @if($incident->type == 'recall')
                                                <span class="badge bg-danger">Recall</span>
                                            @elseif($incident->type == 'withdrawal')
                                                <span class="badge bg-warning text-dark">Withdrawal</span>
                                            @else
                                                <span class="badge bg-secondary">Otro</span>
                                            @endif
                                        </td>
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
                                        <td>{{ $incident->created_at->format('d/m/Y H:i') }}</td>
                                        <td>
                                            <a href="{{ route('incidents.show', $incident->id) }}" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i> Ver
                                            </a>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Paginación -->
                        <div class="d-flex justify-content-center">
                            {{ $incidents->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection