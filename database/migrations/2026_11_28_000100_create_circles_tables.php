<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Personnes et cercles : parents des profils enfants, cercles cloisonnés, droits accordés
 * membre par membre, invitations et couples (exclus des tirages).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Un profil enfant (users.is_managed) est géré par un ou plusieurs adultes.
        Schema::create('guardians', function (Blueprint $table) {
            $table->foreignId('child_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('guardian_id')->constrained('users')->cascadeOnDelete();
            $table->primary(['child_id', 'guardian_id']);
            $table->index('guardian_id');
        });

        // Un cercle (famille, amis, collègues…) ne voit rien d'un autre cercle.
        Schema::create('circles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('kind', 20)->default('family'); // family, friends, colleagues, other
            $table->foreignId('created_by')->constrained('users');
            $table->unsignedInteger('legacy_family_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('circle_members', function (Blueprint $table) {
            $table->foreignId('circle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20)->default('member'); // organizer, member
            $table->timestamp('joined_at')->nullable();
            $table->primary(['circle_id', 'user_id']);
            $table->index('user_id');
        });

        // Droits particuliers, toujours explicites et limités à un cercle :
        // see_reservations (« Qui offre quoi », jamais sur sa propre liste), see_ranking.
        Schema::create('circle_member_permissions', function (Blueprint $table) {
            $table->foreignId('circle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('permission', 40);
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->primary(['circle_id', 'user_id', 'permission']);
        });

        // Une ligne par invitation : suivi des envois, acceptation par jeton (seul le hachage est stocké).
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('circle_id')->constrained()->cascadeOnDelete();
            $table->string('email', 190)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->foreignId('sent_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
            $table->index(['circle_id', 'sent_at']);
        });

        // Couples : exclus l'un de l'autre lors des tirages (module stars). user_a_id < user_b_id.
        Schema::create('couples', function (Blueprint $table) {
            $table->foreignId('user_a_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_b_id')->constrained('users')->cascadeOnDelete();
            $table->primary(['user_a_id', 'user_b_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('couples');
        Schema::dropIfExists('invitations');
        Schema::dropIfExists('circle_member_permissions');
        Schema::dropIfExists('circle_members');
        Schema::dropIfExists('circles');
        Schema::dropIfExists('guardians');
    }
};
