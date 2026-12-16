<?php

declare(strict_types=1);

namespace Atom\Command;

use Neutron\Projection\ProjectionManager;
use Neutron\Projection\Projector;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'atom:projections:rebuild',
    description: 'Rebuild all or selected Neutron read-model projections from the EventStore',
)]
final class RebuildProjectionsCommand extends Command
{
    /**
     * @param iterable<string, Projector> $projectors
     */
    public function __construct(
        private readonly ProjectionManager $projectionManager,
        private readonly iterable $projectors,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument(
            'projector',
            InputArgument::OPTIONAL,
            'Specific projector service ID or class name to rebuild (rebuilds all if omitted)',
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        /** @var string|null $target */
        $target = $input->getArgument('projector');
        $count = 0;

        foreach ($this->projectors as $key => $projector) {
            if ($target !== null && $key !== $target && $projector::class !== $target) {
                continue;
            }

            $io->text(sprintf('Rebuilding projection: <info>%s</info>', $projector::class));
            $this->projectionManager->rebuildAll($projector);
            $count++;
        }

        if ($count === 0) {
            $io->warning('No matching projectors found to rebuild.');

            return Command::FAILURE;
        }

        $io->success(sprintf('Successfully rebuilt %d projection(s).', $count));

        return Command::SUCCESS;
    }
}
