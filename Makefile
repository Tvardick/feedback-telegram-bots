.PHONY: help setup install configure deploy migrate seed start clean test console feature-test unit-test update-data

# ============================================
# HELP
# ============================================
help: ## Show this help message
	@echo ''
	@echo '📋 Available commands:'
	@echo ''
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-20s\033[0m %s\n", $$1, $$2}'
	@echo ''

# ============================================
# SETUP & INSTALLATION
# ============================================
setup: ## Complete setup for new environment (install + configure + deploy)
	@echo "🚀 Starting complete setup..."
	@make install
	@make configure
	@make deploy
	@echo "✅ Setup complete! Your application is ready."

install: ## Install dependencies (Composer & NPM)
	@echo "📦 Installing dependencies..."
	@composer install --no-interaction --prefer-dist --optimize-autoloader
	@if [ -f "package.json" ]; then npm install; fi
	@echo "✅ Dependencies installed"

configure: ## Run interactive configuration wizard
	@echo "⚙️  Starting configuration wizard..."
	@php artisan app:setup
	@echo "✅ Configuration complete"

deploy: ## Deploy application (migrate + seed + storage link)
	@echo "🚀 Deploying application..."
	@make migrate
	@make seed
	@make storage-link
	@echo "✅ Deployment complete"

# ============================================
# DATABASE
# ============================================
migrate: ## Run database migrations
	@echo "📊 Running migrations..."
	@php artisan migrate --force
	@echo "✅ Migrations complete"

migrate-fresh: ## Fresh migration (drops all tables)
	@echo "⚠️  Running fresh migrations (all data will be lost)..."
	@php artisan migrate:fresh --force
	@echo "✅ Fresh migrations complete"

seed: ## Fill database with button data
	@echo "🌱 Seeding database..."
	@php artisan app:fill-database
	@echo "✅ Seeding complete"

update-data: ## Refresh migrations and seed data (legacy command)
	@echo "⚠️  Refreshing database..."
	@php artisan migrate:refresh --force
	@php artisan app:fill-database
	@echo "✅ Database refreshed"

# ============================================
# APPLICATION
# ============================================
start: ## Start local development server
	@echo "🌐 Starting development server..."
	@php artisan serve

key-generate: ## Generate new application key
	@php artisan key:generate --force

storage-link: ## Create symbolic link for storage
	@php artisan storage:link

cache-clear: ## Clear all caches
	@php artisan cache:clear
	@php artisan config:clear
	@php artisan route:clear
	@php artisan view:clear

optimize: ## Optimize application for production
	@php artisan config:cache
	@php artisan route:cache
	@php artisan view:cache

# ============================================
# TELEGRAM
# ============================================
webhook-set: ## Set Telegram webhooks
	@echo "🔗 Setting webhooks..."
	@php artisan telegram:set-webhook
	@echo "✅ Webhooks set"

webhook-info: ## Get webhook info
	@php artisan telegram:webhook-info

# ============================================
# QUEUE
# ============================================
queue-work: ## Start queue worker
	@php artisan queue:work --tries=3 --timeout=90

queue-restart: ## Restart queue workers
	@php artisan queue:restart

queue-failed: ## List failed queue jobs
	@php artisan queue:failed

# ============================================
# TESTING
# ============================================
test: ## Run all tests
	@php artisan test

unit-test: ## Run unit tests with stop-on-failure
	@php artisan test --testsuite=Unit --stop-on-failure

feature-test: ## Run feature tests
	@php artisan test --testsuite=Feature

test-coverage: ## Run tests with coverage report
	@php artisan test --coverage

# ============================================
# CODE QUALITY
# ============================================
lint: ## Run Laravel Pint code style fixer
	@./vendor/bin/pint

lint-check: ## Check code style without fixing
	@./vendor/bin/pint --test

stan: ## Run PHPStan static analysis
	@./vendor/bin/phpstan analyse

ide-helper: ## Generate IDE helper files
	@php artisan ide-helper:generate
	@php artisan ide-helper:models --nowrite
	@php artisan ide-helper:meta

# ============================================
# DEVELOPMENT
# ============================================
console: ## Open Laravel Tinker console
	@php artisan tinker

logs: ## Tail Laravel logs
	@tail -f storage/logs/laravel.log

clean: ## Clean cache, logs, and temporary files
	@echo "🧹 Cleaning up..."
	@rm -rf storage/logs/*.log
	@rm -rf bootstrap/cache/*.php
	@php artisan cache:clear
	@php artisan config:clear
	@php artisan route:clear
	@php artisan view:clear
	@echo "✅ Cleanup complete"

fresh: ## Fresh install (clean + install + setup)
	@echo "🔄 Fresh installation..."
	@make clean
	@rm -f .env
	@make setup
	@echo "✅ Fresh installation complete"

# ============================================
# PRODUCTION
# ============================================
prod-deploy: ## Production deployment
	@echo "🚀 Deploying to production..."
	@git pull origin main
	@composer install --no-dev --optimize-autoloader
	@php artisan migrate --force
	@php artisan app:fill-database
	@php artisan config:cache
	@php artisan route:cache
	@php artisan view:cache
	@php artisan queue:restart
	@echo "✅ Production deployment complete"

prod-rollback: ## Rollback last migration
	@php artisan migrate:rollback --step=1 --force

# ============================================
# DOCKER (if needed in future)
# ============================================
docker-up: ## Start Docker containers
	@docker-compose up -d

docker-down: ## Stop Docker containers
	@docker-compose down

docker-logs: ## Show Docker logs
	@docker-compose logs -f

# ============================================
# DEFAULT
# ============================================
.DEFAULT_GOAL := help
