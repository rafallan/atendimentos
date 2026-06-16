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
        Schema::create('senhas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grupo_atendimento_id')->constrained('grupos_atendimento')->cascadeOnDelete();
            $table->foreignId('tipo_prioridade_id')->nullable()->constrained('tipos_prioridade')->nullOnDelete();
            $table->string('codigo', 20);
            $table->unsignedInteger('numero');
            $table->date('data_referencia')->index();
            $table->enum('status', ['aguardando', 'chamada', 'atendendo', 'finalizada', 'ausente', 'cancelada'])->default('aguardando')->index();
            $table->dateTime('emitida_em');
            $table->dateTime('chamada_em')->nullable();
            $table->foreignId('guiche_id')->nullable()->constrained('guiches')->nullOnDelete();
            $table->timestamps();

            $table->unique(['codigo', 'data_referencia']);
            $table->unique(['grupo_atendimento_id', 'numero', 'data_referencia']);
            $table->index(['status', 'data_referencia', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('senhas');
    }
};
