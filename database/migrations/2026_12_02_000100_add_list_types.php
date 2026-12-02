<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Types de liste (docs/TYPES-DE-LISTE.md) : quantités, cagnotte par article, suivi des versements,
 * invités sans compte, tirage au sort, budget et rappels. Montants en euros.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->decimal('budget', 8, 2)->nullable()->after('mode'); // Secret Santa : budget par cadeau
            $table->string('guest_token', 64)->nullable()->unique()->after('budget'); // lien des invités sans compte
        });

        Schema::table('items', function (Blueprint $table) {
            $table->unsignedSmallInteger('quantity')->default(1)->after('priority');
            $table->boolean('group_only')->default(false)->after('quantity'); // cagnotte par article
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->unsignedSmallInteger('quantity')->default(1)->after('kind');
            $table->timestamp('paid_at')->nullable()->after('purchased_at'); // part versée (déclaratif)
            // Invité sans compte : pas de user_id, un prénom, un e-mail facultatif et un lien personnel.
            $table->string('guest_name', 80)->nullable()->after('user_id');
            $table->string('guest_email', 190)->nullable()->after('guest_name');
            $table->char('guest_token_hash', 64)->nullable()->unique()->after('guest_email');
        });
        Schema::table('reservations', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
        });

        // Tirage au sort : qui offre à qui. Personne, pas même l'organisateur, ne voit les paires des autres.
        Schema::create('draws', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('giver_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('receiver_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('revealed_at')->nullable();
            $table->timestamps();
            $table->unique(['event_id', 'giver_id']);
            $table->unique(['event_id', 'receiver_id']);
        });

        // Rappels déjà envoyés : un seul envoi par événement et par sorte de rappel.
        Schema::create('event_reminders', function (Blueprint $table) {
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 30);
            $table->timestamp('sent_at');
            $table->primary(['event_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_reminders');
        Schema::dropIfExists('draws');
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropUnique(['guest_token_hash']);
            $table->dropColumn(['quantity', 'paid_at', 'guest_name', 'guest_email', 'guest_token_hash']);
        });
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn(['quantity', 'group_only']);
        });
        Schema::table('events', function (Blueprint $table) {
            $table->dropUnique(['guest_token']);
            $table->dropColumn(['budget', 'guest_token']);
        });
    }
};
