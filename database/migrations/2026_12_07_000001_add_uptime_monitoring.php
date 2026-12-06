<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->boolean('monitor_enabled')->default(false);
            $table->unsignedInteger('monitor_revision')->default(0);
            $table->timestamp('last_checked_at')->nullable();
            $table->index(['monitor_enabled', 'last_checked_at']);
        });

        Schema::create('uptime_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->string('status', 24);
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->unsignedInteger('response_ms');
            $table->string('reason', 40)->nullable();
            $table->timestamp('checked_at');
            $table->index(['asset_id', 'checked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('uptime_checks');

        Schema::table('assets', function (Blueprint $table) {
            $table->dropIndex(['monitor_enabled', 'last_checked_at']);
            $table->dropColumn(['monitor_enabled', 'monitor_revision', 'last_checked_at']);
        });
    }
};
