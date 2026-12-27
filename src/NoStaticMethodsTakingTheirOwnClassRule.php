<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoStaticMethodsTakingTheirOwnClass;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassMethodNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ExtendedParameterReflection;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Generic\TemplateType;

/**
 * Reports a static method with a parameter that is always a value of its own class: the method
 * acts on a value that exists, so it can be called on it. A static method is for making a value
 * from something else.
 *
 * @implements Rule<InClassMethodNode>
 */
final readonly class NoStaticMethodsTakingTheirOwnClassRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return InClassMethodNode::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $method = $node->getMethodReflection();
        $class = $node->getClassReflection();

        if (!$method->isStatic()) {
            return [];
        }

        foreach ($method->getParameters() as $parameter) {
            if (!self::isAlwaysOneOf($class, $parameter) || self::isNarrowerThan($class, $parameter)) {
                continue;
            }

            return [
                RuleErrorBuilder::message(sprintf(
                    'The static method `%s()` takes `$%s`, a value of its own class `%s`, so it acts on a value that already exists.',
                    $method->getName(),
                    $parameter->getName(),
                    $class->getDisplayName(),
                ))
                    ->identifier('noStaticMethodsTakingTheirOwnClass.parameter')
                    ->tip(sprintf(
                        'Make it an instance method, read `$%1$s` as `$this`, and call it as `$%1$s->%2$s()`.',
                        $parameter->getName(),
                        $method->getName(),
                    ))
                    ->build(),
            ];
        }

        return [];
    }

    /**
     * Whether every argument the parameter takes is one value of the class: not null, another type
     * or any number of values, none of which the method could be called on
     */
    private static function isAlwaysOneOf(ClassReflection $class, ExtendedParameterReflection $parameter): bool
    {
        $type = $parameter->getNativeType();

        return !$parameter->isVariadic()
            && $type->isObject()->yes()
            && $type->getObjectClassNames() === [$class->getName()];
    }

    /**
     * Whether the parameter takes only some of the class's values, by a type argument, such as
     * `self<int>` where a list may hold anything. PHP has no way to say that of `$this`.
     */
    private static function isNarrowerThan(ClassReflection $class, ExtendedParameterReflection $parameter): bool
    {
        foreach ($class->getTemplateTags() as $tag) {
            $argument = $parameter->getPhpDocType()->getTemplateType($class->getName(), $tag->getName());
            $accepted = $argument instanceof TemplateType ? $argument->getBound() : $argument;

            if (!$accepted->isSuperTypeOf($tag->getBound())->yes()) {
                return true;
            }
        }

        return false;
    }
}
