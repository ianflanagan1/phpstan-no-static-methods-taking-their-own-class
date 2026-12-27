<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoStaticMethodsTakingTheirOwnClass\Tests;

use IanFlanagan\PhpstanRules\NoStaticMethodsTakingTheirOwnClass\NoStaticMethodsTakingTheirOwnClassRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoStaticMethodsTakingTheirOwnClassRule>
 */
final class NoStaticMethodsTakingTheirOwnClassRuleTest extends RuleTestCase
{
    private const string DATA = 'IanFlanagan\PhpstanRules\NoStaticMethodsTakingTheirOwnClass\Tests\data\\';

    public function test_a_static_method_that_takes_a_value_of_its_own_class_is_reported(): void
    {
        $this->analyse([__DIR__ . '/data/reported.php'], [
            self::takesOwn('Money', 'plus', 'a', 13),
            self::takesOwn('Money', 'times', 'money', 18),
            self::takesOwn('Money', 'pence', 'money', 23),
            self::takesOwn('Items', 'first', 'items', 47),
            self::takesOwn('Items', 'size', 'items', 55),
            self::takesOwn('Suit', 'isRed', 'suit', 66),
            self::takesOwn('Shape', 'area', 'shape', 74),
        ]);
    }

    public function test_a_static_method_no_value_of_the_class_can_always_be_the_receiver_of_is_allowed(): void
    {
        $this->analyse([__DIR__ . '/data/allowed.php'], []);
    }

    /**
     * @return array{string, int, string}
     */
    private static function takesOwn(string $class, string $method, string $parameter, int $line): array
    {
        $className = self::DATA . $class;

        return [
            "The static method `{$method}()` takes `\${$parameter}`, a value of its own class `{$className}`, so it acts on a value that already exists.",
            $line,
            "Make it an instance method, read `\${$parameter}` as `\$this`, and call it as `\${$parameter}->{$method}()`.",
        ];
    }

    #[Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../rules.neon'];
    }

    #[Override]
    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(NoStaticMethodsTakingTheirOwnClassRule::class);
    }
}
