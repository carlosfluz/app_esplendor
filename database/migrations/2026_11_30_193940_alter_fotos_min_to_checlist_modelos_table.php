<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('checklist_modelos', function (Blueprint $table) {
            Schema::table('checklist_modelos', function (Blueprint $table) {
                $table->unsignedTinyInteger('fotos_min')->default(0)->change();
            });

            DB::table('checklist_modelos')->update(['fotos_min' => 0]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('checklist_modelos', function (Blueprint $table) {
            $table->unsignedTinyInteger('fotos_min')->default(4)->change();
        });

        DB::table('checklist_modelos')->update(['fotos_min' => 4]);
    }
};
