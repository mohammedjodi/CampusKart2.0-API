<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\University;
use Database\Seeders\UniversitySeeder;
use Database\Seeders\StateSeeder;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    protected University $university;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            StateSeeder::class,
            UniversitySeeder::class,
        ]);

         $this->university = University::firstOrFail();
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create([
            'first_name' => 'Mohammed',
            'last_name' => 'Jodi',
            'username' => 'jodi123',
            'email' => 'jodi@example.com',
            'phone' => '08012345678',
            'university_id' => $this->university->id,
            'bio' => 'CampusKart user',
            'password' => 'CampusKart@123',
        ]);

        $this->actingAs($user, 'web');

        $response = $this->postJson('/logout');

        $response->assertSuccessful();

        $this->assertGuest('web');

    }

    public function test_guest_cannot_logout(): void
    {
        $response = $this->postJson('/logout');

        $response->assertUnauthorized();

        $this->assertGuest('web');
    }


}
