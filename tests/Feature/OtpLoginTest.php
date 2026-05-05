<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\OrganizationUser;
use Carbon\Carbon;

class OtpLoginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
    }

    public function test_admin_login_requires_otp()
    {
        // Create a test admin user
        $email = 'testadmin_' . uniqid() . '@example.com';
        $user = User::create([
            'name' => 'Test Admin',
            'email' => $email,
            'password' => bcrypt('password'),
            'is_super_admin' => true
        ]);

        // Attempt login
        $response = $this->postJson('/api/login', [
            'email' => $email,
            'password' => 'password',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['otp_required', 'message']);
        $this->assertTrue($response->json('otp_required'));

        // Verify OTP was set in DB
        $user->refresh();
        $this->assertNotNull($user->otp_code);
        $otp = $user->otp_code;

        // Verify OTP
        $response = $this->postJson('/api/verify-otp', [
            'email' => $email,
            'otp' => $otp,
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['user', 'message']);
        
        // Clean up
        $user->delete();
    }

    public function test_user_login_does_not_require_otp()
    {
        $email = 'testuser_' . uniqid() . '@example.com';
        $user = User::create([
            'name' => 'Test User',
            'email' => $email,
            'password' => bcrypt('password'),
            'is_super_admin' => false
        ]);

        // Ensure not org admin
        OrganizationUser::where('user_id', $user->id)->delete();

        $response = $this->postJson('/api/login', [
            'email' => $email,
            'password' => 'password',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['user']);
        $this->assertArrayNotHasKey('otp_required', $response->json());
        
        // Clean up
        $user->delete();
    }
}
