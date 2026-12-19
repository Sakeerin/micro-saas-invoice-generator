<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InvoiceListCacheTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        // The default .env uses the database cache store, which has no tag support
        config(['cache.default' => 'database']);

        $this->user = User::factory()->create();
        $this->company = Company::factory()->create(['user_id' => $this->user->id]);
    }

    public function test_index_works_with_a_cache_store_without_tags()
    {
        Invoice::factory()->create(['company_id' => $this->company->id]);

        $this->actingAs($this->user)
            ->get(route('invoices.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('invoices.data', 1));
    }

    public function test_status_changes_outside_the_controller_refresh_the_list()
    {
        $invoice = Invoice::factory()->create(['company_id' => $this->company->id, 'status' => 'sent']);

        $this->actingAs($this->user)->get(route('invoices.index'))->assertOk();

        // e.g. the overdue command or the public view tracking
        $invoice->update(['status' => 'overdue']);

        $this->actingAs($this->user)
            ->get(route('invoices.index'))
            ->assertInertia(fn (Assert $page) => $page->where('invoices.data.0.status', 'overdue'));
    }

    public function test_new_clients_appear_in_the_filter_list()
    {
        $this->actingAs($this->user)->get(route('invoices.index'))->assertOk();

        Client::factory()->create(['company_id' => $this->company->id]);

        $this->actingAs($this->user)
            ->get(route('invoices.index'))
            ->assertInertia(fn (Assert $page) => $page->has('clients', 1));
    }

    public function test_cache_is_scoped_per_company()
    {
        Invoice::factory()->create(['company_id' => $this->company->id]);
        $this->actingAs($this->user)->get(route('invoices.index'))->assertOk();

        $otherUser = User::factory()->create();
        Company::factory()->create(['user_id' => $otherUser->id]);

        $this->actingAs($otherUser)
            ->get(route('invoices.index'))
            ->assertInertia(fn (Assert $page) => $page->has('invoices.data', 0));
    }
}
