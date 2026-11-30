<?php

namespace Tests\Feature\Core;

use Tests\TestCase;

class SetupEndpointTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.setup_token' => null]);
    }

    public function test_setup_view_returns_404_when_token_is_not_configured(): void
    {
        config(['app.setup_token' => null]);

        $response = $this->get('/setup');

        $response->assertStatus(404);
    }

    public function test_setup_action_returns_404_when_token_is_not_configured_even_with_old_default_token(): void
    {
        config(['app.setup_token' => null]);

        $response = $this->postJson('/setup', [
            'action' => 'status',
        ], [
            'X-Setup-Token' => 'kasirjagatsetup2026',
        ]);

        $response->assertStatus(404);
    }

    public function test_setup_returns_401_when_token_is_configured_but_request_token_is_invalid(): void
    {
        config(['app.setup_token' => 'custom-secure-token-12345']);

        $response = $this->postJson('/setup', [
            'action' => 'status',
        ], [
            'X-Setup-Token' => 'wrong-token',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'status' => 'error',
                'message' => 'Unauthorized: Invalid setup token.',
            ]);
    }

    public function test_setup_returns_200_when_token_is_correct(): void
    {
        config(['app.setup_token' => 'custom-secure-token-12345']);

        $response = $this->postJson('/setup', [
            'action' => 'status',
        ], [
            'X-Setup-Token' => 'custom-secure-token-12345',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
            ]);
    }

    public function test_setup_endpoint_is_rate_limited(): void
    {
        config(['app.setup_token' => 'custom-secure-token-12345']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/setup', ['action' => 'status'], [
                'X-Setup-Token' => 'wrong-token',
            ]);
        }

        $response = $this->postJson('/setup', ['action' => 'status'], [
            'X-Setup-Token' => 'wrong-token',
        ]);

        $response->assertStatus(429);
    }

    public function test_setup_with_empty_string_configured_token_returns_404(): void
    {
        config(['app.setup_token' => '']);

        $response = $this->postJson('/setup', ['action' => 'status'], [
            'X-Setup-Token' => 'some-token',
        ]);

        $response->assertStatus(404);
    }

    public function test_setup_with_array_token_payload_returns_401(): void
    {
        config(['app.setup_token' => 'custom-secure-token-12345']);

        $response = $this->postJson('/setup', [
            'action' => 'status',
            'token' => ['malicious', 'array'],
        ]);

        $response->assertStatus(401);
    }

    public function test_setup_header_has_precedence_over_body_token(): void
    {
        config(['app.setup_token' => 'valid-header-token']);

        $response = $this->postJson('/setup', [
            'action' => 'status',
            'token' => 'invalid-body-token',
        ], [
            'X-Setup-Token' => 'valid-header-token',
        ]);

        $response->assertStatus(200);
    }
}
