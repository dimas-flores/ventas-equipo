<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_type', 40)->index();
            $table->string('action', 180);
            $table->string('route_name')->nullable()->index();
            $table->string('method', 10)->nullable();
            $table->string('path', 500)->nullable();
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->string('user_identifier')->nullable();
            $table->string('ip_address', 45)->nullable()->index();
            $table->string('browser', 100)->nullable();
            $table->string('platform', 100)->nullable();
            $table->string('device', 60)->nullable();
            $table->string('session_hash', 64)->nullable()->index();
            $table->text('user_agent')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['created_at', 'event_type']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
