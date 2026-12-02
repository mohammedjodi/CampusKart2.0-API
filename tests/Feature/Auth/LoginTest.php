<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\University;
use Database\Seeders\UniversitySeeder;
use Database\Seeders\StateSeeder;

class LoginTest extends TestCase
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

    public function test_user_can_login_with_email(): void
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

        $response = $this->postJson('/login', [
            'login' => 'jodi@example.com',
            'password' => 'CampusKart@123',
        ]);

        $response->assertSuccessful();

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_user_can_login_with_username(): void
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

        $response = $this->postJson('/login', [
            'login' => 'jodi123',
            'password' => 'CampusKart@123',
        ]);

        $response->assertSuccessful();

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_user_cannot_login_with_incorrect_password(): void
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

        $response = $this->postJson('/login', [
            'login' => 'jodi123',
            'password' => 'IncorrectPassword',
        ]);

        $response->assertUnprocessable();

        $this->assertGuest('web');
    }

    public function test_user_cannot_login_with_nonexistent_credentials(): void
    {
        $response = $this->postJson('/login', [
            'login' => 'nonexistent@example.com',
            'password' => 'CampusKart@123',
        ]);

        $response->assertUnprocessable();

        $this->assertGuest('web');
    }

    public function test_user_can_login_with_remember_me(): void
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

        $response = $this->postJson('/login', [
            'login' => 'jodi@example.com',
            'password' => 'CampusKart@123',
            'remember' => true,
        ]);

        $response->assertSuccessful();

        $this->assertAuthenticatedAs($user, 'web');

        $this->assertNotNull($user->fresh()->remember_token);
    }
}
