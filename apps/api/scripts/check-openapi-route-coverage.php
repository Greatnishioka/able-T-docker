<?php

declare(strict_types=1);

/**
 * Ensure every application API route has a generated OpenAPI operation.
 */
$root = dirname(__DIR__);
$specPath = $root.'/storage/api-docs/api-docs.json';

if (! is_file($specPath)) {
    fwrite(STDERR, "OpenAPI spec was not found at {$specPath}.\n");
    fwrite(STDERR, "Run `php artisan l5-swagger:generate` before this check.\n");
    exit(1);
}

$routesJson = shell_exec('php artisan route:list --json 2>&1');

if (! is_string($routesJson) || trim($routesJson) === '') {
    fwrite(STDERR, "Failed to read Laravel routes via `php artisan route:list --json`.\n");
    exit(1);
}

try {
    /** @var mixed $routes */
    $routes = json_decode($routesJson, true, flags: JSON_THROW_ON_ERROR);
} catch (JsonException $e) {
    fwrite(STDERR, "Failed to parse Laravel route list JSON: {$e->getMessage()}\n");
    fwrite(STDERR, $routesJson."\n");
    exit(1);
}

try {
    /** @var mixed $spec */
    $spec = json_decode((string) file_get_contents($specPath), true, flags: JSON_THROW_ON_ERROR);
} catch (JsonException $e) {
    fwrite(STDERR, "Failed to parse OpenAPI spec JSON: {$e->getMessage()}\n");
    exit(1);
}

if (! is_array($routes) || ! is_array($spec) || ! isset($spec['paths']) || ! is_array($spec['paths'])) {
    fwrite(STDERR, "Route list or OpenAPI spec has an unexpected shape.\n");
    exit(1);
}

$documentedOperations = documentedOperationKeys($spec['paths']);
$expectedOperations = expectedApplicationApiOperations($routes);
$missing = [];

foreach ($expectedOperations as $operationKey => $operationDisplay) {
    if (! in_array($operationKey, $documentedOperations, true)) {
        $missing[] = $operationDisplay;
    }
}

if ($missing !== []) {
    sort($missing);
    fwrite(STDERR, "OpenAPI documentation is missing for these API routes:\n");

    foreach ($missing as $operation) {
        fwrite(STDERR, "  - {$operation}\n");
    }

    fwrite(STDERR, "\nAdd the missing operations under docs/openapi, then run `php artisan l5-swagger:generate`.\n");
    exit(1);
}

echo sprintf("OpenAPI route coverage OK (%d API operations documented).\n", count($expectedOperations));

/**
 * @param  array<int, array<string, mixed>>  $routes
 * @return array<string, string>
 */
function expectedApplicationApiOperations(array $routes): array
{
    $operations = [];

    foreach ($routes as $route) {
        $uri = $route['uri'] ?? null;
        $method = $route['method'] ?? null;
        $action = $route['action'] ?? null;

        if (! is_string($uri) || ! is_string($method) || ! is_string($action)) {
            continue;
        }

        if (! str_starts_with($uri, 'api/') || ! str_starts_with($action, 'App\\Http\\Actions\\')) {
            continue;
        }

        foreach (explode('|', $method) as $singleMethod) {
            $singleMethod = strtoupper($singleMethod);

            if ($singleMethod === 'HEAD') {
                continue;
            }

            $path = '/'.trim($uri, '/');
            $operationDisplay = $singleMethod.' '.$path;
            $operations[operationKey($singleMethod, $path)] = $operationDisplay;
        }
    }

    ksort($operations);

    return $operations;
}

/**
 * @param  array<string, mixed>  $paths
 * @return list<string>
 */
function documentedOperationKeys(array $paths): array
{
    $httpMethods = ['get', 'post', 'put', 'patch', 'delete', 'options', 'head'];
    $operations = [];

    foreach ($paths as $path => $pathItem) {
        if (! is_string($path) || ! is_array($pathItem)) {
            continue;
        }

        foreach ($httpMethods as $method) {
            if (array_key_exists($method, $pathItem)) {
                $operations[] = operationKey(strtoupper($method), $path);
            }
        }
    }

    $operations = array_values(array_unique($operations));
    sort($operations);

    return $operations;
}

function operationKey(string $method, string $path): string
{
    return strtoupper($method).' '.normalizePathParameters($path);
}

function normalizePathParameters(string $path): string
{
    return (string) preg_replace('/\{[^\/}]+\}/', '{}', '/'.trim($path, '/'));
}
