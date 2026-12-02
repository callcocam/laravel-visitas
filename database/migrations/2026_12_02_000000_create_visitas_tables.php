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
        // Visitas brutas. Sem IP, sem cookie: só o hash diário do visitante.
        Schema::create('visitas', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('site_key', 100);
            $table->date('dia');
            $table->timestamp('visitado_em');
            $table->string('caminho', 255);
            $table->string('origem', 100)->nullable();
            $table->string('referrer_dominio', 100)->nullable();
            $table->string('utm_source', 100)->nullable();
            $table->string('utm_medium', 100)->nullable();
            $table->string('utm_campaign', 100)->nullable();
            $table->string('dispositivo', 20);
            $table->string('pais', 2)->nullable();
            $table->string('visitante', 32);

            $table->index(['dia', 'site_key']);
        });

        // Agregado por dia, site, página, origem, dispositivo e país.
        Schema::create('visitas_diarias', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->date('dia');
            $table->string('site_key', 100);
            $table->string('caminho', 255);
            $table->string('origem', 100)->default('(direto)');
            $table->string('dispositivo', 20);
            $table->string('pais', 2)->default('');
            $table->unsignedBigInteger('visualizacoes')->default(0);
            $table->unsignedBigInteger('visitantes_unicos')->default(0);

            $table->unique(['dia', 'site_key', 'caminho', 'origem', 'dispositivo', 'pais'], 'visitas_diarias_chave_unica');
            $table->index(['site_key', 'dia']);
        });

        // Totais do dia por site. Os visitantes únicos do dia inteiro não podem
        // ser somados a partir das linhas acima (um visitante vê várias páginas).
        Schema::create('visitas_totais', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->date('dia');
            $table->string('site_key', 100);
            $table->unsignedBigInteger('visualizacoes')->default(0);
            $table->unsignedBigInteger('visitantes_unicos')->default(0);

            $table->unique(['dia', 'site_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitas_totais');
        Schema::dropIfExists('visitas_diarias');
        Schema::dropIfExists('visitas');
    }
};
