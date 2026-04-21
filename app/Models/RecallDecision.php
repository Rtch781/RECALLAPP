<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class RecallDecision extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;
    
    protected $fillable = [
        'incident_id',
        'committee_user_id',
        'decision',
        'justification',
        'acta_file',  // ← CORREGIDO: de 'meta_file' a 'acta_file'
    ];
    
    protected $auditInclude = [
        'incident_id',
        'committee_user_id',
        'decision',
        'justification',
        'acta_file',  // ← CORREGIDO AQUÍ TAMBIÉN
    ];
    
    // Opcional: Relaciones
    public function incident()
    {
        return $this->belongsTo(Incident::class);
    }
    
    public function committeeUser()
    {
        return $this->belongsTo(User::class, 'committee_user_id');
    }
}