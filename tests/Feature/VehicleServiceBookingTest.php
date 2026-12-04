<?php

namespace Tests\Feature;

use App\Models\Consignment;
use App\Models\ConsignmentRoute;
use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleServiceBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_linked_service_bookings_accept_only_the_consignments_vehicles(): void
    {
        $operator = User::factory()->create(['group' => 'operations']);
        $this->actingAs($operator, 'sanctum');
        $driver = Driver::create([
            'national_id_number' => '123456789',
            'licence_number' => 'DL-12345',
            'licence_type' => 'CE',
            'firstname' => 'John',
            'surname' => 'Example',
            'gender' => 'M',
            'marital_status' => 'Single',
            'email' => 'driver@example.com',
            'user_id' => $operator->id,
        ]);
        $route = ConsignmentRoute::create(['code' => 'RT-1', 'name' => 'Central route', 'mileage' => '120']);
        [$horse, $firstTrailer, $secondTrailer, $fixedVehicle] = array_map(
            fn ($number) => Vehicle::create([
                'registration_number' => "REG-$number",
                'engine_number' => "ENG-$number",
            ])->id,
            [1, 2, 3, 4],
        );
        $tripDetails = [
            'driver_id' => $driver->id,
            'consignment_route_id' => $route->id,
            'capturer_id' => $operator->id,
            'date' => '2026-01-02',
        ];
        $truckTrip = Consignment::create($tripDetails + [
            'model' => 'horse-trailer-trailer',
            'horse_id' => $horse,
            'first_trailer_id' => $firstTrailer,
            'second_trailer_id' => $secondTrailer,
        ]);
        $fixedTrip = Consignment::create($tripDetails + ['model' => 'fixed', 'vehicle_id' => $fixedVehicle]);
        $service = ['description' => 'Routine service', 'date' => '2026-01-02'];
        $endpoint = '/api/vehicles-servicing';

        $this->postJson($endpoint, $service + ['vehicle_id' => $fixedVehicle, 'consignment_id' => $truckTrip->id])
            ->assertUnprocessable()->assertJsonValidationErrors('vehicle_id');
        $this->assertDatabaseCount('vehicle_services', 0);

        foreach ([$horse, $firstTrailer, $secondTrailer] as $vehicleId) {
            $this->postJson($endpoint, $service + ['vehicle_id' => $vehicleId, 'consignment_id' => $truckTrip->id])
                ->assertOk();
            $this->assertDatabaseHas('vehicle_services', ['vehicle_id' => $vehicleId, 'consignment_id' => $truckTrip->id]);
        }

        $this->postJson($endpoint, $service + ['vehicle_id' => $fixedVehicle, 'consignment_id' => $fixedTrip->id])
            ->assertOk();
        $this->postJson($endpoint, $service + ['vehicle_id' => $fixedVehicle, 'consignment_id' => null])
            ->assertOk();
        $this->assertDatabaseCount('vehicle_services', 5);
    }
}
