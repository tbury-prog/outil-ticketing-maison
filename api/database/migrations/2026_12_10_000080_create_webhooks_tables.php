<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Webhooks sortants (§ 9). Les tables sont créées dès le lot 1 (modèle de
 * données complet du § 7) ; leur logique arrive au lot 4.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhooks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->nullable()->constrained('services');
            $table->string('url', 500);
            $table->json('evenements');
            $table->string('secret', 64);
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('webhook_livraisons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('webhook_id')->constrained('webhooks');
            $table->string('evenement', 50);
            $table->json('payload');
            $table->integer('statut_http')->nullable();
            $table->integer('tentatives')->default(0);
            $table->timestamp('livre_le')->nullable();
            $table->text('derniere_erreur')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_livraisons');
        Schema::dropIfExists('webhooks');
    }
};
