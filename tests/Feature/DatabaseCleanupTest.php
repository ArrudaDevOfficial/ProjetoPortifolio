<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_time_estimates_table_no_longer_exists(): void
    {
        $this->assertFalse(Schema::hasTable('task_time_estimates'));
    }

    public function test_users_table_no_longer_exists(): void
    {
        $this->assertFalse(Schema::hasTable('users'));
    }

    public function test_password_reset_tokens_and_sessions_tables_still_exist(): void
    {
        $this->assertTrue(Schema::hasTable('password_reset_tokens'));
        $this->assertTrue(Schema::hasTable('sessions'));
    }
}
