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

        $registrar = $container->register('atom.bus_registrar', AttributeBusRegistrar::class)
            ->setArguments([
                new Reference('atom.command_bus.inner'),
                new Reference('atom.query_bus.inner'),
                new Reference(InMemoryEventBus::class),
            ]);

        $references = array_map(
            static fn (string $id): Reference => new Reference($id),
            array_values($handlerIds),
        );

        $registrar->addMethodCall('register', $references);

        // Wymuszenie wywołania registrara przy pierwszym pobraniu dowolnej szyny
        foreach (['atom.command_bus.inner', 'atom.query_bus.inner', InMemoryEventBus::class] as $busId) {
            $container->getDefinition($busId)->addMethodCall('__toString', [], true);
        }
    }
}
