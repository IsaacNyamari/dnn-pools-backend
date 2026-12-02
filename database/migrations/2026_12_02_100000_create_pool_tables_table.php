<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per pool-table controller of an institution. For now it only holds the pairing key
        // that lets the mobile app pair the controller over Bluetooth without anyone touching it.
        Schema::create('pool_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('teams')->restrictOnDelete();
            // The id the controller advertises (POOLTABLE-<table_id>), 1-8 characters.
            $table->string('table_id', 8);
            // 64 hex characters, stored encrypted with the application key (see PoolTable casts).
            $table->text('pairing_key')->nullable();
            $table->timestamps();

            $table->unique(['institution_id', 'table_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pool_tables');
    }
};
