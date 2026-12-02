<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function getConnection(): ?string
    {
        return config('visitas.conexao');
    }

    public function up(): void
    {
        // Agendamentos de relatório criados pelos comandos (os da config não passam por aqui).
        Schema::create('visitas_relatorios', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('nome', 100)->unique();
            $table->string('site_key', 100)->nullable();
            $table->string('frequencia', 10);
            $table->unsignedTinyInteger('dia_da_semana')->default(1);
            $table->unsignedTinyInteger('dia_do_mes')->default(1);
            $table->unsignedTinyInteger('hora')->default(8);
            $table->string('fuso', 64)->default('America/Sao_Paulo');
            $table->boolean('ativo')->default(true);
            $table->timestamp('criado_em')->useCurrent();
        });

        Schema::create('visitas_relatorio_destinatarios', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('relatorio_id')->constrained('visitas_relatorios')->cascadeOnDelete();
            $table->string('email', 190);
            // Token do link de cancelamento (sem login).
            $table->string('token', 40)->unique();

            $table->unique(['relatorio_id', 'email']);
        });

        // Um envio por agendamento e período: é o que impede mandar duas vezes
        // (vale para agendamentos do banco e da config).
        Schema::create('visitas_relatorio_envios', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('chave', 150);
            $table->date('periodo_inicio');
            $table->date('periodo_fim');
            $table->unsignedSmallInteger('destinatarios')->default(0);
            $table->timestamp('enviado_em');

            $table->unique(['chave', 'periodo_fim']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitas_relatorio_envios');
        Schema::dropIfExists('visitas_relatorio_destinatarios');
        Schema::dropIfExists('visitas_relatorios');
    }
};
