<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('contact_messages', function (Blueprint $table) {
    $table->id();

    $table->string('name', 120);
    $table->string('phone', 30)->nullable();
    $table->string('email', 190)->nullable();
    $table->string('subject', 190);
    $table->text('message');

    $table->enum('status', ['new','in_progress','closed'])->default('new');

    // ✅ بدل foreignId
    $table->unsignedInteger('handled_by')->nullable();
    $table->foreign('handled_by')
        ->references('id')->on('users')
        ->nullOnDelete();

    $table->timestamp('handled_at')->nullable();
    $table->text('internal_note')->nullable();

    $table->string('ip', 45)->nullable();
    $table->string('user_agent', 255)->nullable();

    $table->timestamps();
    $table->index(['status','created_at']);
});

    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
    }
};
