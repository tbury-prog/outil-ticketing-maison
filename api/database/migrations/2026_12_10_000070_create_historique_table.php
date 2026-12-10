<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historique des tickets (§ 6.5) : en lecture seule, jamais modifié ni supprimé.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historique', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets');
            $table->enum('auteur_type', ['utilisateur', 'service']);
            $table->unsignedBigInteger('auteur_id');
            $table->string('auteur_nom', 150);
            $table->string('action', 50);
            $table->string('champ', 50)->nullable();
            $table->text('ancienne_valeur')->nullable();
            $table->text('nouvelle_valeur')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['ticket_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historique');
    }
};
