default: help

# Every target runs in the php container (docker-compose.yml). PHP_VERSION
# picks the PHP to run on, e.g. `PHP_VERSION=8.2 make build check`; each
# version has its own image, phalcon-bootstrap:php<version>.
PHP_VERSION ?= 8.5
export PHP_VERSION

RUN = docker compose run --rm php

help: ## help information about make commands
	@grep -E '^[a-z.A-Z0-9_-]+:.*?## .*$$' $(MAKEFILE_LIST) | sort | awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-12s\033[0m %s\n", $$1, $$2}'

build: ## builds the php image for PHP_VERSION (default 8.5)
	@docker compose build php

install: ## installs the Composer dependencies
	@$(RUN) composer install --no-interaction --no-progress

update: ## updates the Composer dependencies
	@$(RUN) composer update --no-interaction --no-progress

shell: ## opens a shell in the php container
	@$(RUN) bash

test: install ## runs the unit and integration suites
	@$(RUN) sh -c 'vendor/bin/codecept clean && vendor/bin/codecept build && vendor/bin/codecept run -f'

coverage: install ## runs the suites with coverage (pcov), written to tests/_output
	@$(RUN) sh -c 'vendor/bin/codecept clean && vendor/bin/codecept build && php -d pcov.enabled=1 vendor/bin/codecept run --coverage --coverage-xml --coverage-text'

lint: install ## checks the code style (php-cs-fixer, no changes)
	@$(RUN) vendor/bin/php-cs-fixer fix --diff --dry-run

fix: install ## fixes the code style
	@$(RUN) vendor/bin/php-cs-fixer fix

psalm: install ## runs static analysis
	@$(RUN) vendor/bin/psalm --no-cache

check: lint psalm test ## runs every check CI runs

.PHONY: help build install update shell test coverage lint fix psalm check
