<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\InstallmentPlan;
use App\Models\Property;
use App\Models\User;
use App\Services\InvoiceScheduleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AddPropertyTest extends TestCase
{
    use RefreshDatabase;

    private function makeClient(): Client
    {
        $client = Client::create(['name' => 'Test Client', 'email' => uniqid().'@example.com']);
        $property = Property::create(['client_id' => $client->id, 'name' => 'Lot 1', 'type' => 'Open Lot', 'total_price' => 2000]);
        $plan = InstallmentPlan::create([
            'client_id' => $client->id, 'property_id' => $property->id,
            'monthly_amount' => 1000, 'term_months' => 2, 'first_due_date' => today()->addDays(10),
        ]);
        app(InvoiceScheduleService::class)->generate($plan);

        return $client;
    }

    private function payload(): array
    {
        return [
            'property_name' => 'Lot 2', 'property_type' => 'Open Lot', 'total_price' => 3000,
            'monthly_amount' => 1000, 'term_months' => 3, 'first_due_date' => today()->addMonth()->toDateString(),
        ];
    }

    public function test_staff_can_add_a_second_property_and_the_balance_covers_both(): void
    {
        $client = $this->makeClient();
        $staff = User::create(['name' => 'Staff', 'email' => 's@example.com', 'password' => 'password123', 'role' => User::ROLE_STAFF]);
        Sanctum::actingAs($staff);

        $this->postJson("/api/clients/{$client->id}/properties", $this->payload())
            ->assertCreated()
            ->assertJsonCount(2, 'data.properties');

        $this->assertSame(5, $client->invoices()->count()); // 2 + 3 invoices
        $this->assertSame(5000.0, $client->fresh()->balance);
    }

    public function test_history_lists_the_properties_added(): void
    {
        $client = $this->makeClient();
        $staff = User::create(['name' => 'Staff', 'email' => 's@example.com', 'password' => 'password123', 'role' => User::ROLE_STAFF]);
        Sanctum::actingAs($staff);

        $this->postJson("/api/clients/{$client->id}/properties", $this->payload())->assertCreated();

        $titles = collect($this->getJson("/api/clients/{$client->id}/history")->assertOk()->json('data'))->pluck('title');

        $this->assertTrue($titles->contains('Property added: Lot 2'));
        $this->assertTrue($titles->contains('Client added'));
    }

    public function test_a_client_cannot_add_a_property(): void
    {
        $client = $this->makeClient();
        $user = User::create(['name' => 'C', 'email' => 'c@example.com', 'password' => 'password123', 'role' => User::ROLE_CLIENT, 'client_id' => $client->id]);
        Sanctum::actingAs($user);

        $this->postJson("/api/clients/{$client->id}/properties", $this->payload())->assertForbidden();
    }
}
