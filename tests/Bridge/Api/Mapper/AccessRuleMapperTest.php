<?php

namespace Fedale\AccessControlBundle\Tests\Bridge\Api\Mapper;

use Fedale\AccessControlBundle\Bridge\Api\Exception\ApiRuleProviderException;
use Fedale\AccessControlBundle\Bridge\Api\Mapper\AccessRuleMapper;
use Fedale\AccessControlBundle\Dto\AccessRule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(AccessRuleMapper::class)]
final class AccessRuleMapperTest extends TestCase
{
    private AccessRuleMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new AccessRuleMapper();
    }

    public function testMapsCompletePayloadToAccessRule(): void
    {
        $rule = $this->mapper->map([
            'id' => 42,
            'name' => 'rule-42',
            'reason' => 'bloccato',
            'path' => '^/admin',
            'host' => 'example.com',
            'roles' => ['ROLE_ADMIN'],
            'methods' => ['GET', 'POST'],
            'ips' => ['10.0.0.1'],
            'allow' => false,
            'sort' => 3,
            'active' => true,
        ]);

        self::assertInstanceOf(AccessRule::class, $rule);
        self::assertSame(42, $rule->id);
        self::assertSame('rule-42', $rule->name);
        self::assertSame('bloccato', $rule->reason);
        self::assertSame('^/admin', $rule->path);
        self::assertSame('example.com', $rule->host);
        self::assertSame(['ROLE_ADMIN'], $rule->roles);
        self::assertSame(['GET', 'POST'], $rule->methods);
        self::assertSame(['10.0.0.1'], $rule->ips);
        self::assertFalse($rule->allow);
        self::assertSame(3, $rule->sort);
        self::assertTrue($rule->active);
    }

    public function testNullableFieldsDefaultToNullWhenMissing(): void
    {
        $rule = $this->mapper->map([
            'id' => 1,
            'name' => 'rule-1',
            'path' => '^/',
            'roles' => [],
            'methods' => [],
            'ips' => [],
            'allow' => true,
            'sort' => 0,
            'active' => true,
        ]);

        self::assertNull($rule->reason);
        self::assertNull($rule->host);
    }

    #[DataProvider('requiredFieldProvider')]
    public function testThrowsOnMissingRequiredField(string $missingField): void
    {
        $payload = [
            'id' => 7,
            'name' => 'rule-7',
            'path' => '^/',
            'roles' => [],
            'methods' => [],
            'ips' => [],
            'allow' => true,
            'sort' => 0,
            'active' => true,
        ];

        unset($payload[$missingField]);

        $this->expectException(ApiRuleProviderException::class);
        $this->expectExceptionMessageMatches('/' . preg_quote($missingField, '/') . '/');

        $this->mapper->map($payload);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function requiredFieldProvider(): iterable
    {
        foreach (['id', 'name', 'path', 'roles', 'methods', 'ips', 'allow', 'sort', 'active'] as $field) {
            yield $field => [$field];
        }
    }

    public function testWrapsInvalidPathRegexException(): void
    {
        $this->expectException(ApiRuleProviderException::class);

        $this->mapper->map([
            'id' => 1,
            'name' => 'bad-rule',
            'path' => '(',
            'roles' => [],
            'methods' => [],
            'ips' => [],
            'allow' => true,
            'sort' => 0,
            'active' => true,
        ]);
    }

    public function testWrappedExceptionKeepsOriginalAsPrevious(): void
    {
        try {
            $this->mapper->map([
                'id' => 1,
                'name' => 'bad-rule',
                'path' => '(',
                'roles' => [],
                'methods' => [],
                'ips' => [],
                'allow' => true,
                'sort' => 0,
                'active' => true,
            ]);
            self::fail('Expected ApiRuleProviderException to be thrown.');
        } catch (ApiRuleProviderException $e) {
            self::assertInstanceOf(\InvalidArgumentException::class, $e->getPrevious());
        }
    }
}
