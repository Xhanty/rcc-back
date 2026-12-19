<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('poll_votes', function (Blueprint $table) {
            $table->string('hardware_fingerprint', 64)->nullable()->after('fingerprint_hash')->index();
            $table->index(['poll_id', 'ip_hash', 'hardware_fingerprint'], 'poll_votes_poll_ip_hw_idx');
            $table->index(['poll_question_id', 'ip_hash', 'hardware_fingerprint'], 'poll_votes_q_ip_hw_idx');
        });
    }

    public function down(): void
    {
        Schema::table('poll_votes', function (Blueprint $table) {
            $table->dropIndex('poll_votes_poll_ip_hw_idx');
            $table->dropIndex('poll_votes_q_ip_hw_idx');
            $table->dropIndex(['hardware_fingerprint']);
            $table->dropColumn('hardware_fingerprint');
        });
    }
};
