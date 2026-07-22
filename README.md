# ableT

Laravel API and Next.js web application managed as one repository.

## Development

Requirements: Docker Desktop with Docker Compose v2. The API image uses PHP 8.4,
matching the locked Laravel dependencies.

```bash
make up
make ps
```

- Web: http://localhost:3000
- API: http://localhost:8000/api
- API health check: http://localhost:8000/api/health

The first startup installs PHP and Node dependencies and runs database migrations.

## Git hooks

Git hooks are managed once at the repository root. After cloning, install them with:

```bash
make hooks
```

The Docker development stack must be running when committing or pushing. Hooks run
the API and web checks inside their respective containers.

## API schema

After changing Laravel OpenAPI definitions, generate the frontend schema:

```bash
make api-generate
```

The OpenAPI JSON is generated under `apps/api/storage/api-docs` and is mounted
read-only into the web container for type generation. The generated frontend
schema is `apps/web/src/shared/api/schema.d.ts`.

## Commands

```bash
make logs
make test
make db-reset
make down
```

## Staging deployment

The EC2 staging setup uses production Docker images built for ARM64 by GitHub
Actions. The workflow runs only when a pull request from `main` is merged into
`release/staging`.

See [EC2 staging deployment](docs/deployment/ec2-staging.md) for the EC2,
GitHub Secrets, initial deployment, rollback, and backup setup.
