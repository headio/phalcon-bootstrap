default: help

# Every target runs in the php container (docker-compose.yml). PHP_VERSION
# picks the PHP to run on, e.g. `PHP_VERSION=8.2 make build check`; each
# version has its own image, phalcon-bootstrap:php<version>.
PHP_VERSION ?= 8.5
export PHP_VERSION

RUN = docker compose run --rm php

# One lock per PHP version: the dependencies resolve differently on 8.2 and
# 8.5, and composer.lock isn't committed (this is a library). Composer only
# reads composer.lock, so the version's lock is copied in before each run and
# back after it. install starts from that version's lock (resolving one if
# there's none yet), which also brings vendor/ in step with the version.
LOCK = composer.lock.php$(PHP_VERSION)
COMPOSER_FLAGS = --no-interaction --no-progress

help: ## help information about make commands
	@grep -E '^[a-z.A-Z0-9_-]+:.*?## .*$$' $(MAKEFILE_LIST) | sort | awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-12s\033[0m %s\n", $$1, $$2}'

build: ## builds the php image for PHP_VERSION (default 8.5)
	@docker compose build php

install: ## installs the Composer dependencies from PHP_VERSION's lock (resolves one if missing)
	@$(RUN) sh -c 'if [ -f $(LOCK) ]; then cp $(LOCK) composer.lock && composer install $(COMPOSER_FLAGS); \
		else rm -f composer.lock && composer update $(COMPOSER_FLAGS); fi && cp composer.lock $(LOCK)'

update: ## updates the Composer dependencies and PHP_VERSION's lock
	@$(RUN) sh -c 'rm -f composer.lock && composer update $(COMPOSER_FLAGS) && cp composer.lock $(LOCK)'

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
