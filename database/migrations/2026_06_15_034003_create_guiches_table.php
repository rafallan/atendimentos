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
        Schema::create('guiches', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 100);
            $table->unsignedInteger('numero');
            $table->enum('status', ['ativo', 'inativo', 'pausado'])->default('ativo')->index();
            $table->foreignId('grupo_atendimento_id')->nullable()->constrained('grupos_atendimento')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('ativo')->default(true)->index();
            $table->timestamps();

            $table->unique('numero');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guiches');
    }
};
