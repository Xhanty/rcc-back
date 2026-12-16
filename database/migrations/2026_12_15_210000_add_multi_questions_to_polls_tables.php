<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('polls', function (Blueprint $table) {
            $table->text('description')->nullable()->after('question');
        });

        Schema::create('poll_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')->constrained('polls')->cascadeOnDelete();
            $table->string('question', 500);
            $table->string('description', 400)->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['poll_id', 'sort_order']);
        });

        Schema::table('poll_options', function (Blueprint $table) {
            $table->foreignId('poll_question_id')->nullable()->after('poll_id')->constrained('poll_questions')->cascadeOnDelete();
            $table->index(['poll_question_id', 'sort_order'], 'poll_options_question_sort_idx');
        });

        Schema::table('poll_votes', function (Blueprint $table) {
            $table->foreignId('poll_question_id')->nullable()->after('poll_id')->constrained('poll_questions')->cascadeOnDelete();
            $table->unique(['poll_id', 'poll_question_id', 'voter_token'], 'poll_votes_poll_question_voter_unique');
            $table->index(['poll_question_id', 'fingerprint_hash'], 'poll_votes_question_fp_idx');
            $table->index(['poll_question_id', 'ip_hash'], 'poll_votes_question_ip_idx');
            $table->dropUnique('poll_votes_poll_id_voter_token_unique');
        });

        // Migrar opciones y votos existentes a una primera pregunta dentro de su encuesta
        $pollsWithOptions = DB::table('poll_options')
            ->select('poll_id')
            ->distinct()
            ->pluck('poll_id');

        foreach ($pollsWithOptions as $pollId) {
            $poll = DB::table('polls')->where('id', $pollId)->first();
            if (! $poll) {
                continue;
            }

            $questionId = DB::table('poll_questions')->insertGetId([
                'poll_id' => $pollId,
                'question' => $poll->question,
                'sort_order' => 1,
                'created_at' => $poll->created_at ?? now(),
                'updated_at' => $poll->updated_at ?? now(),
            ]);

            DB::table('poll_options')
                ->where('poll_id', $pollId)
                ->whereNull('poll_question_id')
                ->update(['poll_question_id' => $questionId]);

            DB::table('poll_votes')
                ->where('poll_id', $pollId)
                ->whereNotNull('poll_option_id')
                ->whereNull('poll_question_id')
                ->update(['poll_question_id' => $questionId]);
        }
    }

    public function down(): void
    {
        Schema::table('poll_votes', function (Blueprint $table) {
            $table->unique(['poll_id', 'voter_token'], 'poll_votes_poll_id_voter_token_unique');
            $table->dropUnique('poll_votes_poll_question_voter_unique');
            $table->dropIndex('poll_votes_question_fp_idx');
            $table->dropIndex('poll_votes_question_ip_idx');
            $table->dropConstrainedForeignId('poll_question_id');
        });

        Schema::table('poll_options', function (Blueprint $table) {
            $table->dropIndex('poll_options_question_sort_idx');
            $table->dropConstrainedForeignId('poll_question_id');
        });

        Schema::dropIfExists('poll_questions');

        Schema::table('polls', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }
};
