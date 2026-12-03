<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hosting_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('provider');
            $table->string('hostname');
            $table->string('plan')->nullable();
            $table->string('billing_cycle');
            $table->decimal('renewal_cost', 12, 2)->nullable();
            $table->char('currency', 3)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->index(['workspace_id', 'expires_at']);
            $table->timestamps();
            $table->unique(['workspace_id', 'id']);
        });

        Schema::create('domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hosting_account_id')->nullable();
            $table->string('name');
            $table->string('registrar')->nullable();
            $table->timestamp('registered_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('auto_renew')->default(false);
            $table->boolean('manual_override')->default(false);
            $table->json('nameservers')->nullable();
            $table->unique(['workspace_id', 'name']);
            $table->index(['workspace_id', 'expires_at']);
            $table->foreign(['workspace_id', 'hosting_account_id'])->references(['workspace_id', 'id'])->on('hosting_accounts');
            $table->timestamps();
            $table->unique(['workspace_id', 'id']);
        });

        Schema::create('monitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hosting_account_id')->nullable();
            $table->string('name');
            $table->text('url');
            $table->string('status')->default('pending');
            $table->unsignedSmallInteger('interval_minutes')->default(5);
            $table->unsignedSmallInteger('timeout_seconds')->default(10);
            $table->unsignedSmallInteger('expected_status')->default(200);
            $table->string('keyword')->nullable();
            $table->boolean('paused')->default(false);
            $table->timestamp('next_check_at')->nullable();
            $table->index(['paused', 'next_check_at']);
            $table->index(['workspace_id', 'status']);
            $table->foreign(['workspace_id', 'hosting_account_id'])->references(['workspace_id', 'id'])->on('hosting_accounts');
            $table->timestamps();
            $table->unique(['workspace_id', 'id']);
        });

        Schema::create('monitor_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('monitor_id');
            $table->string('status');
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->unsignedInteger('response_time_ms')->nullable();
            $table->timestamp('checked_at');
            $table->index(['workspace_id', 'monitor_id', 'checked_at']);
            $table->foreign(['workspace_id', 'monitor_id'])->references(['workspace_id', 'id'])->on('monitors')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('monitor_id');
            $table->timestamp('started_at');
            $table->timestamp('resolved_at')->nullable();
            $table->index(['workspace_id', 'resolved_at']);
            $table->foreign(['workspace_id', 'monitor_id'])->references(['workspace_id', 'id'])->on('monitors')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('ssl_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('domain_id');
            $table->string('issuer')->nullable();
            $table->timestamp('valid_from')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('chain_valid')->nullable();
            $table->unique(['workspace_id', 'domain_id']);
            $table->index(['workspace_id', 'expires_at']);
            $table->foreign(['workspace_id', 'domain_id'])->references(['workspace_id', 'id'])->on('domains')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type');
            $table->text('portal_url')->nullable();
            $table->text('notes')->nullable();
            $table->json('tags')->nullable();
            $table->index(['workspace_id', 'type']);
            $table->timestamps();
        });

        Schema::create('alert_channels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type');
            $table->text('destination');
            $table->json('events');
            $table->boolean('enabled')->default(true);
            $table->timestamps();
            $table->unique(['workspace_id', 'id']);
        });

        Schema::create('alert_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('alert_channel_id');
            $table->string('event');
            $table->string('deduplication_key');
            $table->string('status')->default('pending');
            $table->timestamp('sent_at')->nullable();
            $table->unique(['alert_channel_id', 'deduplication_key']);
            $table->index(['workspace_id', 'status']);
            $table->foreign(['workspace_id', 'alert_channel_id'])->references(['workspace_id', 'id'])->on('alert_channels')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alert_logs');
        Schema::dropIfExists('alert_channels');
        Schema::dropIfExists('assets');
        Schema::dropIfExists('ssl_certificates');
        Schema::dropIfExists('incidents');
        Schema::dropIfExists('monitor_checks');
        Schema::dropIfExists('monitors');
        Schema::dropIfExists('domains');
        Schema::dropIfExists('hosting_accounts');
    }
};
