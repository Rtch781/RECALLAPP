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
        Schema::create('verifications', function (Blueprint $table) {
    $table->id();
    $table->foreignId('incident_id')->constrained('incidents');
    $table->foreignId('auditor_user_id')->constrained('users');
    $table->decimal('effectiveness_percent',5,2);
    $table->text('comments')->nullable();
    $table->enum('result',['pass','fail']);
    $table->timestamps();
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('verifications');
    }
};
