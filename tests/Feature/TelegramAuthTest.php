<?php

namespace Tests\Feature;

use App\Models\AuthToken;
use App\Services\BillingApiFacade;
use Tests\TestCase;

class TelegramAuthTest extends TestCase
{
    public function test_auth_form_displays_with_valid_token()
    {
        $token = AuthToken::generateForChatId('123456789');

        $response = $this->get('/telegram-auth?token='.$token->token);

        $response->assertOk()
            ->assertSee('Вхід в кабінет')
            ->assertSee('Логін')
            ->assertSee('Пароль');
    }

    public function test_auth_fails_with_invalid_token()
    {
        $response = $this->get('/telegram-auth?token=invalid');

        $response->assertStatus(400);
    }

    public function test_authentication_with_valid_credentials()
    {
        $token = AuthToken::generateForChatId('123456789');

        // Mock BillingApiFacade
        $this->mock(BillingApiFacade::class, function ($mock) {
            $mock->shouldReceive('authenticateUser')
                ->once()
                ->andReturn(['success' => true]);
        });

        $response = $this->postJson('/telegram-auth', [
            'token' => $token->token,
            'login' => 'testuser',
            'password' => 'testpass',
        ]);

        $response->assertOk()
            ->assertJson(['success' => true]);
    }
}
