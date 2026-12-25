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
        Schema::table('grupos_atendimento', function (Blueprint $table) {
            $table->boolean('eh_prioritario')->default(false)->after('peso_chamada')->index();
            $table->unsignedTinyInteger('nivel_prioridade')->default(4)->after('eh_prioritario')->index();
        });

        Schema::table('tipos_prioridade', function (Blueprint $table) {
            $table->unsignedTinyInteger('nivel_prioridade')->default(2)->after('descricao')->index();
            $table->string('sigla', 5)->nullable()->after('nivel_prioridade');
            $table->string('cor', 20)->default('sky')->after('sigla');
            $table->boolean('exige_comprovante')->default(false)->after('cor');
            $table->boolean('exibir_no_painel')->default(false)->after('exige_comprovante');
            $table->string('base_legal', 120)->nullable()->after('exibir_no_painel');
            $table->unsignedSmallInteger('ordem')->default(10)->after('base_legal');
        });

        Schema::table('guiches', function (Blueprint $table) {
            $table->boolean('exclusivo_grupo')->default(false)->after('grupo_atendimento_id');
            $table->string('motivo_pausa', 120)->nullable()->after('status');
            $table->dateTime('pausado_em')->nullable()->after('motivo_pausa');
        });

        Schema::table('senhas', function (Blueprint $table) {
            $table->string('status', 20)->default('aguardando')->change();
            $table->string('token', 32)->nullable()->unique()->after('codigo');
            $table->unsignedTinyInteger('nivel_prioridade')->default(4)->after('tipo_prioridade_id')->index();
            $table->foreignId('origem_guiche_id')->nullable()->after('guiche_id')->constrained('guiches')->nullOnDelete();
            $table->unsignedSmallInteger('rechamadas_count')->default(0)->after('origem_guiche_id');
            $table->dateTime('transferida_em')->nullable()->after('rechamadas_count');
            $table->string('observacao_triagem', 255)->nullable()->after('transferida_em');

            $table->index(['data_referencia', 'status', 'nivel_prioridade', 'emitida_em'], 'senhas_fila_prioridade_idx');
        });

        Schema::table('chamadas', function (Blueprint $table) {
            $table->index(['chamada_em', 'tipo'], 'chamadas_data_tipo_idx');
        });

        Schema::table('configuracoes_atendimento', function (Blueprint $table) {
            $table->string('estrategia', 40)->default('hibrido_com_afinidade')->after('nome');
            $table->unsignedSmallInteger('tempo_maximo_espera_comum_minutos')->default(45)->after('quantidade_prioritaria');
            $table->unsignedSmallInteger('tempo_maximo_espera_prioritario_minutos')->default(15)->after('tempo_maximo_espera_comum_minutos');
            $table->unsignedTinyInteger('maximo_rechamadas')->default(3)->after('tempo_rechamada_segundos');
            $table->boolean('permitir_rechamada_ausente')->default(true)->after('maximo_rechamadas');
            $table->string('nome_unidade', 120)->default('Atendimento ao Público')->after('usar_audio');
            $table->string('mensagem_painel', 255)->nullable()->after('nome_unidade');
            $table->string('tema_painel', 20)->default('escuro')->after('mensagem_painel');
            $table->boolean('exibir_fila_painel')->default(true)->after('tema_painel');
            $table->boolean('exibir_tempo_estimado_painel')->default(true)->after('exibir_fila_painel');
            $table->unsignedTinyInteger('intervalo_atualizacao_segundos')->default(3)->after('exibir_tempo_estimado_painel');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('configuracoes_atendimento', function (Blueprint $table) {
            $table->dropColumn([
                'estrategia',
                'tempo_maximo_espera_comum_minutos',
                'tempo_maximo_espera_prioritario_minutos',
                'maximo_rechamadas',
                'permitir_rechamada_ausente',
                'nome_unidade',
                'mensagem_painel',
                'tema_painel',
                'exibir_fila_painel',
                'exibir_tempo_estimado_painel',
                'intervalo_atualizacao_segundos',
            ]);
        });

        Schema::table('chamadas', function (Blueprint $table) {
            $table->dropIndex('chamadas_data_tipo_idx');
        });

        Schema::table('senhas', function (Blueprint $table) {
            $table->dropIndex('senhas_fila_prioridade_idx');
            $table->dropConstrainedForeignId('origem_guiche_id');
            $table->dropColumn([
                'token',
                'nivel_prioridade',
                'rechamadas_count',
                'transferida_em',
                'observacao_triagem',
            ]);
        });

        Schema::table('guiches', function (Blueprint $table) {
            $table->dropColumn([
                'exclusivo_grupo',
                'motivo_pausa',
                'pausado_em',
            ]);
        });

        Schema::table('tipos_prioridade', function (Blueprint $table) {
            $table->dropColumn([
                'nivel_prioridade',
                'sigla',
                'cor',
                'exige_comprovante',
                'exibir_no_painel',
                'base_legal',
                'ordem',
            ]);
        });

        Schema::table('grupos_atendimento', function (Blueprint $table) {
            $table->dropColumn([
                'eh_prioritario',
                'nivel_prioridade',
            ]);
        });
    }
};
