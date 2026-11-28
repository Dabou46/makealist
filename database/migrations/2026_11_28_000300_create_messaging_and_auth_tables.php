<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Messagerie, notifications, rappels et liens magiques.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Un fil = une question sur une envie (item_id, visible de tous sous l'envie) ou un message privé.
        // anonymous : le côté destinataire ne reçoit jamais le nom de celui qui a lancé le fil.
        Schema::create('threads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gift_list_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('asker_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('anonymous')->default(true);
            $table->timestamp('last_at')->nullable();
            $table->timestamps();
            $table->index('asker_id');
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thread_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
            $table->index(['thread_id', 'created_at']);
        });

        Schema::create('thread_reads', function (Blueprint $table) {
            $table->foreignId('thread_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at');
            $table->primary(['thread_id', 'user_id']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        // Rappels déjà envoyés (un seul de chaque sorte par personne et par événement).
        Schema::create('reminder_log', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 30);
            $table->timestamp('sent_at');
            $table->primary(['user_id', 'event_id', 'kind']);
        });

        // Liens magiques : seul le hachage du jeton est stocké.
        Schema::create('login_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->string('redirect_to', 255)->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_tokens');
        Schema::dropIfExists('reminder_log');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('thread_reads');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('threads');
    }
};
