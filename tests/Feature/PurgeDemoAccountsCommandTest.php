<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Player;
use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;

class PurgeDemoAccountsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    #[Test]
    public function test_demo_cleanup_dry_run_does_not_delete_records()
    {
        $demoPlayer = Player::create([
            'username' => 'Demo876',
            'name' => 'Demo User 876',
            'phone' => '01711223344',
            'email' => 'Demo876@lak44.com',
            'password' => bcrypt('secret123'),
            'balance' => 0.95,
            'status' => 'active',
            'is_active' => true,
        ]);

        $demoAdmin = Admin::create([
            'username' => 'testm',
            'name' => 'Test Admin',
            'phone' => '01799887766',
            'email' => 'testm@gmail.com',
            'password' => bcrypt('secret123'),
            'status' => 'active',
            'is_active' => true,
        ]);

        $exitCode = Artisan::call('demo:cleanup', ['--dry-run' => true]);
        $this->assertEquals(0, $exitCode);

        // Assert records still exist
        $this->assertDatabaseHas('players', ['id' => $demoPlayer->id]);
        $this->assertDatabaseHas('admins', ['id' => $demoAdmin->id]);
    }

    #[Test]
    public function test_demo_cleanup_force_archives_and_purges_demo_records()
    {
        $demoPlayer = Player::create([
            'username' => 'Demo123',
            'name' => 'Demo User 123',
            'phone' => '01811223344',
            'email' => 'Demo123@lak44.com',
            'password' => bcrypt('secret123'),
            'balance' => 0.80,
            'status' => 'active',
            'is_active' => true,
        ]);

        $exitCode = Artisan::call('demo:cleanup', ['--force' => true]);
        $this->assertEquals(0, $exitCode);

        // Assert removed from active players table
        $this->assertDatabaseMissing('players', ['id' => $demoPlayer->id]);

        // Assert archived safely in archive_demo_accounts table
        $this->assertTrue(Schema::hasTable('archive_demo_accounts'));
        $this->assertDatabaseHas('archive_demo_accounts', [
            'original_id' => $demoPlayer->id,
            'username' => 'Demo123',
        ]);
    }
}
