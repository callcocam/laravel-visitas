<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function getConnection(): ?string
    {
        return config('visitas.conexao');
    }

    public function up(): void
    {
        // `pais` passa a aceitar também "local" e "desconhecido".
        Schema::table('visitas', function (Blueprint $table) {
            $table->string('pais', 12)->nullable()->change();
        });

        Schema::table('visitas', function (Blueprint $table) {
            $table->string('regiao', 50)->nullable()->after('pais');
            $table->string('cidade', 100)->nullable()->after('regiao');
        });

        Schema::table('visitas_diarias', function (Blueprint $table) {
            $table->dropUnique('visitas_diarias_chave_unica');
        });

        Schema::table('visitas_diarias', function (Blueprint $table) {
            $table->string('pais', 12)->default('')->change();
        });

        Schema::table('visitas_diarias', function (Blueprint $table) {
            $table->string('regiao', 50)->default('')->after('pais');
            $table->string('cidade', 100)->default('')->after('regiao');

            $table->unique(
                ['dia', 'site_key', 'caminho', 'origem', 'dispositivo', 'pais', 'regiao', 'cidade'],
                'visitas_diarias_chave_unica_v2',
            );
        });

        // Na v0.1 o país desconhecido era ''; agora é "desconhecido".
        DB::connection($this->getConnection())->table('visitas_diarias')->where('pais', '')->update(['pais' => 'desconhecido']);
    }

    public function down(): void
    {
        Schema::table('visitas_diarias', function (Blueprint $table) {
            $table->dropUnique('visitas_diarias_chave_unica_v2');
        });

        Schema::table('visitas_diarias', function (Blueprint $table) {
            $table->dropColumn(['regiao', 'cidade']);
        });

        Schema::table('visitas_diarias', function (Blueprint $table) {
            $table->unique(['dia', 'site_key', 'caminho', 'origem', 'dispositivo', 'pais'], 'visitas_diarias_chave_unica');
        });

        Schema::table('visitas', function (Blueprint $table) {
            $table->dropColumn(['regiao', 'cidade']);
        });
    }
};
