BOLD  := \033[1m
RED   := \033[31m
BLUE  := \033[34m
RESET := \033[0m

PHPUNIT := php tools/phpunit

define with_test_env
	set -a; \
	. ./.env.test; \
	set +a; \
	$(1)
endef

define stop_if_failed
	@$(1); status=$$?; \
	if [ $$status -ne 0 ]; then \
		echo ""; \
		printf "$(BOLD)$(RED)==> %s$(RESET)\n" "$(2)"; \
		echo "Command exited with status $$status"; \
		exit $$status; \
	fi
endef

define step
	@printf "\n$(BOLD)$(BLUE)==> %s$(RESET)\n" "$(1)"
endef

.PHONY: setup dev migrate migrate-check test test-check deploy docs

# TODO: install phpunit, including stubs, and set all that jazz up

setup:
	@echo "Installing project dependencies..."
	@./scripts/setup.sh

dev:
	@echo "Starting local server..."
	@./scripts/dev.sh

migrate:
	@echo "Migrating DB..."
	@./scripts/dev_migrate.sh


migrate-check:
	$(call step,Make sure we don't have unmigrated schema.)
	@echo "Running database migrations"
	$(call stop_if_failed, \
		./scripts/dev_migrate.sh,\
		Migrations were not up to date before deploying. Deploy stopped. \
	)

test:
	@$(call with_test_env,$(PHPUNIT))

test-check:
	$(call step,Make sure all tests pass.)
	@echo "Running tests..."
	$(call stop_if_failed, \
		$(call with_test_env,$(PHPUNIT)),\
		Tests failed. Deploy stopped. \
	)
	@echo "Tests completed successfully."

deploy: migrate-check test-check
	$(call step,Push code to production git repo.)
	git push

docs:
	. .venv/bin/activate && mkdocs serve
