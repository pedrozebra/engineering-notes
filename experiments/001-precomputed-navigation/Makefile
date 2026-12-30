PROFILE ?= small
SEED ?= 20270101

.PHONY: up seed test test-pure lint status down
up:
	docker compose up -d --build --wait
seed:
	docker compose run --rm php php bin/seed.php $(PROFILE) $(SEED)
test:
	docker compose run --rm -e TEST_PROFILE=$(PROFILE) php php tests/foundation.php
test-pure:
	docker compose run --rm --no-deps php php tests/foundation.php --pure
lint:
	docker compose run --rm --no-deps php sh -c 'find bin tests -type f -name "*.php" -exec php -l {} +'
status:
	docker compose ps
down:
	docker compose down
