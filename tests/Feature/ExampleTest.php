<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        // Guest accesses Landing Page at index "/"
        $guestResponse = $this->get('/');
        $guestResponse->assertStatus(200);
        $guestResponse->assertSee('GGMB Residence');
        $guestResponse->assertSee(route('login'));

        // Authenticated user also sees Landing Page with link to their workspace
        $user = User::factory()->create(['Role' => 'MANAGER', 'Status' => 'ACTIVE']);
        $authResponse = $this->actingAs($user)->get('/');
        $authResponse->assertStatus(200);
        $authResponse->assertSee('Vào Bảng điều khiển');
    }
}
