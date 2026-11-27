<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GoogleIdentityMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_adds_and_removes_google_identity_columns(): void
    {
        Schema::create('member', function (Blueprint $table): void {
            $table->increments('id_member');
            $table->string('username', 20);
            $table->string('password', 255);
        });

        $migration = require database_path('migrations/2026_11_27_000000_add_google_identity_to_member_table.php');
        $migration->up();

        $this->assertTrue(Schema::hasColumns('member', ['google_only', 'email', 'google_id']));

        $migration->down();

        $this->assertFalse(Schema::hasColumns('member', ['google_only', 'email', 'google_id']));
    }
}
