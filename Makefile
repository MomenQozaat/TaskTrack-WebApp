# TaskTrack shortcuts (Linux / macOS / Git Bash with make installed)
# Windows PowerShell users: use scripts/tasktrack.ps1 instead.

# Read APP_PORT (and other values) from .env when it exists
-include .env
APP_PORT ?= 8080

.PHONY: help env build up down restart logs ps health clean

help: ## Show available commands
	@echo "make env      Create .env from .env.example"
	@echo "make build    Build the Docker images"
	@echo "make up       Build and start the app, wait until healthy"
	@echo "make down     Stop and remove the containers (data is kept)"
	@echo "make restart  Restart the containers"
	@echo "make logs     Follow the logs"
	@echo "make ps       Show container status"
	@echo "make health   Call the health endpoint"
	@echo "make clean    Stop and DELETE the database volume (all tasks!)"

env: ## Create .env from .env.example (only if .env does not exist)
	@if [ -f .env ]; then echo ".env already exists"; else cp .env.example .env && echo "Created .env - change the passwords!"; fi

build: env
	docker compose build

up: env
	docker compose up -d --build --wait
	@echo "TaskTrack is running at http://localhost:$(APP_PORT)"

down:
	docker compose down

restart:
	docker compose restart

logs:
	docker compose logs -f

ps:
	docker compose ps

health:
	@curl -fsS http://localhost:$(APP_PORT)/health.php && echo

clean:
	docker compose down -v --rmi local
