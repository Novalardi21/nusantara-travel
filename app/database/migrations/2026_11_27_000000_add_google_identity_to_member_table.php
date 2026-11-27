<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('member')) {
            return;
        }

        Schema::table('member', function (Blueprint $table): void {
            $table->boolean('google_only')->default(false);
            $table->string('email')->nullable()->unique();
            $table->string('google_id')->nullable()->unique();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('member')) {
            return;
        }

        Schema::table('member', function (Blueprint $table): void {
            $table->dropUnique('member_email_unique');
            $table->dropUnique('member_google_id_unique');
            $table->dropColumn(['google_only', 'email', 'google_id']);
        });
    }
};
