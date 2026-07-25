<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

class AdminLoginSecurityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that a user with 'admin' role can login successfully.
     */
    public function test_admin_user_can_login_successfully()
    {
        $admin = User::factory()->create([
            'email' => 'admin_test@outlook.com',
            'role'  => User::ROLE_ADMIN,
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email'    => 'admin_test@outlook.com',
            'password' => 'password123',
        ]);

        // Assert redirect to dashboard
        $response->assertRedirect('/dashboard');
        
        // Assert user is authenticated
        $this->assertTrue(Auth::check());
        $this->assertEquals($admin->id, Auth::user()->id);
    }

    /**
     * Test that a user with non-admin role (e.g. verifier) is rejected.
     */
    public function test_non_admin_user_is_rejected_on_login()
    {
        $verifier = User::factory()->create([
            'email' => 'verifier_test@outlook.com',
            'role'  => User::ROLE_VERIFIER,
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email'    => 'verifier_test@outlook.com',
            'password' => 'password123',
        ]);

        // Assert redirection back (validation error) or failed assertion
        $response->assertSessionHasErrors(['email']);
        
        // Assert session error message matches our validation message
        $errors = session('errors')->get('email');
        $this->assertStringContainsString('Akses ditolak', $errors[0]);

        // Assert user is NOT authenticated (logged out immediately)
        $this->assertFalse(Auth::check());
    }
}
