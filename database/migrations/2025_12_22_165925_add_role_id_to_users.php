<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            // Agrega la columna role_id que es una clave foránea a roles
            $table->foreignId('role_id')->nullable()->constrained('roles');
        });
    }

    public function down(): void {
        Schema::table('users', function (Blueprint $table) {
            // Primero elimina la clave foránea
            $table->dropForeign(['role_id']);
            // Luego elimina la columna
            $table->dropColumn('role_id');
        });
    }
};
