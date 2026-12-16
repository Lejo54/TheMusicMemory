
***

* Full name: `\App\Http\Middleware\AuthenticateMyUser`

## Methods

### handle

Handle an incoming request.

```php
public handle(\Illuminate\Http\Request $request, callable $next): \Symfony\Component\HttpFoundation\Response
```

**Parameters:**

| Parameter  | Type                         | Description |
|------------|------------------------------|-------------|
| `$request` | **\Illuminate\Http\Request** |             |
| `$next`    | **callable**                 |             |

***

### isExpired

Check only expired time

```php
private isExpired(string $jwt): bool
```

**Parameters:**

| Parameter | Type       | Description |
|-----------|------------|-------------|
| `$jwt`    | **string** |             |

***
