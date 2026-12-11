<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_host_can_register_and_logout_and_login(): void
    {
        $registerResponse = $this->post('/register', [
            'name' => 'Host User',
            'email' => 'host@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $registerResponse->assertRedirect('/rooms/create');
        $this->assertAuthenticated();

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->post('/login', [
            'email' => 'host@example.com',
            'password' => 'secret1234',
        ])->assertRedirect('/rooms/create');

        $this->assertAuthenticated();
    }

    public function test_guest_cannot_access_create_room_page(): void
    {
        $this->get('/rooms/create')->assertRedirect('/login');
    }

    public function test_invalid_login_fails_validation(): void
    {
        User::factory()->create([
            'email' => 'host@example.com',
            'password' => 'secret1234',
        ]);

        $this->post('/login', [
            'email' => 'host@example.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
