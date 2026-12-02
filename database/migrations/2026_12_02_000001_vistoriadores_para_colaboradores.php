<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Três níveis de acesso:
 *  - vistoriador e motorista → usam o WhatsApp; ficam em "colaboradores", identificados pelo número
 *  - administrador           → usa o painel web; fica em "users"
 *
 * A tabela "vistoriadores" vira "colaboradores" (os checklists continuam apontando para ela).
 * Uma pessoa pode ter mais de um perfil (ex.: motorista que também faz vistoria).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('vistoriadores', 'colaboradores');

        Schema::table('colaboradores', function (Blueprint $table) {
            $table->json('perfis')->nullable()->after('whatsapp');  // ["vistoriador","motorista"]
            $table->string('funcao')->nullable()->after('nome');    // texto livre: Motorista, Vistoriador...
            // Rota/contrato padrão do motorista (a "ROTA: MOVO" do controle em papel)
            $table->foreignId('contrato_id')->nullable()->after('empresa_id')->constrained('contratos')->nullOnDelete();
        });

        DB::table('colaboradores')->update(['perfis' => json_encode(['vistoriador'])]);

        Schema::table('users', function (Blueprint $table) {
            $table->string('perfil', 20)->default('administrador')->after('email');
            $table->boolean('ativo')->default(true)->after('perfil');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['perfil', 'ativo']);
        });

        Schema::table('colaboradores', function (Blueprint $table) {
            $table->dropConstrainedForeignId('contrato_id');
            $table->dropColumn(['perfis', 'funcao']);
        });

        Schema::rename('colaboradores', 'vistoriadores');
    }
};
