<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Identifiants d'origine des fils et messages importés de xmas.foxlab.be, pour pouvoir relancer l'import sans doublon. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['threads', 'messages'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedInteger('legacy_id')->nullable()->unique();
            });
        }
    }

    public function down(): void
    {
        foreach (['threads', 'messages'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                $table->dropUnique($name.'_legacy_id_unique');
                $table->dropColumn('legacy_id');
            });
        }
    }
};
