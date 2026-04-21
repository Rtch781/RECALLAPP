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
        Schema::create('incidents', function (Blueprint $table) {
    $table->id();
    $table->foreignId('product_id')->constrained('products');
    $table->foreignId('batch_id')->constrained('batches');
    $table->foreignId('user_id')->constrained('users');
    $table->enum('type',['withdrawal','recall','other'])->default('other');
    $table->text('description');
    $table->enum('status',[
        'detected','evaluated','committee','executing','verifying','closed'
    ])->default('detected');
    $table->string('evidence_file')->nullable();
    $table->timestamps();
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('incidents');
    }
};
