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
      Schema::create('recoveries', function (Blueprint $table) {
    $table->id();
    $table->foreignId('incident_id')->constrained('incidents');
    $table->decimal('recovered_quantity', 8,2)->nullable();
    $table->text('recovery_notes')->nullable();
    $table->foreignId('updated_by')->constrained('users');
    $table->timestamps();
});


    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recoveries');
    }
};
