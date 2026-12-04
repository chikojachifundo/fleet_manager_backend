<?php

namespace Tests\Feature;

use App\Models\ConsignmentRoute;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsignmentRouteManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_route_details_and_updates_target_the_requested_route(): void
    {
        $details = ['code' => 'RT-1', 'name' => 'Central route', 'mileage' => '120.25'];
        $route = ConsignmentRoute::create($details);
        $url = "/api/consignment/routes/{$route->id}";
        $this->getJson($url)->assertUnauthorized();

        $this->actingAs(User::factory()->create(['group' => 'operations']), 'sanctum');
        $this->getJson($url)->assertOk()->assertJsonPath('consignmentRoute.code', 'RT-1');

        $this->putJson($url, $details + ['description' => 'Via Central', 'status' => 'inactive'])
            ->assertOk()->assertJsonPath('consignmentRoute.status', 'inactive');
        $this->patchJson($url, ['description' => null])->assertOk();
        $this->assertDatabaseHas('consignment_routes', $details + [
            'id' => $route->id, 'description' => null, 'status' => 'inactive',
        ]);
        $this->getJson('/api/consignment/routes/99999')->assertNotFound();
        $this->patchJson('/api/consignment/routes/99999', ['description' => 'Missing'])->assertNotFound();
    }

    public function test_updates_reject_duplicate_and_invalid_route_fields(): void
    {
        $this->actingAs(User::factory()->create(['group' => 'operations']), 'sanctum');
        $route = ConsignmentRoute::create(['code' => 'RT-1', 'name' => 'Central route', 'mileage' => '120']);
        ConsignmentRoute::create(['code' => 'RT-2', 'name' => 'Southern route', 'mileage' => '200']);

        $this->putJson("/api/consignment/routes/{$route->id}", [
            'code' => 'RT-2',
            'name' => 'Southern route',
            'mileage' => 0,
            'status' => 'invalid',
        ])->assertUnprocessable()->assertJsonValidationErrors(['code', 'name', 'mileage', 'status']);
        $this->assertDatabaseHas('consignment_routes', ['id' => $route->id, 'code' => 'RT-1', 'name' => 'Central route']);
    }
}
