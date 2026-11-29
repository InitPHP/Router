# Routing

## HTTP verb methods

Each supported method has a dedicated helper. They all share the signature
`(string $path, $handler, array $options = [])` and return the router for
chaining.

```php
$router->get('/',             $handler);
$router->post('/login',       $handler);
$router->put('/users/{id}',   $handler);
$router->patch('/users/{id}', $handler);
$router->delete('/users/{id}', $handler);
$router->options('/users',    $handler);
$router->head('/health',      $handler);
$router->any('/webhook',      $handler); // matches every HTTP method
```

`$handler` may be a closure, a `Controller@method` string, or an array — see
[Controllers](Controllers.md).

## `register()` and `add()`

`register()` (aliased as `add()`) registers a route for one or more methods. The
methods can be an array or a `|`-separated string:

```php
$router->register(['GET', 'POST'], '/search', $handler);
$router->add('GET|POST', '/search', $handler);
```

Supported methods: `GET`, `POST`, `PUT`, `DELETE`, `HEAD`, `PATCH`, `OPTIONS`,
`ANY`, `LINK`. An unsupported method throws
[`InvalidArgumentException`](Exceptions.md).

## The fluent API

Most registration methods return `$this`, so calls chain — including the
modifiers `name()`, `filter()`/`middleware()` and `pattern()`/`where()`:

```php
$router->get('/articles/{id}', 'ArticleController@show')
    ->where('id', '[0-9]+')
    ->name('articles.show')
    ->middleware(AuthMiddleware::class);
```

`name()`, `filter()` and `middleware()` apply to the **most recently registered**
route.

## How matching works

When resolving a request, the candidate routes are the routes registered for the
request method, plus all `ANY` routes, plus all `LINK` routes (see
[Static File Links](Static-File-Links.md)). When several routes match the same URL,
precedence is:

1. A matching `LINK` route, unless a route registered for the exact request
   method has the same path.
2. Routes registered for the exact request method.
3. `ANY` routes — only when no route for the exact method matches.

Within a level the most specific route wins: longer paths and more captured
parameters rank higher. So `get('/about')` answers `GET /about` even next to a
broader `any('/{page}')`, which still answers `DELETE /about`.

> **Changed in 6.0.0.** The most specific route used to win across exact-method
> and `ANY` routes, and a matching link always answered first, so `get('/about')`
> lost to `any('/{page}')` and `post('/x')` next to `link('/x')` was never reached.

`dispatch()` performs this resolution and runs the matched route;
`resolve(string $method, string $url)` returns the matched
[`Route`](API-Reference.md#route) object (or `null`) without running it.

## Inspecting registered routes

`getRoutes()` returns the registered routes as plain arrays:

```php
$all  = $router->getRoutes();      // grouped by HTTP method
$gets = $router->getRoutes('GET'); // only GET routes, keyed by path
```

Next: [Route Parameters](Route-Parameters.md).
