---
name: openapi-route-coverage
description: Check that Laravel API routes have generated OpenAPI/Swagger operations, especially before push. Use when adding or reviewing API routes, OpenAPI docs, Swagger docs, l5-swagger annotations, or pre-push route documentation coverage.
---

# OpenAPI Route Coverage

Use this skill when API routes or Swagger/OpenAPI docs are changed.

## Workflow

1. Inspect route changes in `routes/api.php` and related `App\Http\Actions`.
2. Add or update OpenAPI attributes under `docs/openapi`.
3. Generate Swagger:

```bash
php artisan l5-swagger:generate
```

4. Check route coverage:

```bash
php scripts/check-openapi-route-coverage.php
```

The script treats Laravel's `php artisan route:list --json` as the source of truth and compares application API routes against `storage/api-docs/api-docs.json`.

## Coverage Rules

- Covered routes are routes whose URI starts with `api/` and whose action starts with `App\Http\Actions\`.
- `HEAD` is ignored when the route also exposes `GET`.
- L5 Swagger UI routes, framework routes, web routes, and closures outside `App\Http\Actions` are ignored.
- Missing documentation is reported as `METHOD /api/path/{param}`.

## Pre-Push

`lefthook.yml` runs these checks in order:

```bash
php artisan l5-swagger:generate
php scripts/check-openapi-route-coverage.php
php artisan test
```

If coverage fails, add the missing OpenAPI operation and regenerate Swagger before pushing.
