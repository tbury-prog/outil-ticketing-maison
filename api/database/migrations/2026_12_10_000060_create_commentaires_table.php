<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commentaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets');
            $table->enum('auteur_type', ['utilisateur', 'service']);
            $table->unsignedBigInteger('auteur_id');
            $table->string('auteur_nom', 150);
            $table->text('texte');
            $table->enum('visibilite', ['interne', 'publique'])->default('interne');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commentaires');
    }
};
