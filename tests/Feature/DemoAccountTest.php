<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DemoAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_creates_a_seeded_account_and_logs_in()
    {
        $response = $this->post('/demo');

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = auth()->user();
        $company = $user->companies()->first();

        $this->assertTrue($user->is_demo);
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

    public function test_get_request_does_not_create_an_account()
    {
        // Crawlers follow links, so a plain GET must not create anything
        $this->get('/demo')->assertRedirect('/');

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_demo_creation_is_rate_limited_per_ip()
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/demo')->assertRedirect(route('dashboard'));
            auth()->logout();
        }

        $this->post('/demo')->assertTooManyRequests();
        $this->assertSame(10, User::count());
    }

    public function test_old_demo_accounts_are_pruned_with_their_data()
    {
        $this->post('/demo');
        $oldDemo = auth()->user();
        $oldCompanyId = $oldDemo->companies()->first()->id;
        auth()->logout();

        $this->travel(25)->hours();

        $this->post('/demo');
        $recentDemo = auth()->user();
        $realUser = User::factory()->create(['created_at' => now()->subDays(30)]);

        $this->artisan('model:prune', ['--model' => [User::class]])->assertSuccessful();

        $this->assertModelMissing($oldDemo);
        $this->assertNull(Company::find($oldCompanyId));
        $this->assertSame(0, Invoice::where('company_id', $oldCompanyId)->count());

        $this->assertModelExists($recentDemo);
        $this->assertModelExists($realUser);
    }

    public function test_pruning_is_scheduled()
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('model:prune')
            ->assertSuccessful();
    }
}
