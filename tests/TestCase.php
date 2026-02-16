<?php

declare(strict_types=1);

namespace Tests;

use App\Application\AppBootstrap;
use PDO;
use PHPUnit\Framework\TestCase as BaseTestCase;
use Psr\Http\Message\ResponseInterface;
use Slim\App;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Factory\StreamFactory;

/**
 * Base test case.
 *
 * Boots the Slim app with an in-memory SQLite database and provides
 * helper methods for building requests and decoding JSON responses.
 */
abstract class TestCase extends BaseTestCase
{
    protected App $app;

    protected function setUp(): void
    {
        parent::setUp();

        // Ensure we use in-memory DB
        putenv('DB_PATH=:memory:');

        $this->app = AppBootstrap::create();

        // Run the schema migration into the in-memory DB
        $pdo = $this->app->getContainer()->get(PDO::class);
        $schema = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
        $pdo->exec($schema);
    }

    /**
     * Send a request through the application and return the response.
     *
     * @param array<string, mixed>|null $body  JSON body (will be encoded)
     * @param array<string, string>     $headers  Additional headers
     * @param array<string, string>     $queryParams  Query string parameters
     */
    protected function request(
        string $method,
        string $uri,
        ?array $body = null,
        array $headers = [],
        array $queryParams = [],
    ): ResponseInterface {
        $factory = new ServerRequestFactory();
        $request = $factory->createServerRequest($method, $uri);

        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        if (!empty($queryParams)) {
            $request = $request->withQueryParams($queryParams);
        }

        if ($body !== null) {
            $request = $request->withHeader('Content-Type', 'application/json');
            $stream  = (new StreamFactory())->createStream(json_encode($body));
            $request = $request->withBody($stream);
            $request = $request->withParsedBody($body);
        }

        return $this->app->handle($request);
    }

    /**
     * Send an authenticated request (with Bearer token).
     */
    protected function authRequest(
        string $method,
        string $uri,
        string $token,
        ?array $body = null,
        array $queryParams = [],
    ): ResponseInterface {
        return $this->request($method, $uri, $body, [
            'Authorization' => "Bearer {$token}",
        ], $queryParams);
    }

    /**
     * Decode a JSON response body into an associative array.
     *
     * @return array<string, mixed>
     */
    protected function jsonBody(ResponseInterface $response): array
    {
        $response->getBody()->rewind();
        return json_decode($response->getBody()->getContents(), true);
    }

    /**
     * Create a test user and return the full response data (including token).
     *
     * @return array<string, mixed>
     */
    protected function createTestUser(string $username = 'testuser'): array
    {
        $response = $this->request('POST', '/users', ['username' => $username]);
        $body     = $this->jsonBody($response);

        return $body['data'];
    }

    /**
     * Create a test user and group, returning [userData, groupData].
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    protected function createTestUserAndGroup(string $username = 'testuser', string $groupName = 'Test Group'): array
    {
        $user     = $this->createTestUser($username);
        $response = $this->authRequest('POST', '/groups', $user['token'], ['name' => $groupName]);
        $group    = $this->jsonBody($response)['data'];

        return [$user, $group];
    }
}
