<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->string('due_time', 5)->nullable()->after('due_date');
        });

        Schema::table('milestones', function (Blueprint $table) {
            $table->string('target_time', 5)->nullable()->after('target_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('due_time');
        });

        Schema::table('milestones', function (Blueprint $table) {
            $table->dropColumn('target_time');
        });
    }
};
