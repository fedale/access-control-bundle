<?php

namespace Fedale\AccessControlBundle\Command;

use Fedale\AccessControlBundle\Contract\RuleProviderInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Stampa le regole "effettive" cosi come le vede il bundle, leggendole dal
 * RuleProviderInterface configurato. Sorgente-agnostico: funziona con Doctrine,
 * YAML, API o qualunque provider custom. E' di sola lettura.
 *
 * Nota: col provider Doctrine vengono elencate solo le regole attive (findActive),
 * e se la cache e' attiva si vede l'elenco materializzato in cache.
 */
#[AsCommand(
    name: 'fedale:access-control:list',
    description: 'List the effective access-control rules from the configured provider',
)]
final class ListRulesCommand extends Command
{
    public function __construct(
        private readonly RuleProviderInterface $provider,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $rows = [];

        foreach ($this->provider->getRules() as $rule) {
            $rows[] = [
                $rule->sort,
                $rule->id,
                $rule->name,
                $rule->path,
                $rule->host ?? '*',
                [] === $rule->methods ? '*' : implode(',', $rule->methods),
                [] === $rule->ips ? '*' : implode(',', $rule->ips),
                [] === $rule->roles ? '-' : implode(',', $rule->roles),
                $rule->allow ? 'allow' : 'deny',
                $rule->active ? 'yes' : 'no',
            ];
        }

        if ([] === $rows) {
            $io->warning('No access-control rules found.');

            return Command::SUCCESS;
        }

        $io->table(
            ['sort', 'id', 'name', 'path', 'host', 'methods', 'ips', 'roles', 'policy', 'active'],
            $rows,
        );

        return Command::SUCCESS;
    }
}
