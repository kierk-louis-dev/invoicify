<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\InstallmentPlan;
use App\Models\Invoice;
use App\Models\Property;
use App\Models\User;
use App\Services\InvoiceScheduleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Exact-boundary checks for the status and payment rules in docs/BUSINESS_RULES.md. */
class BusinessRuleBoundaryTest extends TestCase
{
    use RefreshDatabase;

    private function statusFor(int $daysFromToday): string
    {
        return (new Invoice(['amount' => 1000, 'paid_amount' => 0, 'due_date' => today()->addDays($daysFromToday)]))->status;
    }

    public function test_invoice_due_today_is_not_overdue_yet(): void
    {
        $this->assertSame('Due Soon', $this->statusFor(0));
    }

    public function test_invoice_due_yesterday_is_overdue(): void
    {
        $this->assertSame('Overdue', $this->statusFor(-1));
    }

    public function test_invoice_due_in_exactly_seven_days_is_due_soon_but_eight_is_upcoming(): void
    {
        $this->assertSame('Due Soon', $this->statusFor(14));
        $this->assertSame('Upcoming', $this->statusFor(15));
    }

    public function test_payment_equal_to_the_balance_is_accepted_but_one_centavo_more_is_rejected(): void
    {
        $client = Client::create(['name' => 'Test Client', 'email' => 'boundary@example.com']);
        $property = Property::create(['client_id' => $client->id, 'name' => 'Lot 1', 'type' => 'Open Lot', 'total_price' => 3000]);
        $plan = InstallmentPlan::create([
            'client_id' => $client->id, 'property_id' => $property->id,
            'monthly_amount' => 1000, 'term_months' => 3, 'first_due_date' => today()->addDays(30),
        ]);
        app(InvoiceScheduleService::class)->generate($plan);
        Sanctum::actingAs(User::create([
            'name' => 'Staff', 'email' => uniqid().'@example.com', 'password' => 'password123', 'role' => User::ROLE_STAFF,
        ]));

        $this->postJson("/api/clients/{$client->id}/payments", ['amount' => 3000.01, 'mode' => 'Cash'])
            ->assertStatus(422)->assertJsonValidationErrors('amount');

        $this->postJson("/api/clients/{$client->id}/payments", ['amount' => 3000, 'mode' => 'Cash'])
            ->assertCreated();

        $this->assertSame(0, Invoice::where('client_id', $client->id)->unpaid()->count());
    }
}
