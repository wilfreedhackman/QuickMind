.PHONY: setup dev api web test lint format

setup: ## Installe tout et prépare la base locale
	docker compose up -d postgres mailpit
	cd backend && composer install && cp -n .env.example .env || true
	cd backend && php artisan key:generate && php artisan migrate --seed
	cd frontend && npm ci && cp -n .env.example .env.local || true

dev: ## Lance l'API (:8000) et le frontend (:5173)
	$(MAKE) -j2 api web

api:
	cd backend && php artisan serve

web:
	cd frontend && npm run dev

test: ## Tous les tests
	cd backend && php artisan test
	cd frontend && npm test

lint: ## Tous les contrôles statiques
	cd backend && composer lint && composer analyse
	cd frontend && npm run typecheck && npm run lint && npm run format:check

format: ## Formate le code
	cd backend && composer format
	cd frontend && npm run format
