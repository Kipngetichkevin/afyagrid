<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('network_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('provider')->nullable();
            $table->string('subnet');
            $table->string('gateway')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->timestamp('scan_requested_at')->nullable();
            $table->timestamp('scan_started_at')->nullable();
            $table->timestamp('last_scanned_at')->nullable();
            $table->timestamps();
        });

        Schema::create('internet_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->string('status'); // Online, Slow, Offline
            $table->unsignedInteger('latency_ms')->nullable();
            $table->unsignedTinyInteger('packet_loss')->nullable();
            $table->boolean('gateway_online')->nullable();
            $table->boolean('dns_working')->nullable();
            $table->timestamp('checked_at');
            $table->index(['facility_id', 'checked_at']);
        });

        Schema::create('speed_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->decimal('download_mbps', 8, 2);
            $table->decimal('upload_mbps', 8, 2)->nullable();
            $table->timestamp('tested_at');
            $table->index(['facility_id', 'tested_at']);
        });

        Schema::create('network_nodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->string('ip_address', 45);
            $table->string('mac_address', 17)->nullable();
            $table->string('hostname')->nullable();
            $table->boolean('is_online')->default(true);
            $table->boolean('is_known')->default(false);
            $table->unsignedInteger('latency_ms')->nullable();
            $table->timestamp('first_seen_at');
            $table->timestamp('last_seen_at');
            $table->index(['facility_id', 'ip_address']);
            $table->index(['facility_id', 'mac_address']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('network_nodes');
        Schema::dropIfExists('speed_tests');
        Schema::dropIfExists('internet_checks');
        Schema::dropIfExists('network_settings');
    }
};
