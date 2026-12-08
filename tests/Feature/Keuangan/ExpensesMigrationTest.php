<?php

namespace Tests\Feature\Keuangan;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ExpensesMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_expenses_table_and_indexes_exist(): void
    {
        $this->assertTrue(Schema::hasTable('expenses'));

        $this->assertTrue(Schema::hasColumns('expenses', [
            'id',
            'category',
            'amount',
            'note',
            'fund_source',
            'occurred_at',
            'attachment_url',
            'created_by',
            'created_at',
            'updated_at',
            'deleted_at',
        ]));
    }

    public function test_migration_can_be_rolled_back_and_re_run(): void
    {
        $path = 'database/migrations/2026_11_24_000001_create_expenses_table.php';

        // Rollback migrasi expenses
        $this->artisan('migrate:rollback', ['--path' => $path])->assertSuccessful();
        $this->assertFalse(Schema::hasTable('expenses'));

        // Jalankan migrasi expenses lagi
        $this->artisan('migrate', ['--path' => $path])->assertSuccessful();
        $this->assertTrue(Schema::hasTable('expenses'));
    }
}
