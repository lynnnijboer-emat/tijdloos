---
name: solid-principles
description: "Enforces SOLID principles across PHP (Laravel) and TypeScript (Vue) code. Activates when creating classes, services, controllers, composables, components, or reviewing architecture and design decisions."
---

# SOLID Principles

## When to Apply

Activate this skill when:

- Creating or modifying PHP classes, services, or controllers
- Creating or modifying Vue components, composables, or stores
- Making architectural or design decisions
- Reviewing code for maintainability and extensibility

## Single Responsibility Principle (SRP)

Every class, component, and composable should have exactly one reason to change.

### PHP

- Controllers handle HTTP only: validate, delegate, respond.
- Create dedicated Action or Service classes for business logic.
- Models define relationships, scopes, casts, and accessors — not business logic.
- Form Requests handle validation. Do not validate in controllers.
- One job, one task. Do not chain unrelated work in a single Job.

```php
// Wrong: controller does everything
class OrderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([...]);
        $order = Order::create($validated);
        $order->calculateTotals();
        Mail::to($order->user)->send(new OrderConfirmation($order));
        return response()->json($order);
    }
}

// Correct: controller delegates
class OrderController extends Controller
{
    public function store(StoreOrderRequest $request, CreateOrderAction $action): JsonResponse
    {
        $order = $action->execute($request->validated());
        return response()->json($order);
    }
}
```

### Vue / TypeScript

- Components render UI. Extract logic into composables.
- Composables encapsulate one concern (auth, form, timer — not all three).
- Pinia stores manage one domain of state.

```vue
<!-- Wrong: component does data fetching, formatting, and rendering -->
<script setup lang="ts">
import { ref, onMounted } from 'vue'

const users = ref([])
const formatted = ref([])

onMounted(async () => {
    const res = await fetch('/api/users')
    users.value = await res.json()
    formatted.value = users.value.map(u => ({
        ...u,
        displayName: `${u.first} ${u.last}`,
    }))
})
</script>

<!-- Correct: composable handles data, component renders -->
<script setup lang="ts">
import { useUsers } from '@/composables/useUsers'

const { users, isLoading } = useUsers()
</script>
```

## Open/Closed Principle (OCP)

Code should be open for extension, closed for modification.

### PHP

- Use interfaces and abstract classes so new behavior can be added via new implementations.
- Use Laravel's pipeline, middleware, and event/listener patterns instead of adding conditionals.
- Prefer strategy pattern over switch/if chains.

```php
// Wrong: modifying existing code for each new export format
class ReportExporter
{
    public function export(string $format, Report $report): string
    {
        return match ($format) {
            'pdf' => $this->exportPdf($report),
            'csv' => $this->exportCsv($report),
            // Must edit this class for every new format
        };
    }
}

// Correct: implement new formats without touching existing code
interface ReportExporter
{
    public function export(Report $report): string;
}

class PdfReportExporter implements ReportExporter
{
    public function export(Report $report): string { /* ... */ }
}

class CsvReportExporter implements ReportExporter
{
    public function export(Report $report): string { /* ... */ }
}
```

### Vue / TypeScript

- Use props and slots to make components extensible without modification.
- Use provide/inject for cross-cutting concerns.
- Composables should accept configuration, not hardcode behavior.

```vue
<!-- Correct: extensible via slots and props -->
<template>
    <div :class="containerClass">
        <slot name="header" />
        <slot />
        <slot name="footer" />
    </div>
</template>
```

## Liskov Substitution Principle (LSP)

Subtypes must be substitutable for their base types without breaking behavior.

### PHP

- Overridden methods must accept the same (or wider) parameters and return the same (or narrower) types.
- Never throw unexpected exceptions in subclasses.
- Respect parent class contracts and return type hints.

```php
// Wrong: subclass breaks parent contract
class CacheStore
{
    public function get(string $key): mixed { /* ... */ }
}

class NullCacheStore extends CacheStore
{
    public function get(string $key): mixed
    {
        throw new \RuntimeException('Not supported'); // Breaks LSP
    }
}

// Correct: subclass fulfills the contract
class NullCacheStore extends CacheStore
{
    public function get(string $key): mixed
    {
        return null; // Valid: returns a value as expected
    }
}
```

### Vue / TypeScript

- Component variants must accept the same props interface as the base.
- A composable returning `UseCounterReturn` must always return that full shape.

## Interface Segregation Principle (ISP)

No client should be forced to depend on methods it does not use.

### PHP

- Prefer small, focused interfaces over large ones.
- Split fat interfaces into role-specific ones.

```php
// Wrong: one interface for everything
interface UserRepository
{
    public function find(int $id): User;
    public function create(array $data): User;
    public function delete(int $id): void;
    public function generateReport(): Report;
    public function sendNotification(User $user): void;
}

// Correct: segregated interfaces
interface ReadableUserRepository
{
    public function find(int $id): User;
}

interface WritableUserRepository
{
    public function create(array $data): User;
    public function delete(int $id): void;
}
```

### Vue / TypeScript

- Define focused TypeScript interfaces. Do not pass entire models when only a few fields are needed.
- Component props should only require what the component actually uses.

```typescript
// Wrong: component receives entire User but only needs name
interface Props {
    user: User
}

// Correct: component receives only what it needs
interface Props {
    userName: string
    userAvatar?: string
}
```

## Dependency Inversion Principle (DIP)

High-level modules should depend on abstractions, not concrete implementations.

### PHP

- Type-hint interfaces in constructors, not concrete classes.
- Bind interfaces to implementations in service providers.
- Use Laravel's service container for dependency injection.

```php
// Wrong: depends on concrete class
class OrderService
{
    public function __construct(
        private StripePaymentGateway $gateway,
    ) {}
}

// Correct: depends on abstraction
class OrderService
{
    public function __construct(
        private PaymentGateway $gateway,
    ) {}
}

// In AppServiceProvider:
$this->app->bind(PaymentGateway::class, StripePaymentGateway::class);
```

### Vue / TypeScript

- Composables should accept dependencies via parameters, not import them directly when the dependency may vary.
- Use provide/inject for shared services.

```typescript
// Correct: injectable dependency
export function usePayment(gateway: PaymentGateway): UsePaymentReturn {
    // ...
}
```

## Enforcement Checklist

When reviewing or writing code, verify:

- [ ] Each class/component/composable has a single responsibility
- [ ] New features can be added without modifying existing code (prefer composition)
- [ ] Subclasses/implementations honor their parent/interface contracts
- [ ] Interfaces are small and focused
- [ ] Dependencies point toward abstractions, not implementations
- [ ] Controllers are thin — delegate to Actions/Services
- [ ] Vue components are presentational — logic lives in composables
- [ ] TypeScript interfaces match actual usage (no oversized types)
