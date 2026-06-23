.DEFAULT_GOAL := help

.PHONY: help up down restart logs ps api-generate test hooks db-reset

help:
	@printf '%s\n' 'make up            Start API, worker, web, MySQL, and Redis.'
	@printf '%s\n' 'make down          Stop the development stack.'
	@printf '%s\n' 'make logs          Follow all service logs.'
	@printf '%s\n' 'make api-generate  Generate OpenAPI and frontend TypeScript schema.'
	@printf '%s\n' 'make test          Run backend and frontend test suites.'
	@printf '%s\n' 'make hooks         Install repository Git hooks.'
	@printf '%s\n' 'make db-reset      Recreate local database data.'

up:
	docker compose up --build -d

down:
	docker compose down

restart: down up

logs:
	docker compose logs -f

ps:
	docker compose ps

api-generate:
	docker compose exec api php artisan l5-swagger:generate
	docker compose exec web npm run api:generate

test:
	docker compose exec api php artisan test
	docker compose exec web npm run ci

hooks:
	npm install

db-reset:
	docker compose down -v
	docker compose up --build -d
