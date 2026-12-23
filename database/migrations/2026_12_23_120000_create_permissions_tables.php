<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('module', 50);
            $table->string('action', 50);
            $table->string('label');
            $table->unique(['module', 'action']);
        });

        Schema::create('permission_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'permission_id']);
        });

        // The application depends on these rows in every environment, so they are not left to a seeder.
        DB::table('permissions')->insert([
            ['module' => 'users', 'action' => 'view', 'label' => 'Użytkownicy: podgląd'],
            ['module' => 'users', 'action' => 'add', 'label' => 'Użytkownicy: dodawanie'],
            ['module' => 'users', 'action' => 'edit', 'label' => 'Użytkownicy: edycja'],
            ['module' => 'users', 'action' => 'delete', 'label' => 'Użytkownicy: usuwanie'],
            ['module' => 'permissions', 'action' => 'view', 'label' => 'Uprawnienia: podgląd'],
            ['module' => 'permissions', 'action' => 'edit', 'label' => 'Uprawnienia: edycja'],
            ['module' => 'guide', 'action' => 'view', 'label' => 'Poradnik CMP: podgląd'],
            ['module' => 'guide', 'action' => 'add', 'label' => 'Poradnik CMP: dodawanie'],
            ['module' => 'guide', 'action' => 'edit', 'label' => 'Poradnik CMP: edycja'],
            ['module' => 'guide', 'action' => 'delete', 'label' => 'Poradnik CMP: usuwanie'],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_user');
        Schema::dropIfExists('permissions');
    }
};
