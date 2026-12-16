<?php

declare(strict_types=1);

namespace Atom\DependencyInjection\Compiler;

use Atom\Command\RebuildProjectionsCommand;
use Atom\DependencyInjection\AtomExtension;
use Neutron\EventStore\EventStore;
use Neutron\Projection\ProjectionManager;
use Neutron\Projection\Projector;
use Proton\Bus\AttributeBusRegistrar;
use Proton\Bus\InMemoryEventBus;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

final readonly class RegisterProtonHandlersPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('atom.command_bus.inner')
            || !$container->hasDefinition('atom.query_bus.inner')
            || !$container->hasDefinition(InMemoryEventBus::class)
        ) {
            return;
        }

        $handlerIds = array_unique([
            ...array_keys($container->findTaggedServiceIds(AtomExtension::TAG_COMMAND_HANDLER)),
            ...array_keys($container->findTaggedServiceIds(AtomExtension::TAG_QUERY_HANDLER)),
            ...array_keys($container->findTaggedServiceIds(AtomExtension::TAG_EVENT_LISTENER)),
        ]);

        if ($handlerIds !== []) {
            $references = array_map(
                static fn (string $id): Reference => new Reference($id),
                array_values($handlerIds),
            );

            $container->register('atom.bus_registrar', AttributeBusRegistrar::class)
                ->setPublic(true)
                ->setArguments([
                    new Reference('atom.command_bus.inner'),
                    new Reference('atom.query_bus.inner'),
                    new Reference(InMemoryEventBus::class),
                ])
                ->addMethodCall('register', $references);
        }

        if (!interface_exists(EventStore::class)
            || !class_exists(ProjectionManager::class)
            || !$container->has(EventStore::class)
        ) {
            foreach ($container->findTaggedServiceIds(AtomExtension::TAG_PROJECTOR) as $id => $tags) {
                $container->getDefinition($id)->clearTag(AtomExtension::TAG_PROJECTOR);
            }

            return;
        }

        $container->register(ProjectionManager::class, ProjectionManager::class)
            ->setArguments([new Reference(EventStore::class)]);

        if (class_exists(Command::class) && interface_exists(Projector::class)) {
            $container->register(RebuildProjectionsCommand::class, RebuildProjectionsCommand::class)
                ->setArguments([
                    new Reference(ProjectionManager::class),
                    new TaggedIteratorArgument(AtomExtension::TAG_PROJECTOR),
                ])
                ->addTag('console.command')
                ->setPublic(true);
        }
    }
}
