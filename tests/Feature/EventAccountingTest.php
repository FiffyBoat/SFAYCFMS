<?php

namespace Tests\Feature;

use App\Actions\Events\RecordEventTransaction;
use App\Models\Event;
use App\Models\User;
use Database\Seeders\AccountingSetupSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class EventAccountingTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, AccountingSetupSeeder::class]);
    }

    public function test_event_income_and_costs_post_to_the_central_ledger(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Treasurer');
        $event = Event::factory()->create(['event_date' => '2026-12-15', 'status' => 'active']);

        $income = app(RecordEventTransaction::class)->handle($event, $user, 'income', 250, 'cash', 'Ticket sales');
        $expense = app(RecordEventTransaction::class)->handle($event, $user, 'expense', 80, 'cash', 'Venue cost');

        $this->assertSame('250.00', $income->amount);
        $this->assertSame('80.00', $expense->amount);
        $this->assertDatabaseCount('journal_entries', 2);
        $this->assertDatabaseCount('journal_lines', 4);
        $this->assertDatabaseHas('event_transactions', ['id' => $income->id, 'transaction_type' => 'income']);
        $this->assertDatabaseHas('event_transactions', ['id' => $expense->id, 'transaction_type' => 'expense']);
    }
}
