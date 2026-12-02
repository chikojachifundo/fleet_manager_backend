<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriverRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_registration_requires_identification_details_but_allows_missing_documents(): void
    {
        $this->actingAs(User::factory()->create(['group' => 'admins']), 'sanctum');
        $details = [
            'firstname' => 'John',
            'surname' => 'Example',
            'gender' => 'M',
            'marital_status' => 'Single',
            'email' => 'driver@example.com',
            'phone_number' => '0991234567',
        ];

        $this->postJson('/api/drivers', $details)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['national_id_number', 'licence_number', 'licence_type'])
            ->assertJsonMissingValidationErrors(['license_file', 'national_id_file']);

        $identification = [
            'national_id_number' => '123456789',
            'licence_number' => 'DL-12345',
            'licence_type' => 'B',
        ];
        $this->postJson('/api/drivers', $details + $identification)
            ->assertOk()
            ->assertJsonCount(0, 'driver.media');
        $this->assertDatabaseHas('drivers', $identification);
    }
}
