<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Exceptions\UnauthorizedException;
use App\Repositories\UserRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Authenticate incoming requests via Bearer token.
 *
 * Extracts the token from the Authorization header, resolves the user,
 * and attaches the user record to the request as the 'user' attribute.
 */
final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly UserRepository $userRepository)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $token = $this->extractBearerToken($request);

        if ($token === null) {
            throw new UnauthorizedException('Authorization header with Bearer token is required.');
        }

        $user = $this->userRepository->findByToken($token);

        if ($user === null) {
            throw new UnauthorizedException('Invalid or unknown token.');
        }

        // Attach user to request for downstream handlers
        $request = $request->withAttribute('user', $user);

        return $handler->handle($request);
    }

    private function extractBearerToken(ServerRequestInterface $request): ?string
    {
        $header = $request->getHeaderLine('Authorization');

        if ($header === '' || !str_starts_with($header, 'Bearer ')) {
            return null;
        }

        $token = trim(substr($header, 7));

        return $token !== '' ? $token : null;
    }
}
