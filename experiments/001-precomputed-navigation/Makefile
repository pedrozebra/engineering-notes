PROFILE ?= small
SEED ?= 20270101

.PHONY: up seed test test-pure lint status down install unit integration
up:
	mkdir -p vendor
	docker compose up -d --build --wait
seed:
	docker compose run --rm php php bin/seed.php $(PROFILE) $(SEED)
test:
	docker compose run --rm -e TEST_PROFILE=$(PROFILE) php php tests/foundation.php
test-pure:
	docker compose run --rm --no-deps php php tests/foundation.php --pure
lint:
	docker compose run --rm --no-deps php sh -c 'find bin src public tests -type f -name "*.php" -exec php -l {} +'
install:
	docker compose run --rm --no-deps php composer install --no-interaction --prefer-dist
unit:
	docker compose run --rm --no-deps php vendor/bin/phpunit --testsuite unit
integration:
	docker compose run --rm php vendor/bin/phpunit --testsuite integration
status:
	docker compose ps
down:
	docker compose down
