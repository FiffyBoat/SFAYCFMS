<?php

namespace Tests\Feature;

use App\Models\FinancialSummary;
use App\Models\FinancialYear;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PublishedSummaryPortalTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_members_can_see_published_summaries_but_not_drafts(): void
    {
        $user = User::factory()->for(Member::factory())->create();
        $financialYear = FinancialYear::factory()->create();
        FinancialSummary::factory()->for($financialYear)->create(['status' => 'published', 'snapshot_data' => ['income' => 100]]);
        FinancialSummary::factory()->for($financialYear)->create(['status' => 'draft', 'version' => 2, 'snapshot_data' => ['income' => 999]]);

        $this->actingAs($user)
            ->get(route('portal.summaries'))
            ->assertOk()
            ->assertSee('100.00')
            ->assertDontSee('999.00');
    }

    public function test_unlinked_accounts_cannot_view_published_summaries(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('portal.summaries'))
            ->assertForbidden();
    }
}
