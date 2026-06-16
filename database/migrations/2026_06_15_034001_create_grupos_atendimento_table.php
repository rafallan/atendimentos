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
        Schema::create('grupos_atendimento', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 100);
            $table->string('prefixo', 5);
            $table->text('descricao')->nullable();
            $table->integer('prioridade')->default(1)->index();
            $table->integer('peso_chamada')->default(1);
            $table->boolean('ativo')->default(true)->index();
            $table->timestamps();

            $table->unique('prefixo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grupos_atendimento');
    }
};
