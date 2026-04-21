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
        Schema::create('recall_decisions', function (Blueprint $table) {
    $table->id();
    $table->foreignId('incident_id')->constrained('incidents');
    $table->foreignId('committee_user_id')->constrained('users');
    $table->enum('decision',['no_recall','withdrawal','recall']);
    $table->string('acta_file')->nullable();
    $table->text('justification')->nullable();
    $table->timestamps();
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recall_decisions');
    }
};
