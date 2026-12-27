.PHONY: help build up down restart logs shell-php shell-mysql composer artisan tinker migrate seed test npm db-reset radio-import radio-sync radio-logs

help:
	@echo "Mochila Docker Commands:"
	@echo ""
	@echo "Container Management:"
	@echo "  make build              - Build Docker images"
	@echo "  make up                 - Start all containers"
	@echo "  make down               - Stop all containers"
	@echo "  make restart            - Restart all containers"
	@echo "  make ps                 - Show running containers"
	@echo ""
	@echo "Logs:"
	@echo "  make logs               - View container logs"
	@echo "  make logs-follow        - Follow container logs (live)"
	@echo ""
	@echo "Backend (PHP/Laravel):"
	@echo "  make shell-php          - Open PHP container shell"
	@echo "  make artisan            - Run artisan (usage: make artisan CMD='migrate')"
	@echo "  make composer           - Run composer (usage: make composer CMD='install')"
	@echo "  make tinker             - Open Laravel tinker"
	@echo ""
	@echo "Frontend (Vue.js):"
	@echo "  make shell-frontend     - Open frontend container shell"
	@echo "  make npm                - Run npm (usage: make npm CMD='install')"
	@echo ""
	@echo "Database:"
	@echo "  make shell-mysql        - Open MySQL container shell"
	@echo "  make migrate            - Run database migrations"
	@echo "  make seed               - Run database seeders"
	@echo "  make db-reset           - Reset database (migrations + seeds)"
	@echo ""
	@echo "Radio (Icecast2 + ices2):"
	@echo "  make radio-import       - Import radio/import/* audio into the radio library"
	@echo "  make radio-sync         - Rewrite the playlist/state read by ices2"
	@echo "  make radio-logs         - Follow icecast and ices logs"
	@echo ""
	@echo "Testing & Quality:"
	@echo "  make test               - Run tests"
	@echo "  make health-check       - Check container health"
	@echo ""
	@echo "Cleanup:"
	@echo "  make clean              - Remove all containers and volumes"

build:
	docker-compose build

up:
	docker-compose up -d
	@echo "✓ Containers started"
	@echo "  - Frontend: http://localhost:5173"
	@echo "  - Admin: http://localhost:5174"
	@echo "  - Backend API: http://localhost:9502"
	@echo "  - MySQL: localhost:3307"
	@echo "  - Redis: localhost:6379"
	@echo "  - Radio: http://localhost:8000/radio.ogg"

down:
	docker-compose down

restart:
	docker-compose restart
	@echo "✓ Containers restarted"

logs:
	docker-compose logs

logs-follow:
	docker-compose logs -f

shell-php:
	docker-compose exec php sh

shell-mysql:
	docker-compose exec mysql mysql -u mochila_user -pmochila_password mochila

shell-frontend:
	docker-compose exec frontend sh

composer:
	docker-compose exec php composer $(CMD)

artisan:
	docker-compose exec php php artisan $(CMD)

tinker:
	docker-compose exec php php artisan tinker

migrate:
	docker-compose exec php php artisan migrate

seed:
	docker-compose exec php php artisan db:seed

# Con el uid del host: los discos fake que crean los tests (storage/framework/
# testing) quedan del usuario y no rompen `docker-compose build`.
test:
	docker-compose exec -u "$$(id -u):$$(id -g)" php php artisan test

npm:
	docker-compose exec frontend npm $(CMD)

radio-import:
	docker-compose exec -u www-data php php artisan radio:import

radio-sync:
	docker-compose exec -u www-data php php artisan radio:sync

radio-logs:
	docker-compose logs -f icecast ices

db-reset:
	docker-compose exec php php artisan migrate:reset
	docker-compose exec php php artisan migrate
	docker-compose exec php php artisan db:seed

ps:
	docker-compose ps

health-check:
	@echo "Checking services health...\n"
	@echo "PHP FPM:"
	@docker-compose exec php php -r "exit((int)!extension_loaded('pdo'));" && echo "✓ OK" || echo "✗ Failed"
	@echo "\nMySQL:"
	@docker-compose exec mysql mysqladmin ping -h localhost -u root -proot_password && echo "✓ OK" || echo "✗ Failed"
	@echo "\nRedis:"
	@docker-compose exec redis redis-cli ping && echo "✓ OK" || echo "✗ Failed"
	@echo "\nFrontend:"
	@docker-compose exec frontend wget --quiet --tries=1 --spider http://localhost:5173 && echo "✓ OK" || echo "✗ Failed"
	@echo "\nNginx:"
	@docker-compose exec nginx wget --quiet --tries=1 --spider http://localhost/health && echo "✓ OK" || echo "✗ Failed"

clean:
	docker-compose down -v
	@echo "✓ Containers and volumes removed"

# Development utilities
fresh:
	$(MAKE) down
	$(MAKE) up
	$(MAKE) migrate

install:
	$(MAKE) up
	$(MAKE) composer CMD='install'
	$(MAKE) npm CMD='install'
	$(MAKE) migrate

# Frontend specific
frontend-build:
	docker-compose exec frontend npm run build

frontend-dev:
	docker-compose exec frontend npm run dev

frontend-preview:
	docker-compose exec frontend npm run preview

# Backend specific
backend-build:
	$(MAKE) composer CMD='install'

# Development convenience
dev-setup:
	$(MAKE) build
	$(MAKE) up
	$(MAKE) migrate
	@echo "\n✅ Development environment ready!"
	@echo "Frontend: http://localhost:5173 (with HMR)"
	@echo "Admin: http://localhost:5174"
	@echo "Backend: http://localhost:9502"
	@echo "MySQL: localhost:3307"
	@echo "Redis: localhost:6379"