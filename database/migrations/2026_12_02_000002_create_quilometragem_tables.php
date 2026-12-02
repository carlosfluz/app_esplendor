<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Controle de quilometragem individual: cada linha do papel vira uma "partida".
 * O motorista abre (placa, serviço, km inicial) e depois fecha (km final) pelo WhatsApp.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Entrada, Rota interna, Saída, Rota turno... O turno diz em qual coluna da aderência a partida conta.
        Schema::create('tipos_servico', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('nome', 24);               // aparece na lista do WhatsApp (máx. 24)
            $table->string('turno', 10)->nullable();  // manha | tarde | null (não conta na aderência)
            $table->unsignedTinyInteger('ordem')->default(0);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('partidas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('colaborador_id')->constrained('colaboradores');
            $table->foreignId('veiculo_id')->constrained('veiculos');
            $table->foreignId('contrato_id')->nullable()->constrained('contratos')->nullOnDelete();
            $table->foreignId('tipo_servico_id')->constrained('tipos_servico');
            $table->string('status', 25); // aguardando_km_inicial | aberta | fechada | cancelada
            $table->date('data_operacao')->nullable(); // dia em que a partida começou
            $table->string('turno', 10)->nullable();    // copiado do tipo de serviço na abertura
            $table->unsignedInteger('km_inicial')->nullable();
            $table->unsignedInteger('km_final')->nullable();
            $table->unsignedInteger('km_rodados')->nullable();
            // Horários do servidor, não digitados
            $table->timestamp('iniciada_em')->nullable();
            $table->timestamp('encerrada_em')->nullable();
            $table->json('alertas')->nullable(); // ex.: salto de km desde o último registro
            $table->text('observacao')->nullable();
            $table->foreignId('ajustado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['data_operacao', 'turno', 'contrato_id']);
            $table->index(['veiculo_id', 'status']);
            $table->index(['colaborador_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partidas');
        Schema::dropIfExists('tipos_servico');
    }
};
