<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Types de ticket gérés dans l'administration (§ 18.6) : ils remplacent la liste
 * fixe bug / amelioration / nouveaute, reprise comme types de départ.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('types_ticket', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('libelle', 100);
            $table->char('couleur', 7);
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        $commun = ['active' => true, 'created_at' => now(), 'updated_at' => now()];
        DB::table('types_ticket')->insert([
            ['code' => 'bug', 'libelle' => 'Bug', 'couleur' => '#DC2626', 'ordre' => 1] + $commun,
            ['code' => 'amelioration', 'libelle' => 'Amélioration', 'couleur' => '#2563EB', 'ordre' => 2] + $commun,
            ['code' => 'nouveaute', 'libelle' => 'Nouvelle fonctionnalité', 'couleur' => '#059669', 'ordre' => 3] + $commun,
        ]);

        Schema::table('tickets', function (Blueprint $table) {
            $table->string('type', 30)->change();
            $table->foreign('type')->references('code')->on('types_ticket');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropForeign(['type']);
            $table->enum('type', ['bug', 'amelioration', 'nouveaute'])->change();
        });
        Schema::dropIfExists('types_ticket');
    }
};
