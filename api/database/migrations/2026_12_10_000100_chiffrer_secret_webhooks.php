<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le secret d'un webhook est chiffré avec APP_KEY (décision du lot 4, § 18.5) :
 * la valeur chiffrée ne tient pas dans le varchar(64) du § 7.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('webhooks', function (Blueprint $table) {
            $table->text('secret')->change();
        });
    }

    public function down(): void
    {
        Schema::table('webhooks', function (Blueprint $table) {
            $table->string('secret', 64)->change();
        });
    }
};
