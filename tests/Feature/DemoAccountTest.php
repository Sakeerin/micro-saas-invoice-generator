<?php

namespace Tests\Feature;

use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DemoAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_creates_a_seeded_account_and_logs_in()
    {
        $response = $this->get('/demo');

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = auth()->user();
        $company = $user->companies()->first();

        $this->assertNotNull($company);
        $this->assertSame(3, $company->clients()->count());
        $this->assertSame(5, $company->products()->count());
        $this->assertSame(6, Invoice::where('company_id', $company->id)->count());

        // Paid demo invoices: 65,000 and 120,000 + 7% VAT - 3% WHT, each paid 17 days after issue
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.total_revenue', 192400)
                ->where('stats.avg_days_to_payment', 17)
                ->where('revenue_by_month', fn ($months) => collect($months)->sum('total') == 192400)
            );
    }
}
