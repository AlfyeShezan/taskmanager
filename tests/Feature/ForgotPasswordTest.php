<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ForgotPasswordTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'email'    => 'testuser@example.com',
            'password' => Hash::make('oldpassword'),
        ]);
    }

    public function test_can_verify_registered_email_for_forgot_password()
    {
        $response = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'testuser@example.com',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['email' => 'testuser@example.com']);
    }

    public function test_rejects_unregistered_email_for_forgot_password()
    {
        $response = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'unknown@example.com',
        ]);

        $response->assertStatus(404);
    }

    public function test_can_reset_password()
    {
        $response = $this->postJson('/api/v1/auth/reset-password', [
            'email'                 => 'testuser@example.com',
            'password'              => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertStatus(200);

        // Verify login with new password
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email'    => 'testuser@example.com',
            'password' => 'newpassword123',
        ]);

        $loginResponse->assertStatus(200);
    }
}
