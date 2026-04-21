<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
       Schema::create('risk_evaluations', function (Blueprint $table) {
    $table->id();
    $table->foreignId('incident_id')->constrained('incidents');
    $table->foreignId('qa_user_id')->constrained('users');
    $table->enum('risk_level',['low','medium','high','critical']);
    $table->text('notes')->nullable();
    $table->text('recommendation')->nullable();
    $table->timestamps();
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('risk_evaluations');
    }
};
