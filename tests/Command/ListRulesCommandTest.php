<?php

namespace Fedale\AccessControlBundle\Tests\Command;

use Fedale\AccessControlBundle\Command\ListRulesCommand;
use Fedale\AccessControlBundle\Tests\Fixtures\InMemoryRuleProvider;
use Fedale\AccessControlBundle\Tests\Fixtures\RuleFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

#[CoversClass(ListRulesCommand::class)]
final class ListRulesCommandTest extends TestCase
{
    use RuleFactory;

    public function testListsRulesFromTheProvider(): void
    {
        $command = new ListRulesCommand(new InMemoryRuleProvider([
            $this->makeRule(path: '^/admin', allow: false, roles: ['ROLE_ADMIN'], id: 1),
            $this->makeRule(path: '^/public', allow: true, id: 2),
        ]));

        $tester = new CommandTester($command);
        $tester->execute([]);

        $tester->assertCommandIsSuccessful();

        $output = $tester->getDisplay();
        self::assertStringContainsString('^/admin', $output);
        self::assertStringContainsString('ROLE_ADMIN', $output);
        self::assertStringContainsString('deny', $output);
        self::assertStringContainsString('^/public', $output);
        self::assertStringContainsString('allow', $output);
    }

    public function testWarnsWhenNoRules(): void
    {
        $command = new ListRulesCommand(new InMemoryRuleProvider([]));

        $tester = new CommandTester($command);
        $tester->execute([]);

        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('No access-control rules found', $tester->getDisplay());
    }
}
