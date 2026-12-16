<?php

declare(strict_types=1);

namespace Atom\DependencyInjection\Compiler;

use Atom\DependencyInjection\AtomExtension;
use Proton\Bus\AttributeBusRegistrar;
use Proton\Bus\InMemoryEventBus;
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

        if ($handlerIds === []) {
            return;
        }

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
}
