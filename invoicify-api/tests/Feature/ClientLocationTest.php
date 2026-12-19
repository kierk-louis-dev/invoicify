<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClientLocationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $extra = []): array
    {
        return array_merge([
            'first_name' => 'Maria', 'last_name' => 'Santos', 'email' => 'maria@example.com',
            'property_name' => 'Unit 1', 'property_type' => 'Open Lot',
            'total_price' => 120000, 'monthly_amount' => 10000, 'term_months' => 12,
            'first_due_date' => today()->addMonth()->toDateString(),
        ], $extra);
    }

    public function test_map_pin_is_saved_when_adding_a_client_and_shown_in_the_portal(): void
    {
        Mail::fake();
        Sanctum::actingAs(User::create([
            'name' => 'Staff', 'email' => 'staff@example.com', 'password' => 'password123', 'role' => User::ROLE_STAFF,
        ]));

        $this->postJson('/api/clients', $this->payload([
            'latitude' => 7.0731, 'longitude' => 125.6128, 'address' => 'Davao City', 'location_notes' => 'Near the gate',
        ]))->assertCreated()
            ->assertJsonPath('data.property.latitude', 7.0731)
            ->assertJsonPath('data.property.address', 'Davao City');

        $client = Client::where('email', 'maria@example.com')->first();
        Sanctum::actingAs($client->user);

        $this->getJson('/api/portal/me')->assertOk()
            ->assertJsonPath('data.properties.0.latitude', 7.0731)
            ->assertJsonPath('data.properties.0.longitude', 125.6128)
            ->assertJsonPath('data.properties.0.locationNotes', 'Near the gate');
    }

    public function test_map_pin_can_be_added_changed_and_removed_when_editing(): void
    {
        Mail::fake();
        Sanctum::actingAs(User::create([
            'name' => 'Staff', 'email' => 'staff@example.com', 'password' => 'password123', 'role' => User::ROLE_STAFF,
        ]));

        $id = $this->postJson('/api/clients', $this->payload())->json('data.id');

        $this->putJson("/api/clients/{$id}", ['latitude' => 7.1, 'longitude' => 125.6, 'address' => 'Lot 5'])
            ->assertOk()->assertJsonPath('data.property.latitude', 7.1);

        $this->putJson("/api/clients/{$id}", ['latitude' => null, 'longitude' => null, 'address' => null, 'location_notes' => null])
            ->assertOk()->assertJsonPath('data.property.latitude', null);
    }
}
