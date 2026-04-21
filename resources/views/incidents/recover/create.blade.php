@extends('layouts.app')

@section('content')
<h3>Registrar recuperación de producto</h3>

<form method="POST" action="{{ route('incidents.recover', $incident) }}">
    @csrf

    <div class="mb-3">
        <label>Cantidad recuperada</label>
        <input type="number" name="quantity" class="form-control" required>
    </div>

    <div class="mb-3">
        <label>Observaciones</label>
        <textarea name="notes" class="form-control"></textarea>
    </div>

    <button class="btn btn-success">
        Guardar recuperación
    </button>
</form>
@endsection
