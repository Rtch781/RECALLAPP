<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Incident extends Model
{
    protected $fillable = [
        'product_id',
        'batch_id', 
        'user_id',
        'type',
        'description',
        'status',
        'evidence_file'
    ];

    // Relaciones
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function riskEvaluation()
    {
        return $this->hasOne(RiskEvaluation::class);
    }

    public function recallDecision()
    {
        return $this->hasOne(RecallDecision::class);
    }

    public function recoveries()
    {
        return $this->hasMany(Recovery::class);
    }

    public function verification()
    {
        return $this->hasOne(Verification::class);
    }

    public function communications()
    {
        return $this->hasMany(Communication::class);
    }
}