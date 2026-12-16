<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ministry_assistant', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ministry_id')->constrained('ministries')->cascadeOnDelete();
            $table->foreignId('assistant_id')->constrained('assistants')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['ministry_id', 'assistant_id']);
        });

        // Migrar servidores previos desde ministry_user hacia ministry_assistant cruzando por correo o nombre
        if (Schema::hasTable('ministry_user')) {
            $legacyRows = DB::table('ministry_user')->get();
            foreach ($legacyRows as $row) {
                $user = DB::table('users')->where('id', $row->user_id)->first();
                if (! $user) {
                    continue;
                }

                $assistant = null;
                if (! empty($user->email)) {
                    $assistant = DB::table('assistants')
                        ->whereNull('deleted_at')
                        ->whereRaw('LOWER(email) = ?', [strtolower($user->email)])
                        ->first();
                }

                if (! $assistant && ! empty($user->name)) {
                    $assistant = DB::table('assistants')
                        ->whereNull('deleted_at')
                        ->whereRaw('LOWER(name) = ?', [strtolower($user->name)])
                        ->first();
                }

                if ($assistant) {
                    DB::table('ministry_assistant')->insertOrIgnore([
                        'ministry_id' => $row->ministry_id,
                        'assistant_id' => $assistant->id,
                        'created_at' => $row->created_at ?? now(),
                        'updated_at' => $row->updated_at ?? now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ministry_assistant');
    }
};
