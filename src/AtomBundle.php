<?php

declare(strict_types=1);

namespace Atom;

use Atom\DependencyInjection\Compiler\RegisterProtonHandlersPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class AtomBundle extends Bundle
{
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass(new RegisterProtonHandlersPass());
    }

    public function boot(): void
    {
        parent::boot();

        if ($this->container?->has('atom.bus_registrar') === true) {
            $this->container->get('atom.bus_registrar');
        }
    }
}
