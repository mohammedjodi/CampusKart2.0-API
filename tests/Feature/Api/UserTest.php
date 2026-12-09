<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\University;
use Database\Seeders\StateSeeder;
use Database\Seeders\UniversitySeeder;
use Illuminate\Support\Facades\Exceptions;

class UserTest extends TestCase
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

        $this->university = University::find(50);
    }

     public function test_authenticated_user_can_access_their_profile(): void
    {
        Exceptions::fake();
        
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

        $response = $this->getJson('/api/user');

        $response->assertSuccessful();

        $response->assertJsonFragment([
            'id' => $user->id,
            'email' => $user->email,
            'username' => $user->username,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'phone' => $user->phone,    
            'bio' => $user->bio,
        ]);


        Exceptions::assertNothingReported();
    }

    public function test_guest_cannot_access_user_profile(): void
    {
        $response = $this->getJson('/api/user');
        $response->assertUnauthorized();
    }

    public function test_user_profile_does_not_expose_sensitive_fields(): void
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
            'avatar' => 'avatars/jodi123.png',
        ]);


        $this->actingAs($user, 'web');


        $response = $this->getJson('/api/user');

        // $response->ddHeaders();
        // $response->ddBody();
        // $response->ddJson();
        // $response->ddSession();

        $response->assertSuccessful();

        $response->assertJsonMissingPath('password');

        $response->assertJsonMissingPath('remember_token');
    }
}


