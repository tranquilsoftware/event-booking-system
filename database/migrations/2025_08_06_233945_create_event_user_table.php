<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('event_user', function (Blueprint $table) {
            $table->id();

            # define that this table has FK to event_id & user_id
            $table->foreignId('event_id')->constrained()->onDeleted('cascade');
            $table->foreignId('user_id')->constrained()->onDeleted('cascade');

            # ensure for every event_id instance, there is no duplicate user_id entries.
            $table->unique(['event_id', 'user_id']);

            # required for every migration table... basically creates the created_at & updated_at vars on table
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_user');
    }
};
