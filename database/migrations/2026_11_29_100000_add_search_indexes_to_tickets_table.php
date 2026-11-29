<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Indexes for the columns the application filters on:
     *  - the queue of the technicians filters and sorts on the priority;
     *  - the automatic closing and the GDPR purge look, every night, for the tickets
     *    resolved or closed before a given date.
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->index('priority');
            $table->index(['status', 'resolved_at']);
            $table->index(['status', 'closed_at']);
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['priority']);
            $table->dropIndex(['status', 'resolved_at']);
            $table->dropIndex(['status', 'closed_at']);
        });
    }
};
