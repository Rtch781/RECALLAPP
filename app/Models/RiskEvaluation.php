<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiskEvaluation extends Model
{
    use HasFactory;

    protected $fillable = [
        'incident_id',
        'qa_user_id',
        'risk_level',
        'notes',
        'recommendation'
    ];

    protected $casts = [
        'risk_level' => 'string'
    ];

    // Relaciones
    public function incident()
    {
        return $this->belongsTo(Incident::class);
    }

    public function qaUser()
    {
        return $this->belongsTo(User::class, 'qa_user_id');
    }
}