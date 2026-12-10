<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('applications');
            // null = catégorie, sinon sous-catégorie. La limite de 2 niveaux est
            // vérifiée par l'application (validation et modèle Categorie).
            $table->foreignId('parent_id')->nullable()->constrained('categories');
            $table->string('nom', 100);
            $table->integer('ordre')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
