<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            // The device this one gets its connection from, e.g. access point -> ward switch -> core switch
            $table->foreignId('parent_id')->nullable()->constrained('devices')->nullOnDelete();
        });

        Schema::create('department_device', function (Blueprint $table) {
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->primary(['department_id', 'device_id']);
        });

        Schema::create('area_outages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->nullable()->constrained()->nullOnDelete();
            $table->string('cause');
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->index(['facility_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('area_outages');
        Schema::dropIfExists('department_device');
        Schema::table('devices', fn (Blueprint $table) => $table->dropConstrainedForeignId('parent_id'));
    }
};
