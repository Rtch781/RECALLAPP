<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Recovery extends Model
{
    protected $fillable = [
        'incident_id',
        'quantity',
        'notes',
        'user_id',
    ];

    public function incident()
    {
        return $this->belongsTo(Incident::class);
    }
}
