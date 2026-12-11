<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->date('domain_expires_at')->nullable();
            $table->dateTime('ssl_expires_at')->nullable();
            $table->date('hosting_renews_at')->nullable();
            $table->unique(['workspace_id', 'id']);
        });

        Schema::table('workspaces', function (Blueprint $table) {
            $table->boolean('lifecycle_email_enabled')->default(false);
            $table->json('lifecycle_recipients')->nullable();
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id');
            $table->foreignId('asset_id');
            $table->foreign(['workspace_id', 'asset_id'])->references(['workspace_id', 'id'])->on('assets')->cascadeOnDelete();
            $table->string('watch_kind', 16);
            $table->dateTime('deadline');
            $table->string('threshold_key', 16);
            $table->dateTime('acknowledged_at')->nullable();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();

            $table->unique(['workspace_id', 'asset_id', 'watch_kind', 'deadline', 'threshold_key'], 'alerts_lifecycle_event_unique');
            $table->index(['workspace_id', 'resolved_at', 'acknowledged_at', 'deadline'], 'alerts_dashboard_index');
            $table->index(['asset_id', 'resolved_at']);
        });

        Schema::create('alert_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alert_id')->constrained()->cascadeOnDelete();
            $table->string('recipient');
            $table->dateTime('queued_at')->nullable();
            $table->unique(['alert_id', 'recipient']);
            $table->index(['queued_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alert_deliveries');
        Schema::dropIfExists('alerts');

        Schema::table('workspaces', function (Blueprint $table) {
            $table->dropColumn(['lifecycle_email_enabled', 'lifecycle_recipients']);
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->dropUnique(['workspace_id', 'id']);
            $table->dropColumn(['domain_expires_at', 'ssl_expires_at', 'hosting_renews_at']);
        });
    }
};
