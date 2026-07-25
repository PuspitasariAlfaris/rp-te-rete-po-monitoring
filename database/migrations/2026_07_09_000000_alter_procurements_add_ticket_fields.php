<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Drops the 'no' column (numbering will be dynamic on the frontend),
     * and adds 'requester_name' and 'department' for the internal ticket system.
     */
    public function up(): void
    {
        Schema::table('procurements', function (Blueprint $table) {
            $table->dropColumn('no');
            $table->string('requester_name')->nullable()->after('id');
            $table->string('department')->nullable()->after('requester_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('procurements', function (Blueprint $table) {
            $table->dropColumn(['requester_name', 'department']);
            $table->string('no')->nullable()->after('id');
        });
    }
};
