# Raccourcis du projet. « make » seul affiche cette aide.
# Les contrôles et les tests tournent dans des conteneurs à part (compose.yaml, profil « tests »), sans toucher à la
# base de développement. La CI lance les mêmes commandes sans Docker : make lint test EXEC= NODE=
PHP = docker compose exec -u www-data php
COMPOSE_TESTS = docker compose --profile tests
EXEC = $(COMPOSE_TESTS) exec -T tests
NODE = $(COMPOSE_TESTS) exec -T node

.DEFAULT_GOAL := aide
.PHONY: aide install demo styles up down sh console prepare lint lint-php lint-front test test-php test-front fix deploie console-prod

aide: ## Affiche cette aide
	@grep -hE '^[a-z-]+:.*## ' $(MAKEFILE_LIST) | awk -F ':.*## ' '{printf "  %-14s %s\n", $$1, $$2}'

install: ## Premier lancement : réglages, dépendances, clés de l'API, base de données, styles
	test -f .env || cp .env.example .env
	test -f .env.local || cp .env.example .env.local
	docker compose up -d --build --wait
	$(PHP) composer install --no-interaction
	$(PHP) php bin/console lexik:jwt:generate-keypair --skip-if-exists
	$(PHP) php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
	$(PHP) php bin/console sass:build

demo: ## Vide la base locale et la remplit avec la boutique de démonstration (demande confirmation)
	$(PHP) php bin/console doctrine:fixtures:load

styles: ## Recompile les styles à chaque changement
	$(PHP) php bin/console sass:build --watch

up: ## Démarre le site en local : http://localhost:8088
	docker compose up -d --wait

down: ## Arrête l'environnement local
	docker compose --profile tests down

sh: ## Ouvre un terminal dans le conteneur PHP
	$(PHP) bash

console: ## Lance une commande Symfony : make console c="debug:router"
	$(PHP) php bin/console $(c)

prepare: ## Démarre les conteneurs de contrôle et installe leurs dépendances
	$(if $(EXEC),$(COMPOSE_TESTS) up -d --wait --quiet-pull tests node)
	$(EXEC) composer install --no-interaction --no-progress --quiet
	$(NODE) npm ci --no-audit --no-fund --silent

lint: lint-php lint-front ## Tous les contrôles de qualité

lint-php: ## PHPStan, style du code, gabarits, configuration, failles connues des dépendances
	$(EXEC) composer validate --strict --no-check-publish
	$(EXEC) composer audit
	$(EXEC) php bin/console cache:warmup --env=test -q
	$(EXEC) vendor/bin/phpstan analyse --memory-limit=1G --no-progress
	$(EXEC) vendor/bin/php-cs-fixer fix --dry-run --diff
	$(EXEC) php bin/console lint:container
	$(EXEC) php bin/console lint:twig templates
	$(EXEC) php bin/console lint:yaml config translations compose.yaml compose.prod.yaml

lint-front: ## Styles : jetons, nommage BEM, encapsulation des blocs, taille des feuilles
	$(NODE) npm run --silent lint

test: test-php test-front ## Tous les tests

test-php: ## PHPUnit, sur une base neuve construite par les migrations, puis code et base comparés
	$(EXEC) php bin/console doctrine:database:create --if-not-exists --env=test -q
	$(EXEC) php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration --env=test -q
	$(EXEC) php bin/console doctrine:schema:validate --env=test
	$(EXEC) php bin/console lexik:jwt:generate-keypair --skip-if-exists --env=test -q
	$(EXEC) php bin/console sass:build --env=test -q
	$(EXEC) php bin/phpunit

test-front: ## Vitest : logique des contrôleurs Stimulus
	$(NODE) npm test --silent

fix: ## Corrige le style du code PHP
	$(EXEC) vendor/bin/php-cs-fixer fix

# Production (VPS) : lancé depuis ce PC. Prérequis : alias SSH « greengoodies », gh connecté.
deploie: ## Met en ligne origin/main (CI verte exigée, sauvegarde avant, contrôle après) ; SECOURS=1 : tests sur ce PC
	scripts/deploie.sh

console-prod: ## Commande Symfony sur le site en ligne : make console-prod c="doctrine:migrations:status"
	ssh -t greengoodies 'cd /var/www/greengoodies && docker compose -f compose.prod.yaml exec php php bin/console $(c)'
