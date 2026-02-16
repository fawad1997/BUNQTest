<?php

declare(strict_types=1);

namespace Tests\Controllers;

use Tests\TestCase;

final class UserControllerTest extends TestCase
{
    public function testCreateUserReturnsTokenAndUserData(): void
    {
        $response = $this->request('POST', '/users', ['username' => 'alice']);

        $this->assertSame(201, $response->getStatusCode());

        $body = $this->jsonBody($response);
        $this->assertArrayHasKey('data', $body);
        $this->assertSame('alice', $body['data']['username']);
        $this->assertNotEmpty($body['data']['token']);
        $this->assertArrayHasKey('id', $body['data']);
        $this->assertArrayHasKey('created_at', $body['data']);
    }

    public function testCreateUserWithDuplicateUsernameReturns409(): void
    {
        $this->request('POST', '/users', ['username' => 'alice']);
        $response = $this->request('POST', '/users', ['username' => 'alice']);

        $this->assertSame(409, $response->getStatusCode());

        $body = $this->jsonBody($response);
        $this->assertStringContainsString('already taken', $body['error']['message']);
    }

    public function testCreateUserWithEmptyUsernameReturns400(): void
    {
        $response = $this->request('POST', '/users', ['username' => '']);

        $this->assertSame(400, $response->getStatusCode());
    }

    public function testCreateUserWithMissingUsernameReturns400(): void
    {
        $response = $this->request('POST', '/users', []);

        $this->assertSame(400, $response->getStatusCode());
    }

    public function testCreateUserWithInvalidCharsReturns400(): void
    {
        $response = $this->request('POST', '/users', ['username' => 'alice@bob!']);

        $this->assertSame(400, $response->getStatusCode());

        $body = $this->jsonBody($response);
        $this->assertStringContainsString('letters, numbers', $body['error']['message']);
    }

    public function testMeReturnsAuthenticatedUser(): void
    {
        $user = $this->createTestUser('alice');

        $response = $this->authRequest('GET', '/users/me', $user['token']);

        $this->assertSame(200, $response->getStatusCode());

        $body = $this->jsonBody($response);
        $this->assertSame('alice', $body['data']['username']);
        // Token must not be leaked via the /me endpoint
        $this->assertArrayNotHasKey('token', $body['data']);
    }

    public function testMeWithoutTokenReturns401(): void
    {
        $response = $this->request('GET', '/users/me');

        $this->assertSame(401, $response->getStatusCode());
    }

    public function testMeWithInvalidTokenReturns401(): void
    {
        $response = $this->request('GET', '/users/me', null, [
            'Authorization' => 'Bearer invalid-token-12345',
        ]);

        $this->assertSame(401, $response->getStatusCode());
    }
}
