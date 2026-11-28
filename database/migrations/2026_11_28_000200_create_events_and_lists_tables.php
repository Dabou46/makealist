<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Événements (multi-cercles), destinataires, modules, listes, envies et réservations.
 * Tous les montants sont en euros.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);  // christmas, birthday, wedding, birth, housewarming, permanent
            $table->string('name', 120);
            $table->date('event_date')->nullable(); // nul pour une liste permanente
            $table->string('mode', 20)->default('everyone'); // everyone : chacun a sa liste ; recipients : destinataires désignés
            $table->foreignId('organizer_id')->constrained('users');
            $table->unsignedInteger('legacy_id')->nullable()->unique();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        // Un événement réunit un ou plusieurs cercles.
        Schema::create('event_circles', function (Blueprint $table) {
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('circle_id')->constrained()->cascadeOnDelete();
            $table->primary(['event_id', 'circle_id']);
            $table->index('circle_id');
        });

        // Mode recipients : une ou plusieurs personnes fêtées (jumeaux, mariés…).
        Schema::create('event_recipients', function (Blueprint $table) {
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['event_id', 'user_id']);
        });

        // Modules optionnels : advent, stars, winter_theme, game.
        Schema::create('event_modules', function (Blueprint $table) {
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('module', 30);
            $table->boolean('enabled')->default(true);
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->primary(['event_id', 'module']);
        });

        // La liste d'une personne pour un événement. Elle naît en brouillon.
        Schema::create('gift_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('draft'); // draft, published, hidden
            $table->timestamp('published_at')->nullable();
            $table->timestamp('announced_at')->nullable();
            $table->foreignId('imported_from_list_id')->nullable()->constrained('gift_lists')->nullOnDelete();
            $table->timestamps();
            $table->unique(['event_id', 'owner_id']);
            $table->index('owner_id');
        });

        // Envies et idées secrètes (is_secret : ajoutée par un autre, jamais montrée au propriétaire).
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gift_list_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->decimal('price', 8, 2)->nullable(); // euros
            $table->string('url', 2000)->nullable();
            $table->string('shop', 120)->nullable();
            $table->string('image_url', 2000)->nullable();
            $table->unsignedTinyInteger('priority')->nullable(); // 1 à 3 ; nul pour une idée secrète
            $table->boolean('is_secret')->default(false);
            $table->boolean('group_closed')->default(false); // cadeau commun « complet »
            $table->unsignedInteger('legacy_id')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        // kind = full : « je le prends » ; kind = part : participation à un cadeau commun.
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10)->default('full');
            $table->decimal('amount', 8, 2)->nullable(); // euros
            $table->string('note', 255)->nullable();
            $table->timestamp('purchased_at')->nullable();
            $table->timestamps();
            $table->unique(['item_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('items');
        Schema::dropIfExists('gift_lists');
        Schema::dropIfExists('event_modules');
        Schema::dropIfExists('event_recipients');
        Schema::dropIfExists('event_circles');
        Schema::dropIfExists('events');
    }
};
