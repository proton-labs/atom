<?php

declare(strict_types=1);

namespace Atom\DependencyInjection;

use Atom\Command\RebuildProjectionsCommand;
use Neutron\EventStore\EventStore;
use Neutron\Projection\ProjectionManager;
use Neutron\Projection\Projector;
use Proton\Attribute\AsCommandHandler;
use Proton\Attribute\AsEventListener;
use Proton\Attribute\AsQueryHandler;
use Proton\Bus\InMemoryCommandBus;
use Proton\Bus\InMemoryEventBus;
use Proton\Bus\InMemoryQueryBus;
use Proton\Command\CommandBus;
use Proton\Event\EventBus;
use Proton\Middleware\LoggingMiddleware;
use Proton\Middleware\MiddlewareCommandBus;
use Proton\Middleware\MiddlewareQueryBus;
use Proton\Query\QueryBus;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command as ConsoleCommand;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Reference;

final class AtomExtension extends Extension
{
    public const string TAG_COMMAND_HANDLER = 'atom.command_handler';
    public const string TAG_QUERY_HANDLER = 'atom.query_handler';
    public const string TAG_EVENT_LISTENER = 'atom.event_listener';
    public const string TAG_PROJECTOR = 'atom.projector';

    public function load(array $configs, ContainerBuilder $container): void
    {
        /** @var array{logging_middleware: bool} $config */
        $config = $this->processConfiguration(new Configuration(), $configs);

        $container->register('atom.command_bus.inner', InMemoryCommandBus::class);
        $container->register('atom.query_bus.inner', InMemoryQueryBus::class);
        $container->register(InMemoryEventBus::class, InMemoryEventBus::class);
        $container->setAlias(EventBus::class, InMemoryEventBus::class)->setPublic(true);

        if ($config['logging_middleware'] && interface_exists(LoggerInterface::class) && $container->has('logger')) {
            $loggerCallback = (new Definition('Closure'))
                ->setFactory(['Closure', 'fromCallable'])
                ->setArguments([[new Reference('logger'), 'info']]);

            $container->register('atom.middleware.logging', LoggingMiddleware::class)
                ->setArguments([$loggerCallback]);

            $container->register(CommandBus::class, MiddlewareCommandBus::class)
                ->setArguments([new Reference('atom.command_bus.inner'), new Reference('atom.middleware.logging')])
                ->setPublic(true);

            $container->register(QueryBus::class, MiddlewareQueryBus::class)
                ->setArguments([new Reference('atom.query_bus.inner'), new Reference('atom.middleware.logging')])
                ->setPublic(true);
        } else {
            $container->setAlias(CommandBus::class, 'atom.command_bus.inner')->setPublic(true);
            $container->setAlias(QueryBus::class, 'atom.query_bus.inner')->setPublic(true);
        }

        $container->registerAttributeForAutoconfiguration(
            AsCommandHandler::class,
            static function (ChildDefinition $definition): void {
                $definition->addTag(self::TAG_COMMAND_HANDLER);
            },
        );

        $container->registerAttributeForAutoconfiguration(
            AsQueryHandler::class,
            static function (ChildDefinition $definition): void {
                $definition->addTag(self::TAG_QUERY_HANDLER);
            },
        );

        $container->registerAttributeForAutoconfiguration(
            AsEventListener::class,
            static function (ChildDefinition $definition): void {
                $definition->addTag(self::TAG_EVENT_LISTENER);
            },
        );

        if (class_exists(ProjectionManager::class) && interface_exists(Projector::class)) {
            $container->registerForAutoconfiguration(Projector::class)
                ->addTag(self::TAG_PROJECTOR);

            $container->register(ProjectionManager::class, ProjectionManager::class)
                ->setArguments([new Reference(EventStore::class)])
                ->setPublic(true);

            if (class_exists(ConsoleCommand::class)) {
                $container->register(RebuildProjectionsCommand::class, RebuildProjectionsCommand::class)
                    ->setArguments([
                        new Reference(ProjectionManager::class),
                        new TaggedIteratorArgument(self::TAG_PROJECTOR),
                    ])
                    ->addTag('console.command')
                    ->setPublic(true);
            }
        }
    }
}
