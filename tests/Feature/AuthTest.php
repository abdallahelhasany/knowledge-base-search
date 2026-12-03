<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_sign_in_and_out(): void
    {
        $user = User::factory()->create(['email' => 'a@example.test']);

        $this->post('/login', ['email' => 'a@example.test', 'password' => 'password'])->assertRedirect(route('admin.articles.index'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_wrong_credentials_are_rejected(): void
    {
        User::factory()->create(['email' => 'a@example.test']);

        $this->post('/login', ['email' => 'a@example.test', 'password' => 'nope'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_throttled(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', ['email' => 'a@example.test', 'password' => 'nope']);
        }

        $this->post('/login', ['email' => 'a@example.test', 'password' => 'nope'])->assertStatus(429);
    }

    public function test_home_and_login_pages_render_with_the_house_chrome(): void
    {
        $this->get('/')->assertOk()->assertSee('Search the knowledge base')->assertSee('Abdallah Elhasany | عبدالله الحسني', false);
        $this->get('/login')->assertOk()->assertSee('Sign in');
    }
}
