<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use App\Support\PersonName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClientNameTest extends TestCase
{
    use RefreshDatabase;

    private function login(): void
    {
        Sanctum::actingAs(User::create([
            'name' => 'Staff', 'email' => uniqid().'@example.com', 'password' => 'password123', 'role' => User::ROLE_STAFF,
        ]));
    }

    private function payload(array $extra = []): array
    {
        return array_merge([
            'email' => 'maria@example.com', 'property_name' => 'Unit 1', 'property_type' => 'Open Lot',
            'total_price' => 120000, 'monthly_amount' => 10000, 'term_months' => 12,
            'first_due_date' => today()->addMonth()->toDateString(),
        ], $extra);
    }

    public function test_person_name_split_and_compose(): void
    {
        $this->assertSame(['first_name' => 'Maria', 'middle_name' => null, 'last_name' => 'Santos'], PersonName::split('Maria Santos'));
        $this->assertSame(['first_name' => 'Maria', 'middle_name' => 'Reyes', 'last_name' => 'Santos'], PersonName::split('Maria Reyes Santos'));
        $this->assertSame(['first_name' => 'Maria', 'middle_name' => 'Reyes', 'last_name' => 'Santos'], PersonName::split('Santos, Maria Reyes'));
        $this->assertSame(['first_name' => 'Cher', 'middle_name' => null, 'last_name' => null], PersonName::split('Cher'));
        $this->assertSame('Maria Santos', PersonName::compose('Maria', '', 'Santos'));
        $this->assertSame('Maria Reyes Santos', PersonName::compose(' Maria ', 'Reyes', 'Santos'));
    }

    public function test_adding_a_client_with_first_middle_and_last_name(): void
    {
        Mail::fake();
        $this->login();

        $this->postJson('/api/clients', $this->payload(['first_name' => 'Maria', 'middle_name' => 'Reyes', 'last_name' => 'Santos']))
            ->assertCreated()
            ->assertJsonPath('data.name', 'Maria Reyes Santos')
            ->assertJsonPath('data.firstName', 'Maria')
            ->assertJsonPath('data.middleName', 'Reyes')
            ->assertJsonPath('data.lastName', 'Santos');

        $this->assertSame('Maria Reyes Santos', User::where('email', 'maria@example.com')->value('name'));
    }

    public function test_middle_name_is_optional_but_first_and_last_are_required(): void
    {
        Mail::fake();
        $this->login();

        $this->postJson('/api/clients', $this->payload(['first_name' => 'Maria', 'last_name' => 'Santos']))
            ->assertCreated()
            ->assertJsonPath('data.name', 'Maria Santos')
            ->assertJsonPath('data.middleName', null);

        $this->postJson('/api/clients', $this->payload(['email' => 'x@example.com', 'first_name' => 'Maria']))
            ->assertUnprocessable()->assertJsonValidationErrors(['last_name']);

        $this->postJson('/api/clients', $this->payload(['email' => 'y@example.com', 'last_name' => 'Santos']))
            ->assertUnprocessable()->assertJsonValidationErrors(['first_name']);
    }

    public function test_editing_the_name_parts_updates_the_display_name_and_login(): void
    {
        Mail::fake();
        $this->login();

        $id = $this->postJson('/api/clients', $this->payload(['first_name' => 'Maria', 'last_name' => 'Santos']))->json('data.id');

        $this->putJson("/api/clients/{$id}", ['first_name' => 'Maria', 'middle_name' => 'Reyes', 'last_name' => 'Santos-Cruz'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Maria Reyes Santos-Cruz');

        // Clearing the middle name takes it back out of the display name.
        $this->putJson("/api/clients/{$id}", ['first_name' => 'Maria', 'middle_name' => null, 'last_name' => 'Santos-Cruz'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Maria Santos-Cruz');

        $this->assertSame('Maria Santos-Cruz', User::where('client_id', $id)->value('name'));
    }

    public function test_setting_only_the_full_name_fills_the_parts(): void
    {
        $client = Client::create(['name' => 'Juan Dela Cruz', 'email' => 'juan@example.com']);

        $this->assertSame('Juan', $client->first_name);
        $this->assertSame('Dela', $client->middle_name);
        $this->assertSame('Cruz', $client->last_name);

        $client->update(['name' => 'Juan Cruz']);
        $this->assertNull($client->fresh()->middle_name);
    }

    public function test_import_accepts_first_middle_and_last_name_columns(): void
    {
        $this->login();
        $csv = implode("\n", [
            'First Name,Middle Name,Last Name,Email,Phone,Property Name,Property Type,Total Price,Monthly Amount,Term Months,First Due Date',
            'Maria,Reyes,Santos,maria@example.com,,Unit 1,Open Lot,1000,100,10,2027-01-15',
            'Juan,,Cruz,juan@example.com,,Unit 2,Open Lot,1000,100,10,2027-01-15',
            ',,Cruz,nofirst@example.com,,Unit 3,Open Lot,1000,100,10,2027-01-15',
        ]);

        $this->postJson('/api/clients/import', ['file' => UploadedFile::fake()->createWithContent('clients.csv', $csv)])
            ->assertCreated()
            ->assertJsonPath('imported', 2)
            ->assertJsonPath('rejected', 1);

        $this->assertSame('Maria Reyes Santos', Client::where('email', 'maria@example.com')->value('name'));
        $this->assertSame('Juan Cruz', Client::where('email', 'juan@example.com')->value('name'));
    }
}
