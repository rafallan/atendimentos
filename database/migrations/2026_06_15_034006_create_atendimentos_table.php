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
        Schema::create('atendimentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('senha_id')->unique()->constrained('senhas')->cascadeOnDelete();
            $table->foreignId('guiche_id')->constrained('guiches')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('iniciado_em');
            $table->dateTime('finalizado_em')->nullable();
            $table->enum('status', ['em_atendimento', 'finalizado', 'ausente', 'cancelado'])->default('em_atendimento')->index();
            $table->text('observacao')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('atendimentos');
    }
};
