<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('application_id')->constrained('applications');
            $table->foreignId('categorie_id')->nullable()->constrained('categories');
            $table->string('titre', 200);
            $table->text('description')->nullable();
            $table->enum('type', ['bug', 'amelioration', 'nouveaute']);
            // L'ordre des valeurs compte : MySQL trie les ENUM selon cet ordre.
            $table->enum('priorite', ['basse', 'normale', 'haute'])->default('normale');
            $table->decimal('estimation_heures', 6, 1)->nullable();
            $table->enum('statut', ['a_trier', 'a_faire', 'en_cours', 'en_test', 'fait', 'refuse']);
            $table->integer('position')->default(0);
            $table->foreignId('assigne_id')->nullable()->constrained('utilisateurs');
            $table->enum('createur_type', ['utilisateur', 'service']);
            $table->unsignedBigInteger('createur_id');
            $table->string('source', 50)->nullable();
            $table->string('demandeur_externe_id', 100)->nullable();
            $table->string('demandeur_nom', 150)->nullable();
            $table->string('demandeur_email', 255)->nullable();
            $table->timestamp('termine_le')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['statut', 'application_id']);
            $table->index(['source', 'demandeur_externe_id']);
            $table->index('termine_le');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
