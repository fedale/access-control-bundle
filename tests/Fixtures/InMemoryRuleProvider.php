<?php

namespace Fedale\AccessControlBundle\Tests\Fixtures;

use Fedale\AccessControlBundle\Contract\RuleProviderInterface;
use Fedale\AccessControlBundle\Dto\AccessRule;

/**
 * Provider di regole in-memory: usato nei test funzionali come sorgente
 * custom (provider: app.rules), in modo da non dipendere da Doctrine.
 *
 * @internal
 */
final class InMemoryRuleProvider implements RuleProviderInterface
{
    /** @param AccessRule[] $rules */
    public function __construct(private readonly array $rules)
    {
    }

    public function getRules(): iterable
    {
        return $this->rules;
    }
}
