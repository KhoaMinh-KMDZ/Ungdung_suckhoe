<?php

namespace Tests\Feature\Seeders;

use App\Models\User;
use App\Models\WeightLog;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoEmailMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_demo_emails_are_renamed_in_place_and_the_update_can_be_reversed(): void
    {
        $admin = User::factory()->admin()->create(['id' => 1, 'email' => 'admin@healthapp.test']);
        $an = User::factory()->create(['id' => 4, 'email' => 'an@healthapp.test']);
        $chi = User::factory()->inactive()->create(['id' => 6, 'email' => 'chi@healthapp.test']);
        $other = User::factory()->create(['id' => 7, 'email' => 'another@healthapp.test']);
        $weight = WeightLog::factory()->for($an, 'user')->create();

        $migration = require database_path('migrations/2026_12_02_000001_use_gmail_for_demo_accounts.php');
        $migration->up();

        $this->assertSame('admin@gmail.com', $admin->fresh()->email);
        $this->assertSame(User::ROLE_ADMIN, $admin->fresh()->role);
        $this->assertSame('an@gmail.com', $an->fresh()->email);
        $this->assertSame($an->password, $an->fresh()->password);
        $this->assertSame('chi@gmail.com', $chi->fresh()->email);
        $this->assertFalse($chi->fresh()->is_active);
        $this->assertSame($other->email, $other->fresh()->email);
        $this->assertSame($an->id, $weight->fresh()->user_id);

        $migration->down();
        $this->assertSame('an@healthapp.test', $an->fresh()->email);
    }

    public function test_a_taken_gmail_address_rolls_back_the_email_changes(): void
    {
        $admin = User::factory()->admin()->create(['id' => 1, 'email' => 'admin@healthapp.test']);
        $an = User::factory()->create(['id' => 4, 'email' => 'an@healthapp.test']);
        User::factory()->create(['id' => 7, 'email' => 'an@gmail.com']);

        $migration = require database_path('migrations/2026_12_02_000001_use_gmail_for_demo_accounts.php');
        $this->expectException(UniqueConstraintViolationException::class);

        try {
            $migration->up();
        } finally {
            $this->assertSame('admin@healthapp.test', $admin->fresh()->email);
            $this->assertSame('an@healthapp.test', $an->fresh()->email);
        }
    }
}
