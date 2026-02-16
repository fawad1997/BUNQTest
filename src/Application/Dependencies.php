<?php

declare(strict_types=1);

namespace App\Application;

use App\Repositories\GroupRepository;
use App\Repositories\MembershipRepository;
use App\Repositories\MessageRepository;
use App\Repositories\UserRepository;
use App\Services\GroupService;
use App\Services\MessageService;
use App\Services\UserService;
use DI\ContainerBuilder;
use PDO;
use Psr\Container\ContainerInterface;

/**
 * Register all dependency injection definitions.
 */
final class Dependencies
{
    public static function register(ContainerBuilder $builder): void
    {
        $builder->addDefinitions([
            // Settings
            Settings::class => fn () => Settings::load(),

            // PDO — single SQLite connection
            PDO::class => function (ContainerInterface $c): PDO {
                $settings = $c->get(Settings::class);
                $dbPath   = $settings->get('db')['path'];

                $pdo = new PDO("sqlite:{$dbPath}");
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                $pdo->exec('PRAGMA journal_mode = WAL');
                $pdo->exec('PRAGMA foreign_keys = ON');

                return $pdo;
            },

            // Repositories
            UserRepository::class       => fn (ContainerInterface $c) => new UserRepository($c->get(PDO::class)),
            GroupRepository::class      => fn (ContainerInterface $c) => new GroupRepository($c->get(PDO::class)),
            MembershipRepository::class => fn (ContainerInterface $c) => new MembershipRepository($c->get(PDO::class)),
            MessageRepository::class    => fn (ContainerInterface $c) => new MessageRepository($c->get(PDO::class)),

            // Services
            UserService::class => fn (ContainerInterface $c) => new UserService(
                $c->get(UserRepository::class),
            ),
            GroupService::class => fn (ContainerInterface $c) => new GroupService(
                $c->get(GroupRepository::class),
                $c->get(MembershipRepository::class),
            ),
            MessageService::class => fn (ContainerInterface $c) => new MessageService(
                $c->get(MessageRepository::class),
                $c->get(MembershipRepository::class),
            ),
        ]);
    }
}
