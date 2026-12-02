<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Aderência diária: partidas programadas x realizadas por contrato e turno.
 *  - contrato_programacoes: quantas partidas cada contrato tem por turno (fixo, o admin ajusta)
 *  - operacao_turnos: um registro por dia + turno, que o administrador confirma
 *  - operacao_turno_contratos: os números de cada contrato naquele turno
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contratos', function (Blueprint $table) {
            $table->string('nome', 60)->nullable()->after('numero');           // como aparece no relatório: MOVO, PPL...
            $table->unsignedSmallInteger('ordem_relatorio')->default(0)->after('nome');
        });

        Schema::create('contrato_programacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contrato_id')->constrained('contratos')->cascadeOnDelete();
            $table->string('turno', 10); // manha | tarde
            $table->unsignedSmallInteger('partidas')->default(0);
            $table->timestamps();
            $table->unique(['contrato_id', 'turno']);
        });

        Schema::create('operacao_turnos', function (Blueprint $table) {
            $table->id();
            $table->date('data');
            $table->string('turno', 10);
            $table->string('status', 15)->default('aberto'); // aberto | confirmado
            $table->foreignId('confirmado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmado_em')->nullable();
            $table->text('observacoes')->nullable();
            $table->timestamps();
            $table->unique(['data', 'turno']);
        });

        Schema::create('operacao_turno_contratos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operacao_turno_id')->constrained('operacao_turnos')->cascadeOnDelete();
            $table->foreignId('contrato_id')->constrained('contratos');
            $table->unsignedSmallInteger('programadas')->default(0);          // cópia da programação no dia
            $table->unsignedSmallInteger('realizadas_calculadas')->default(0); // contadas das partidas
            $table->unsignedSmallInteger('realizadas')->default(0);           // valor final (o admin pode ajustar)
            $table->boolean('ajustado')->default(false);
            $table->string('observacao')->nullable();
            $table->timestamps();
            $table->unique(['operacao_turno_id', 'contrato_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operacao_turno_contratos');
        Schema::dropIfExists('operacao_turnos');
        Schema::dropIfExists('contrato_programacoes');
        Schema::table('contratos', fn (Blueprint $table) => $table->dropColumn(['nome', 'ordem_relatorio']));
    }
};
