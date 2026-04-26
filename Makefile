SHELL := /bin/bash
DC := docker compose
PHP := $(DC) exec php
CONSOLE := $(PHP) php bin/console

.PHONY: help up down build logs sh migrate fixtures consume cs stan test test-coverage vapid

help:
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-15s\033[0m %s\n", $$1, $$2}'

up: ## Поднять стек
	$(DC) up -d --build

down: ## Остановить стек
	$(DC) down

build: ## Пересобрать образы
	$(DC) build

logs: ## Логи
	$(DC) logs -f --tail=200

sh: ## Зайти в php-контейнер
	$(PHP) sh

migrate: ## Накатить миграции
	$(CONSOLE) doctrine:migrations:migrate --no-interaction

fixtures: ## Залить тестовые данные
	$(CONSOLE) doctrine:fixtures:load --no-interaction

consume: ## Запустить воркер вручную
	$(CONSOLE) messenger:consume async -vv

cs: ## php-cs-fixer
	$(PHP) vendor/bin/php-cs-fixer fix --dry-run --diff

cs-fix: ## php-cs-fixer (apply)
	$(PHP) vendor/bin/php-cs-fixer fix

stan: ## phpstan
	$(PHP) vendor/bin/phpstan analyse

test: ## phpunit
	$(PHP) vendor/bin/phpunit

test-coverage: ## phpunit + coverage
	$(PHP) vendor/bin/phpunit --coverage-text

vapid: ## Сгенерировать VAPID-ключи
	$(PHP) php -r 'require "vendor/autoload.php"; $$k = Minishlink\WebPush\VAPID::createVapidKeys(); echo "VAPID_PUBLIC_KEY=", $$k["publicKey"], PHP_EOL, "VAPID_PRIVATE_KEY=", $$k["privateKey"], PHP_EOL;'
