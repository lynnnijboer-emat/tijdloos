---
name: larastan
description: "Enforces Larastan (PHPStan) level 8 static analysis on PHP code. Activates when creating or modifying PHP classes, controllers, models, requests, services, or any file in app/. Ensures type safety, nullable handling, and correct Eloquent usage."
---

# Larastan Static Analysis

## When to Apply

Activate this skill when:

- Creating or modifying any PHP file in `app/`
- Writing Eloquent queries, relationships, or model methods
- Working with request objects or authentication
- Reviewing code for type safety

## Configuration

- **Level**: 8 (strict nullable checks, union type safety, missing typehints)
- **Config file**: `phpstan.neon`
- **Run**: `vendor/bin/phpstan analyse --memory-limit=512M`
- **Composer script**: `composer analyse`

## Rules to Follow

### Always add type declarations

Every method must have parameter types and return types. Level 8 reports missing typehints as errors.

```php
// Bad
public function getUser($id)
{
    return User::find($id);
}

// Good
public function getUser(int $id): ?User
{
    return User::find($id);
}
```

### Handle nullable values explicitly

`$request->user()` returns `User|null`. Always guard against null in authenticated contexts.

```php
// Bad — PHPStan error: Cannot call method on User|null
$request->user()->update($data);

// Good
$user = $request->user() ?? abort(401);
$user->update($data);
```

### Use proper Eloquent return types

```php
// Bad — PHPStan can't infer the return type
public function posts()
{
    return $this->hasMany(Post::class);
}

// Good
public function posts(): HasMany
{
    return $this->hasMany(Post::class);
}
```

### Union types must be narrowed before use

When a variable can be multiple types, check before calling type-specific methods.

```php
// Bad — Guest doesn't have subscriptionPlan()
public function process(User|Guest $person): string
{
    return $person->subscriptionPlan()->name;
}

// Good
public function process(User|Guest $person): string
{
    if ($person instanceof User) {
        return $person->subscriptionPlan()->name;
    }

    return 'free';
}
```

### Model scopes and accessors must be protected

With `checkModelMethodVisibility: true`, local scopes and accessors must be `protected`, not `public`.

```php
// Bad
public function scopeActive(Builder $query): Builder
{
    return $query->where('active', true);
}

// Good
protected function scopeActive(Builder $query): Builder
{
    return $query->where('active', true);
}
```

### Use query builder over collection methods

Larastan's `NoUnnecessaryCollectionCall` rule flags collection methods that should be query builder methods instead.

```php
// Bad — fetches all users then filters in PHP
User::all()->where('active', true);

// Good — filters at database level
User::query()->where('active', true)->get();
```

### No env() outside config files

Larastan's `NoEnvCallsOutsideOfConfig` rule is enabled. Use `config()` instead.

```php
// Bad
$key = env('API_KEY');

// Good
$key = config('services.api.key');
```

## Verification

After modifying PHP files, always run:

```bash
vendor/bin/phpstan analyse --memory-limit=512M
```

Fix all errors before finalizing changes. Do not add ignore rules to `phpstan.neon` without approval.

## References

These reference files contain the complete Larastan 3.x documentation:

- [references/rules.md](references/rules.md) -- All Laravel-specific rules with configuration options (NoModelMake, NoUnnecessaryCollectionCall, ModelPropertyRule, OctaneCompatibilityRule, RelationExistenceRule, UnusedViewsRule, NoEnvCallsOutsideOfConfig, and more)
- [references/features.md](references/features.md) -- Laravel-specific features including Eloquent attributes, custom model builders, model factories, custom collections, model relationships, and bootstrap error reporting
- [references/custom-config-parameters.md](references/custom-config-parameters.md) -- All phpstan.neon configuration parameters (migration scanning, model property checks, config type checking, env return types, and more)
- [references/custom-types.md](references/custom-types.md) -- Custom PHPDoc types: `view-string`, `model-property`, and `collection-of`
- [references/errors-to-ignore.md](references/errors-to-ignore.md) -- Known Laravel patterns too dynamic for static analysis (higher order messages)
