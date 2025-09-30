<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function test_new_users_can_register()
    {
        $response = $this->post('/register', [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => true,
        ]);

        $response->assertRedirect('/home');
        $this->assertDatabaseHas('users', ['email' => 'new@example.com']);
    }

    /** @test */
    public function test_user_cannot_register_without_agreeing_to_privacy_policy()
    {
        $response = $this->post('/register', [
            'name' => 'New User',
            'email' => 'fail@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            // missing terms checkbox
        ]);

        $response->assertSessionHasErrors('terms');
        $this->assertDatabaseMissing('users', ['email' => 'fail@example.com']);
    }
}
