<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Models\University;
use Database\Seeders\StateSeeder;
use Database\Seeders\UniversitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;  
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\DB;  
use Tests\TestCase;

class PasswordResetTest extends TestCase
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

    public function test_user_can_request_password_reset_link(): void
    {
        Notification::fake();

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

        $response = $this->postJson('/forgot-password', ['email' => $user->email]);

        $response->assertSuccessful();

        Notification::assertSentTo($user, ResetPassword::class);
    }


    public function test_user_can_reset_password_with_valid_token(): void
    {
        Notification::fake();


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

        $this->postJson('/forgot-password', [
            'email' => 'jodi@example.com',
        ]);

        $token = null;

        Notification::assertSentTo(
            $user,
            ResetPassword::class,
            function ($notification) use (&$token) {
                $token = $notification->token;

                return true;
            }
        );

        $response = $this->postJson('/reset-password', [
            'email' => 'jodi@example.com',
            'token' => $token,
            'password' => 'NewCampusKart@123',
            'password_confirmation' => 'NewCampusKart@123',
        ]);

        $response->assertSuccessful();

        $this->assertTrue(
            Hash::check('NewCampusKart@123', $user->fresh()->password)
        );
    }

    public function test_user_cannot_reset_password_with_invalid_token(): void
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

        $response = $this->postJson('/reset-password', [
            'email' => 'jodi@example.com',
            'token' => 'this-is-an-invalid-token',
            'password' => 'NewCampusKart@123',
            'password_confirmation' => 'NewCampusKart@123',
        ]);

        $response->assertUnprocessable();

        $this->assertGuest('web');

        $this->assertFalse(
            Hash::check('NewCampusKart@123', $user->fresh()->password)
        );
    }

    public function test_user_cannot_reset_password_with_expired_token(): void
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

        // Generate a genuine password reset token.
        $token = Password::broker()->createToken($user);

        // Move the token's creation time beyond its expiration period.
        $expireMinutes = config(
            'auth.passwords.users.expire'
        );

        DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->update([
                'created_at' => now()->subMinutes($expireMinutes + 1),
            ]);

        $response = $this->postJson('/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => 'NewCampusKart@123',
            'password_confirmation' => 'NewCampusKart@123',
        ]);

        $response->assertUnprocessable();

        $this->assertFalse(
            Hash::check('NewCampusKart@123', $user->fresh()->password)
        );
    }


    public function test_password_reset_fails_when_confirmation_does_not_match(): void
    {
        Notification::fake();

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

        $this->postJson('/forgot-password', [
            'email' => $user->email,
        ]);

        $token = null;

        Notification::assertSentTo(
            $user,
            ResetPassword::class,
            function ($notification) use (&$token) {
                $token = $notification->token;
                return true;
            }
        );

        $response = $this->postJson('/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => 'NewCampusKart@123',
            'password_confirmation' => 'Wrongcampuskart@123',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('password');

        $this->assertFalse(
            Hash::check('NewCampusKart@123', $user->fresh()->password)
        );
    }


    public function test_password_reset_fails_when_email_is_invalid(): void
    {
        Notification::fake();

        $response = $this->postJson('/forgot-password', [
            'email' => 'invalid@example.com',
        ]);

        $response->assertUnprocessable();
        Notification::assertNothingsent();

    }

    public function test_authenticated_user_can_change_their_password(): void
    {
        $user = User::factory()->create([
            'first_name' => 'Mohammed',
            'last_name' => 'Jodi',
            'username' => 'jodi123',
            'email' => 'jodi@example.com',
            'phone' => '08012345678',
            'university_id' => $this->university->id,
            'bio' => 'CampusKart user',
            'password' => 'OldCampusKart@123',
        ]);

        // Log the user in.
        $this->actingAs($user, 'web');

        // Attempt to change the password.
        $response = $this->putJson('/user/password', [
            'current_password' => 'OldCampusKart@123',
            'password' => 'NewCampusKart@123',
            'password_confirmation' => 'NewCampusKart@123',
        ]);

        $response->assertSuccessful();

        // Confirm the new password was saved.
        $this->assertTrue(
            Hash::check('NewCampusKart@123', $user->fresh()->password)
        );
    }

    public function test_user_cannot_change_password_with_incorrect_current_password(): void
    {
        $user = User::factory()->create([
            'first_name' => 'Mohammed',
            'last_name' => 'Jodi',
            'username' => 'jodi123',
            'email' => 'jodi@example.com',
            'phone' => '08012345678',
            'university_id' => $this->university->id,
            'bio' => 'CampusKart user',
            'password' =>Hash::make('OldCampusKart@123'),
        ]);

        $this->actingAs($user, 'web');

        $response = $this->putJson('/user/password', [
            'current_password' => 'WrongPassword@123',
            'password' => 'NewCampusKart@123',
            'password_confirmation' => 'NewCampusKart@123',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('current_password');

        $this->assertTrue(
            Hash::check('OldCampusKart@123', $user->fresh()->password)
        );
    }

    public function test_guest_cannot_change_password(): void
    {
        $response = $this->putJson('/user/password', [
            'current_password' => 'OldCampusKart@123',
            'password' => 'NewCampusKart@123',
            'password_confirmation' => 'NewCampusKart@123',
        ]);

        $response->assertUnauthorized();
        $this->assertGuest('web');
        
    }
}