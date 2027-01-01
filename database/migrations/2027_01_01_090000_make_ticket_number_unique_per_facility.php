<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Each facility numbers its own tickets from 0001, so the number
     * only has to be unique within a facility.
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropUnique(['ticket_number']);
            $table->unique(['facility_id', 'ticket_number']);
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->unique('ticket_number');
            $table->dropUnique(['facility_id', 'ticket_number']);
        });
    }
};
