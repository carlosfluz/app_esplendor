<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Fotos do veículo passam a ser opcionais (mínimo 0) em todos os modelos. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checklist_modelos', function (Blueprint $table) {
            $table->unsignedTinyInteger('fotos_min')->default(0)->change();
        });

        DB::table('checklist_modelos')->update(['fotos_min' => 0]);
    }

    public function down(): void
    {
        Schema::table('checklist_modelos', function (Blueprint $table) {
            $table->unsignedTinyInteger('fotos_min')->default(4)->change();
        });

        DB::table('checklist_modelos')->update(['fotos_min' => 4]);
    }
};
