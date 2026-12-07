<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Terra now ships in English and Kinyarwanda only: move French users to English. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereNotIn('locale', ['en', 'rw'])->whereNotNull('locale')->update(['locale' => 'en']);
    }

    public function down(): void
    {
        // Nothing to restore: the previous choice is not kept.
    }
};
