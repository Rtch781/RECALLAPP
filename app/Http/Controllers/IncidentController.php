<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\Product;
use App\Models\Batch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;


class IncidentController extends Controller
{
    public function index()
    {
        $incidents = Incident::with(['product', 'batch', 'user', 'riskEvaluation', 'recallDecision'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);
        
        return view('incidents.index', compact('incidents'));
    }

    public function create()
    {
        $products = Product::all();
        return view('incidents.create', compact('products'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'batch_id' => 'required|exists:batches,id',
            'type' => 'required|in:recall,withdrawal,other',
            'description' => 'required|string|min:20|max:2000',
            'evidence_file' => 'nullable|file|mimes:pdf,jpg,png,doc,docx|max:5120'
        ]);

        // Guardar archivo si existe
        $evidencePath = null;
        if ($request->hasFile('evidence_file')) {
            $evidencePath = $request->file('evidence_file')->store('evidence', 'public');
        }

        Incident::create([
            'product_id' => $request->product_id,
            'batch_id' => $request->batch_id,
            'user_id' => Auth::id(),
            'type' => $request->type,
            'description' => $request->description,
            'evidence_file' => $evidencePath,
            'status' => 'detected'
        ]);

        return redirect()->route('incidents.index')
            ->with('success', 'Incidente creado exitosamente.');
    }

    public function show(Incident $incident)
    {
        // Cargar todas las relaciones para la vista detalle
        $incident->load([
            'product', 
            'batch', 
            'user', 
            'riskEvaluation', 
            'recallDecision',
            'recoveries',
            'verification',
            'communications'
        ]);
        
        return view('incidents.show', compact('incident'));
    }

    public function edit(Incident $incident)
    {
        // Solo permitir edición si está en estado 'detected'
        if ($incident->status !== 'detected') {
            return redirect()->route('incidents.show', $incident->id)
                ->with('error', 'No se puede editar un incidente que ya fue evaluado.');
        }
        
        $products = Product::all();
        $batches = Batch::where('product_id', $incident->product_id)->get();
        
        return view('incidents.edit', compact('incident', 'products', 'batches'));
    }

   public function update(Request $request, Incident $incident)
{
    // Solo permitir actualización si está en estado 'detected'
    if ($incident->status !== 'detected') {
        return redirect()->route('incidents.show', $incident->id)
            ->with('error', 'No se puede editar un incidente que ya fue evaluado.');
    }

    $request->validate([
        'product_id' => 'required|exists:products,id',
        'batch_id' => 'required|exists:batches,id',
        'type' => 'required|in:recall,withdrawal,other',
        'description' => 'required|string|min:20|max:2000',
        'evidence_file' => 'nullable|file|mimes:pdf,jpg,png,doc,docx|max:5120'
    ]);

    $data = [
        'product_id' => $request->product_id,
        'batch_id' => $request->batch_id,
        'type' => $request->type,
        'description' => $request->description,
    ];

    // Manejo del archivo
    if ($request->hasFile('evidence_file')) {
        // Eliminar archivo anterior si existe
        if ($incident->evidence_file) {
            Storage::disk('public')->delete($incident->evidence_file);
        }

        // Guardar nuevo archivo
        $path = $request->file('evidence_file')->store('evidence', 'public');
        $data['evidence_file'] = $path;

    } elseif ($request->has('remove_file') && $request->remove_file == '1') {
        // Eliminar archivo si el usuario lo solicita
        if ($incident->evidence_file) {
            Storage::disk('public')->delete($incident->evidence_file);
        }
        $data['evidence_file'] = null;
    }

    $incident->update($data);

    return redirect()->route('incidents.show', $incident->id)
        ->with('success', 'Incidente actualizado exitosamente.');
}


    public function destroy(Incident $incident)
    {
        // Solo permitir eliminación si está en estado 'detected'
        if ($incident->status !== 'detected') {
            return redirect()->route('incidents.show', $incident->id)
                ->with('error', 'No se puede eliminar un incidente que ya fue evaluado.');
        }

        // Eliminar archivo de evidencia si existe
        if ($incident->evidence_file) {
            Storage::disk('public')->delete($incident->evidence_file);
        }

        $incident->delete();

        return redirect()->route('incidents.index')
            ->with('success', 'Incidente eliminado exitosamente.');
    }
}