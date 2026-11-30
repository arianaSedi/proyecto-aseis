<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['roles', 'permisos'] as $catalogo) {
            Schema::create($catalogo, function (Blueprint $table) {
                $table->id();
                $table->string('codigo', 80)->unique();
                $table->string('nombre');
                $table->text('descripcion')->nullable();
            });
        }

        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->primary(['user_id', 'role_id']);
        });

        Schema::create('permiso_role', function (Blueprint $table) {
            $table->foreignId('permiso_id')->constrained('permisos')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->primary(['permiso_id', 'role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permiso_role');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('permisos');
        Schema::dropIfExists('roles');
    }
};
