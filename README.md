# phpstan-no-static-methods-taking-their-own-class

A PHPStan rule that reports a static method that takes a value of its own class. Such a method acts on a value that already exists, so it can be called on it: `$bag->count($member)`, not `ImmutableBag::count($bag, $member)`. That leaves static methods for making a value from something else, such as `ImmutableBag::fromList($list)`.

## Installation

```sh
composer require --dev ianflanagan1/phpstan-no-static-methods-taking-their-own-class
```

With [phpstan/extension-installer](https://github.com/phpstan/extension-installer) the package is enabled automatically. Otherwise, include it in your `phpstan.neon`:

```neon
includes:
    - vendor/ianflanagan1/phpstan-no-static-methods-taking-their-own-class/rules.neon
```

Requires PHP 8.3+ and PHPStan 2.4+.

## What it reports

A static method, private or not, of a class, interface, trait or enum, with a parameter whose native type is that class. The identifier is `noStaticMethodsTakingTheirOwnClass.parameter`.

```php
final readonly class Money
{
    public static function plus(self $a, self $b): self   // reported: $a->plus($b)

    public function plus(self $other): self               // allowed
```

## What it allows

A parameter that couldn't always be `$this`:

- one that may be something else: `?self $price`, `self|int $price`
- any number of values: `self ...$prices`, or `@param list<self> $prices`
- an interface the class implements
- a value of another class, as in a class of functions over `Money`

And a parameter that takes only some of the class's values, by a type argument. PHP can't say that a method may be called only on a list of integers, but PHPStan can hold a parameter to it:

```php
/**
 * @template-covariant T
 */
final readonly class ImmutableList
{
    /**
     * @param self<int> $list
     */
    public static function sum(self $list): int   // allowed
```

`@param self<U> $list`, where `U` is a template type of the method with no bound narrower than the class's own, takes every list, so it is reported.

## Development

The tools come from [devbox](https://www.jetify.com/devbox) and the tasks from [Task](https://taskfile.dev):

```sh
devbox run -- task setup   # once after cloning: install the Composer dependencies and turn on the git pre-commit hook
devbox run -- task check   # PHP-CS-Fixer, PHPStan and PHPUnit, failing on any problem
```

Before each commit the hook runs `task pre-commit`, which formats with PHP-CS-Fixer, then runs PHPStan and PHPUnit. Stage everything first (`git add -A`): the hook refuses a commit that leaves changes unstaged or files untracked.

To run parallel Claude Code sessions, each in its own worktree, start each with `task agent:start` from the repository root. That needs the agent-worktrees repository checked out at `~/projects/go/agent-worktrees`; the other tasks work without it.

The test in `tests/` is built on PHPStan's `RuleTestCase`, with fixture files in `tests/data/`. The fixtures break the rule on purpose, so PHPStan and PHP-CS-Fixer skip them.

## License

MIT
