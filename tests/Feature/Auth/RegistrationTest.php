<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\University;
use Database\Seeders\UniversitySeeder;
use Database\Seeders\StateSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class RegistrationTest extends TestCase
{
    use RefreshDatabase, WithFaker;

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
    

    public function test_user_can_register(): void
    {

        $response = $this->postJson('/register', [
            'first_name' => 'Mohammed',
            'last_name' => 'Jodi',
            'username' => 'jodi123',
            'email' => 'jodi@example.com',
            'phone' => '08012345678',
            'university_id' => $this->university->id,
            'bio' => 'CampusKart user',
            'password' => 'CampusKart@123',
            'password_confirmation' => 'CampusKart@123',
        ]);

        // $response->ddHeaders();
        // $response->ddSession();

        // Check that registration was successful.
        $response->assertSuccessful();
        $this->assertDatabaseHas('users', [
            'email' => 'jodi@example.com',
            'username' => 'jodi123',
        ]);


        // Check that the user was authenticated.
        $this->assertAuthenticated('web');

        // Check that the password was hashed.
        $user = User::where('email', 'jodi@example.com')->first();

        $this->assertTrue(
            Hash::check('CampusKart@123', $user->password)
        );
    }


    public function test_user_cannot_register_with_an_existing_email(): void
    {

        User::factory()->create([
            'first_name' => 'Existing',
            'last_name' => 'User',
            'username' => 'existinguser',
            'email' => 'jodi@example.com',
            'phone' => '08012345678',
            'university_id' => $this->university->id,
        ]);

        // create a new user with the same email
        $response = $this->postJson('/register', [
            'first_name' => 'Mohammed',
            'last_name' => 'Jodi',
            'username' => 'newuser123',
            'email' => 'jodi@example.com',
            'phone' => '08012345678',
            'university_id' => $this->university->id,
            'password' => 'CampusKart@123',
            'password_confirmation' => 'CampusKart@123',
        ]);
        
        // regsitration should fail due to duplicate email
        $response->assertUnprocessable();
        // Check that the response contains validation errors for the email field
        $response->assertJsonValidationErrors(['email']);

        // Check that no additional users were created
        $this->assertDatabaseCount('users', 1);
    }

    public function test_user_cannot_register_with_an_existing_username(): void
    {

        User::factory()->create([
            'first_name' => 'Existing',
            'last_name' => 'User',
            'username' => 'existinguser',
            'email' => 'jodi@example.com',
            'phone' => '08012345678',
            'university_id' => $this->university->id,
        ]);

        // create a new user with the same username
        $response = $this->postJson('/register', [
            'first_name' => 'Mohammed',
            'last_name' => 'Jodi',
            'username' => 'existinguser',
            'email' => 'newuser@example.com',
            'phone' => '08012345678',
            'university_id' => $this->university->id,
            'password' => 'CampusKart@123',
            'password_confirmation' => 'CampusKart@123',
        ]);
        
        // regsitration should fail due to duplicate email
        $response->assertUnprocessable();
        // Check that the response contains validation errors for the username field
        $response->assertJsonValidationErrors(['username']);

        // Check that no additional users were created
        $this->assertDatabaseCount('users', 1);
    }


    public function test_user_cannot_register_with_missing_required_fields(): void
    {

        // create a new user with missing required fields
        $response = $this->postJson('/register', [
            'first_name' => '',
            'last_name' => 'Jodi',
            'username' => '',
            'email' => 'newuser@example.com',
            'phone' => '08012345678',
            'university_id' => $this->university->id,
            'password' => 'CampusKart@123',
            'password_confirmation' => 'CampusKart@123',
        ]);
        
        // regsitration should fail due to duplicate email
        $response->assertUnprocessable();

        // Check that the response contains validation errors for the first_name and username field
        $response->assertJsonValidationErrors(['first_name' , 'username']);

        // Check that no additional users were created
        $this->assertDatabaseCount('users', 0);
    }


    public function test_user_cannot_register_with_weak_password(): void
    {

        $response = $this->postJson('/register', [
            'first_name' => 'mohammed',
            'last_name' => 'Jodi',
            'username' => 'mohammed',
            'email' => 'newuser@example.com',
            'phone' => '08012345678',
            'university_id' => $this->university->id,
            'password' =>'cam@123',
            'password_confirmation' => 'cam@123',
        ]);
        
        $response->assertUnprocessable();

        $response->assertJsonValidationErrors(['password']);

        $this->assertDatabaseCount('users', 0);
    }

     public function test_user_cannot_register_with_not_matching_passwords(): void
    {

        $response = $this->postJson('/register', [
            'first_name' => 'mohammed',
            'last_name' => 'Jodi',
            'username' => 'mohammed',
            'email' => 'newuser@example.com',
            'phone' => '08012345678',
            'university_id' => $this->university->id,
            'password' =>'cam@123',
            'password_confirmation' => 'NotMatchedcam@123',
        ]);
        
        $response->assertUnprocessable();

        $response->assertJsonValidationErrors(['password']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_user_can_register_with_an_avatar(): void
    {
        Storage::fake('public');

        $response = $this->postJson('/register', [
            'first_name' => 'Mohammed',
            'last_name' => 'Jodi',
            'username' => 'jodi123',
            'email' => 'jodi@example.com',
            'phone' => '08012345678',
            'university_id' => $this->university->id,
            'password' => 'CampusKart@123',
            'password_confirmation' => 'CampusKart@123',
            'avatar' => UploadedFile::fake()->image('avatar.jpg'),
        ]);

        $response->assertSuccessful();

        $user = User::where('email', 'jodi@example.com')->firstOrFail();

        $this->assertNotNull($user->avatar);

        Storage::disk('public')->assertExists($user->avatar);
    }

    public function test_user_cannot_register_with_an_invalid_avatar(): void
    {
        Storage::fake('public');

        $response = $this->postJson('/register', [
            'first_name' => 'Mohammed',
            'last_name' => 'Jodi',
            'username' => 'jodi123',
            'email' => 'jodi@example.com',
            'phone' => '08012345678',
            'university_id' => $this->university->id,
            'password' => 'CampusKart@123',
            'password_confirmation' => 'CampusKart@123',
            'avatar' => UploadedFile::fake()->create(
                'document.pdf',
                100,
                'application/pdf'
            ),
        ]);

        $response->assertUnprocessable();

        $response->assertJsonValidationErrors(['avatar']);

        $this->assertDatabaseCount('users', 0);
    }
    

    public function test_user_cannot_register_with_an_oversized_avatar(): void
    {
        Storage::fake('public');

        $response = $this->postJson('/register', [
            'first_name' => 'Mohammed',
            'last_name' => 'Jodi',
            'username' => 'jodi123',
            'email' => 'jodi@example.com',
            'phone' => '08012345678',
            'university_id' => $this->university->id,
            'password' => 'CampusKart@123',
            'password_confirmation' => 'CampusKart@123',
            'avatar' => UploadedFile::fake()->image('avatar.jpg')->size(3000),
        ]);

        $response->assertUnprocessable();

        $response->assertJsonValidationErrors(['avatar']);

        $this->assertDatabaseCount('users', 0);
    }
}
