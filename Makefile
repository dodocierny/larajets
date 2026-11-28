.DEFAULT_GOAL := help

DC       = docker compose
APP      := docker compose exec -T app
APP_TTY  := docker compose exec app

# Shared PHP image built by the `app` service and reused by `queue` (see compose.yaml).
# `down --rmi local` skips it because the `image:` field is a custom tag, so init/reset
# remove it explicitly.
PHP_IMAGE := larajets-php

# Narrow a run: `make project-tests FILTER=ClientControllerTest`, `make project-http-flows FLOW=clients`.
FILTER ?=
FLOW   ?=

HTTP_CLIENT := docker run --rm -v "$(CURDIR)/http:/workdir" jetbrains/intellij-http-client -D --env-file http-client.env.json --env local

CERT_DIR  := docker/nginx/certs
CERT_FILE := $(CERT_DIR)/dev.crt
KEY_FILE  := $(CERT_DIR)/dev.key

PAD := $(shell printf '%70s' '')
STEP := printf "\n\033[1;37;44m$(PAD)\033[0m\n\033[1;37;44m --> STEP: %-58s \033[0m\n\033[1;37;44m$(PAD)\033[0m\n"
DONE := printf "\n\033[1;37;42m$(PAD)\033[0m\n\033[1;37;42m --> DONE: %-58s \033[0m\n\033[1;37;42m$(PAD)\033[0m\n"
APP_CONFIG := printf "\n\033[1;37;42m$(PAD)\033[0m\n\033[1;37;42m --> APP CONFIG: %-52s \033[0m\n\033[1;37;42m$(PAD)\033[0m\n"
WARNING := printf "\n\033[1;37;41m$(PAD)\033[0m\n\033[1;37;41m --> WARNING: %-55s \033[0m\n\033[1;37;41m$(PAD)\033[0m\n"
ABORT := printf "\n\033[1;37;48;5;208m$(PAD)\033[0m\n\033[1;37;48;5;208m --> ABORT: %-57s \033[0m\n\033[1;37;48;5;208m$(PAD)\033[0m\n"
CONFIRM := printf "\nType exact '\033[1myes\033[0m' to continue: "; read ans; [ "$$ans" = "yes" ] || { $(ABORT) "Aborted!"; exit 1; }
GUARD_PRODUCTION := RESOLVED_ENV=$$(grep -hE "^APP_ENV=" .env 2>/dev/null | head -1 | cut -d= -f2 | tr -d "\"'"); \
	if [ "$$RESOLVED_ENV" = "production" ] || [ "$$APP_ENV" = "production" ]; then \
		$(ABORT) "APP_ENV=production detected. This target is local-dev only."; \
		exit 1; \
	fi

# Replaces make's default plain command echo with a light-violet one, so commands stand out from their output.
define run
@printf "\033[38;5;183m%s\033[0m\n" "$(subst ",\",$(strip $(1)))"
@$(1)
endef

.PHONY: help \
        init reset show-config cert-generate \
        docker-up docker-down docker-restart docker-logs docker-ps docker-shell \
        project-lint project-phpstan project-phpcs \
        project-rector-check project-rector-fix \
        project-csfixer-check project-csfixer-fix \
        project-code-review project-tests project-http-flows project-ide-helper \
        queue-logs queue-restart

##@ General

help: ## Show this help
	@printf "\nUsage: \033[1;36mmake\033[0m \033[1;33m<target>\033[0m\n"
	@awk 'BEGIN {FS = ":.*##"} \
	     /^##@/ {sub(/^##@ */, ""); printf "\n\033[1;36m%s:\033[0m\n", $$0; next} \
	     /^[a-zA-Z0-9_-]+:.*##/ {printf "  \033[1;33m%-32s\033[0m %s\n", $$1, $$2}' \
	     $(MAKEFILE_LIST)
	@printf "\n"

.DEFAULT:
	@$(ABORT) "Unknown target: $@"
	@printf "\nRun \033[1;36mmake help\033[0m to see available targets.\n\n"
	@exit 1

##@ Project lifecycle

init: $(CERT_FILE) $(KEY_FILE) ## Wipe containers/images/volumes/vendor/caches, create .env from .env.example if missing, install deps, migrate, show config
	@$(GUARD_PRODUCTION)
	@$(WARNING) "This is VERY VERY destructive operation!"
	@printf "\n    Will drop containers, images, and volumes (\033[1mDB data\033[0m) for this project.\n"
	@printf "    Will delete \033[1mvendor/\033[0m and tool caches (packages reinstall from composer.lock).\n"
	@printf "    Will create \033[1m.env\033[0m from \033[1m.env.example\033[0m only if it does not exist.\n"
	@$(CONFIRM)
	@$(STEP) "Ensuring .env exists"
	@if [ -f .env ]; then printf "    kept existing .env\n"; else cp .env.example .env; printf "    created .env from .env.example\n"; fi
	@$(STEP) "Removing containers, images, and volumes"
	$(call run,$(DC) down -v --remove-orphans --rmi local)
	-@docker image rm -f $(PHP_IMAGE) >/dev/null 2>&1
	@$(STEP) "Building images"
	$(call run,$(DC) build)
	@$(STEP) "Starting containers"
	$(call run,$(DC) up -d --remove-orphans --scale queue=0)
	@$(STEP) "Cleaning host-bind-mounted vendor and caches"
	$(call run,$(APP) sh -c 'rm -rf vendor .php-cs-fixer.cache .phpunit.cache coverage bootstrap/cache/*.php')
	@$(STEP) "Installing composer packages"
	$(call run,$(APP) composer install)
	@$(STEP) "Generating the application key (only when APP_KEY is empty)"
	@if grep -qE "^APP_KEY=$$" .env; then $(APP) php artisan key:generate; else printf "    kept existing APP_KEY\n"; fi
	@$(STEP) "Running migrations"
	$(call run,$(APP) php artisan migrate --no-interaction)
	@$(STEP) "Starting queue worker"
	$(call run,$(DC) up -d queue)
	@$(DONE) "make init complete"
	@$(MAKE) --no-print-directory show-config

reset: $(CERT_FILE) $(KEY_FILE) ## Soft reset: drop+rebuild containers/images, composer install, migrate. Keeps volumes (DB) and .env
	@$(GUARD_PRODUCTION)
	@$(WARNING) "This will rebuild containers and images!"
	@printf "\n    Will drop containers and images for this project.\n"
	@printf "    Volumes (\033[1mDB data\033[0m) and \033[1m.env\033[0m will be preserved.\n"
	@$(CONFIRM)
	@$(STEP) "Removing containers and images (keeping volumes)"
	$(call run,$(DC) down --remove-orphans --rmi local)
	-@docker image rm -f $(PHP_IMAGE) >/dev/null 2>&1
	@$(STEP) "Building images"
	$(call run,$(DC) build)
	@$(STEP) "Starting containers"
	$(call run,$(DC) up -d --remove-orphans --scale queue=0)
	@$(STEP) "Installing composer packages"
	$(call run,$(APP) composer install)
	@$(STEP) "Running migrations"
	$(call run,$(APP) php artisan migrate --no-interaction)
	@$(STEP) "Starting queue worker"
	$(call run,$(DC) up -d queue)
	@$(DONE) "make reset complete"
	@$(MAKE) --no-print-directory show-config

show-config: ## Print URLs and DB credentials (port info comes from `docker compose port`, so containers must be up)
	@read_env() { grep -hE "^$$1=" .env 2>/dev/null | head -1 | cut -d= -f2- | tr -d "\"'"; }; \
	MAIL_INTERNAL=$$(read_env MAILPIT_WEB_PORT); MAIL_INTERNAL=$${MAIL_INTERNAL:-10204}; \
	DB_NAME_=$$(read_env DB_DATABASE);             DB_NAME_=$${DB_NAME_:-larajets_local}; \
	DB_USER_=$$(read_env DB_USERNAME);             DB_USER_=$${DB_USER_:-app}; \
	DB_PASS_=$$(read_env DB_PASSWORD);             DB_PASS_=$${DB_PASS_:-secret}; \
	WEB=$$(docker compose port nginx 80 2>/dev/null | awk -F: '{print $$NF}'); \
	WEB_TLS=$$(docker compose port nginx 443 2>/dev/null | awk -F: '{print $$NF}'); \
	DB=$$(docker compose port mariadb 3306 2>/dev/null | awk -F: '{print $$NF}'); \
	MAIL=$$(docker compose port mailpit $$MAIL_INTERNAL 2>/dev/null | awk -F: '{print $$NF}'); \
	ADM=$$(docker compose port adminer 8080 2>/dev/null | awk -F: '{print $$NF}'); \
	if [ -z "$$WEB" ]; then \
	    $(ABORT) "Containers are not running. Run 'make docker-up' first."; \
	    exit 0; \
	fi; \
	$(APP_CONFIG) "URLs and credentials read from running containers"; \
	printf "\n\033[1;32mApplication endpoints:\033[0m\n"; \
	printf "  API (HTTP):       http://localhost:%s/api/v1/status\n" "$$WEB"; \
	printf "  API (HTTPS):      https://localhost:%s/api/v1/status  (self-signed cert; browser warning is expected)\n" "$$WEB_TLS"; \
	printf "  Adminer:          http://localhost:%s/?server=mariadb&username=%s&db=%s  (password: %s)\n" "$$ADM" "$$DB_USER_" "$$DB_NAME_" "$$DB_PASS_"; \
	printf "  Mailpit UI:       http://localhost:%s\n" "$$MAIL"; \
	printf "  API docs:         http://localhost:%s/docs/  (login with a superadmin or api-doc-viewer account)\n" "$$WEB"; \
	printf "\n\033[1;32mDatabase (from host):\033[0m\n"; \
	printf "  Host:             127.0.0.1\n"; \
	printf "  Port:             %s\n" "$$DB"; \
	printf "  Database:         %s\n" "$$DB_NAME_"; \
	printf "  User:             %s\n" "$$DB_USER_"; \
	printf "  Password:         %s\n\n" "$$DB_PASS_"

# File rule: generates the cert pair only if either file is missing. Used as a
# prerequisite by init/reset/docker-up so a checkout with deleted certs still works.
$(CERT_FILE) $(KEY_FILE):
	@$(STEP) "Generating self-signed dev TLS cert (10-year, CN=larajets-local-dev)"
	@mkdir -p $(CERT_DIR)
	@openssl req -x509 -nodes -newkey rsa:2048 -days 3650 \
	    -keyout $(KEY_FILE) \
	    -out $(CERT_FILE) \
	    -subj "/CN=larajets-local-dev" \
	    -addext "subjectAltName=DNS:localhost,IP:127.0.0.1" 2>/dev/null
	@printf "    cert: %s\n    key:  %s\n" "$(CERT_FILE)" "$(KEY_FILE)"

cert-generate: ## Force-regenerate the self-signed dev TLS cert (overwrites docker/nginx/certs/*)
	@printf "Removing existing cert files...\n"
	@rm -f $(CERT_FILE) $(KEY_FILE)
	@$(MAKE) --no-print-directory $(CERT_FILE)
	@$(DONE) "Cert regenerated. Restart nginx: make docker-restart"

##@ Docker

docker-up: $(CERT_FILE) $(KEY_FILE) ## Start containers (build if needed)
	$(DC) up -d --build --remove-orphans

docker-down: ## Stop containers (keep volumes)
	$(DC) down --remove-orphans

docker-restart: ## Restart all containers
	$(DC) restart

docker-logs: ## Tail logs from all containers (Ctrl+C to exit)
	$(DC) logs -f --tail=200

docker-ps: ## List running containers: name, status, host ports (IPv6 dupes and 0.0.0.0: stripped)
	@$(DC) ps --format "table {{.Name}}\t{{.Status}}\t{{.Ports}}" | \
	    sed -E 's/0\.0\.0\.0://g; s/, \[::\]:[0-9]+->[0-9]+\/tcp//g'

docker-shell: ## Open interactive shell in the app container
	$(APP_TTY) sh

##@ Code quality

project-lint: ## Lint composer.json/lock
	$(APP) composer validate --no-check-publish

project-phpstan: ## PHPStan static analysis
	$(APP) vendor/bin/phpstan analyse --memory-limit 1024M

project-phpcs: ## PHPCS advisory checks (non-zero exit when it reports; the gate shows it as WARN)
	$(APP) vendor/bin/phpcs --report=summary

project-rector-check: ## Rector dry-run on ALL files
	$(APP) vendor/bin/rector process --dry-run

project-rector-fix: ## Rector apply on ALL files
	$(APP) vendor/bin/rector process

project-csfixer-check: ## CS Fixer dry-run with diff
	$(APP) vendor/bin/php-cs-fixer check --diff

project-csfixer-fix: ## CS Fixer apply
	$(APP) vendor/bin/php-cs-fixer fix

project-code-review: ## Full pre-commit gate: runs every check target, labels each, prints a pass/fail summary
	@failed=""; \
	$(STEP) "1/6  Lint - composer"; echo; \
	if $(MAKE) --no-print-directory project-lint; then s_lint="\033[32mPASS\033[0m"; else s_lint="\033[31mFAIL\033[0m"; failed=1; fi; \
	$(STEP) "2/6  Rector - dry-run (all files)"; echo; \
	if $(MAKE) --no-print-directory project-rector-check; then s_rector="\033[32mPASS\033[0m"; else s_rector="\033[31mFAIL\033[0m"; failed=1; fi; \
	$(STEP) "3/6  PHP-CS-Fixer - check + diff"; echo; \
	if $(MAKE) --no-print-directory project-csfixer-check; then s_csfixer="\033[32mPASS\033[0m"; else s_csfixer="\033[31mFAIL\033[0m"; failed=1; fi; \
	$(STEP) "4/6  PHPStan - static analysis"; echo; \
	if $(MAKE) --no-print-directory project-phpstan; then s_phpstan="\033[32mPASS\033[0m"; else s_phpstan="\033[31mFAIL\033[0m"; failed=1; fi; \
	$(STEP) "5/6  PHPUnit"; echo; \
	if $(MAKE) --no-print-directory project-tests; then s_phpunit="\033[32mPASS\033[0m"; else s_phpunit="\033[31mFAIL\033[0m"; failed=1; fi; \
	$(STEP) "6/6  PHPCS - advisory warning"; echo; \
	if $(MAKE) --no-print-directory project-phpcs; then s_phpcs="\033[32mPASS\033[0m"; else s_phpcs="\033[33mWARN\033[0m"; fi; \
	$(STEP) "SUMMARY"; echo; \
	printf "  Lint          %b\n" "$$s_lint"; \
	printf "  Rector        %b\n" "$$s_rector"; \
	printf "  PHP-CS-Fixer  %b\n" "$$s_csfixer"; \
	printf "  PHPStan       %b\n" "$$s_phpstan"; \
	printf "  PHPUnit       %b\n" "$$s_phpunit"; \
	printf "  PHPCS         %b\n" "$$s_phpcs"; \
	if [ -n "$$failed" ]; then $(WARNING) "Code review failed - see sections above"; exit 1; fi; \
	$(DONE) "Code review passed"

##@ Testing

project-tests: ## Run the PHPUnit suite against the test database; one class or method with FILTER=name
	$(APP) php artisan config:clear
	$(APP) vendor/bin/phpunit $(if $(FILTER),--filter '$(FILTER)')

project-http-flows: ## Run the http/flows/*.http requests against the running stack (needs the demo users); one flow with FLOW=name
	@failed=""; \
	for file in $(if $(FLOW),http/flows/$(FLOW).http,http/flows/*.http); do \
		$(STEP) "HTTP flow: $$(basename $$file .http)"; echo; \
		$(HTTP_CLIENT) "flows/$$(basename $$file)" || failed=1; \
	done; \
	if [ -n "$$failed" ]; then $(WARNING) "HTTP flows failed - see sections above"; exit 1; fi; \
	$(DONE) "HTTP flows passed"

project-ide-helper: ## Regenerate _ide_helper_models.php and the @mixin docblocks (run after every migration or new model)
	$(APP) php artisan ide-helper:models --write-mixin --dir='app/*/Model' --no-interaction

##@ Queue

queue-logs: ## Tail queue worker logs (Ctrl+C to exit)
	$(DC) logs -f --tail=200 queue

queue-restart: ## Restart the queue worker (picks up new code immediately)
	$(DC) restart queue
