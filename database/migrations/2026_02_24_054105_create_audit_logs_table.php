<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->ipAddress();
            $table->string('url')->nullable();
            $table->json('request_payload')->nullable();
            $table->text('message')->nullable();
            $table->json('metadata')->nullable();
            $table->string('log_type');
            $table->string('status');
            $table->uuid('request_id');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
