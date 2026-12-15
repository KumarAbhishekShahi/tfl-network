# TFL Connect — common dev commands (Docker Desktop)
.PHONY: up down logs test test-quick shell db pma reset lint
up:          ## start app + DB at http://localhost:8070
	docker compose up -d --build --wait && echo "→ http://localhost:8070  (owner@example.com / ChangeMe123!)"
down:        ## stop stack
	docker compose down
logs:        ## follow app logs
	docker compose logs -f app
test:        ## run every test layer inside the app container
	docker compose exec -T app tests/run-all.sh
test-quick:  ## lint + unit tests (no Docker needed)
	tests/run-all.sh --quick
shell:       ## bash inside the app container
	docker compose exec app bash
db:          ## MariaDB shell
	docker compose exec db mariadb -uroot -proot tfl_network
pma:         ## phpMyAdmin at http://localhost:8081
	docker compose --profile tools up -d
reset:       ## DESTROY local DB volume and reinstall with demo data
	docker compose down -v && docker compose up -d --build --wait
lint:
	find connect tests -name '*.php' -not -path 'connect/assets/*' -exec php -l {} \; | grep -v 'No syntax errors' || true
