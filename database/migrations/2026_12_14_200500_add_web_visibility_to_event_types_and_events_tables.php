<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_types', function (Blueprint $table) {
            $table->boolean('show_on_web')->default(true)->after('description')->index();
        });

        Schema::table('events', function (Blueprint $table) {
            $table->boolean('show_on_web_override')->nullable()->after('status')->index();
        });

        // Migrar eventos antiguos con estado obsoleto 'not_published' a 'draft'
        DB::table('events')
            ->where('status', 'not_published')
            ->update(['status' => 'draft']);
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('show_on_web_override');
        });

        Schema::table('event_types', function (Blueprint $table) {
            $table->dropColumn('show_on_web');
        });
    }
};
