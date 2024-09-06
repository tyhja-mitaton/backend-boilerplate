.PHONY:  check_dir create_env create_db create_db_user make-dns update_caddy compose_deploy migrate_db stage_raffle

CADDYFILE_PATH := /opt/caddy/Caddyfile
PROJECT_DIR := /var/www/docker/$(PROJECT_NAME)
DOMAIN_NAME := $(DOMAIN_NAME)
IP_ADDR := $(IP_ADDR)
CONTAINER_NAME := delicados-magnit-php
DBS_NAME := $(DB_NAME)
DBS_USER := $(DB_USER)
DBS_PASSWORD := $(DB_PASSWORD)

info:
	@echo "DOMAIN_NAME: $(DOMAIN_NAME)"

check_dir:
	@if [ ! -d "$(PROJECT_DIR)" ]; then \
		echo "Directory $(PROJECT_DIR) does not exist. Creating..."; \
		echo "Waiting for 5 seconds before creating the directory..."; \
		sleep 5; \
		mkdir -p $(PROJECT_DIR)/project; \
		echo "Directory $(PROJECT_DIR) created."; \
	else \
		echo "Directory $(PROJECT_DIR) already exists. Skipping..."; \
	fi

create_env: check_dir
	@if [ -f "$(PROJECT_DIR)/.env" ]; then \
		echo ".env file exist, removing"; \
		rm $(PROJECT_DIR)/.env; \
	fi
	echo "MARIADB_HOST=rc1d-jjtuh9dd05eck7qt.mdb.yandexcloud.net" >> $(PROJECT_DIR)/.env && \
	echo "MARIADB_DATABASE=$(DBS_NAME)" >> $(PROJECT_DIR)/.env && \
	echo "MARIADB_USER=$(DBS_USER)" >> $(PROJECT_DIR)/.env && \
	echo "MARIADB_PASSWORD=$(DBS_PASSWORD)" >> $(PROJECT_DIR)/.env && \
	echo "MARIADB_SSL=yes" >> $(PROJECT_DIR)/.env

create_db:
	/home/gitlab-runner/yandex-cloud/bin/yc managed-mysql database create $(DBS_NAME) --cluster-id c9qhb2purs09ftfug5qn

create_db_user: create_db
	/home/gitlab-runner/yandex-cloud/bin/yc managed-mysql user create $(DBS_USER) --cluster-id c9qhb2purs09ftfug5qn --password $(DBS_PASSWORD) && \
	/home/gitlab-runner/yandex-cloud/bin/yc managed-mysql user grant-permission "$(DBS_USER)"  --cluster-id c9qhb2purs09ftfug5qn  --database $(DBS_NAME) --permissions ALL

make_dns:
ifndef DOMAIN_NAME
	@echo "Set DOMAIN_NAME variable."
	@exit 1
endif
	/home/gitlab-runner/yandex-cloud/bin/yc dns zone add-records --name mnbvcx --record "$(DOMAIN_NAME) 300 A $(IP_ADDR)"

update_caddy: make_dns
	if grep -q "$(DOMAIN_NAME)" "$(CADDYFILE_PATH)"; then \
		echo "Domain already exists in Caddyfile"; \
	else \
	echo "$(DOMAIN_NAME) { reverse_proxy $(CONTAINER_NAME):80 }" >> $(CADDYFILE_PATH); \
	fi

compose_deploy: create_env
	git checkout prod && \
	git pull origin prod && \
	rsync -au  ./ /var/www/docker/$(PROJECT_NAME) && \
	cd /var/www/docker/$(PROJECT_NAME) && \
	docker compose -f docker-compose-prod.yml up -d --build --remove-orphans

migrate_db:
	cd /var/www/docker/$(PROJECT_NAME) && \
	docker compose -f docker-compose-prod.yml exec -T php php yii migrate --interactive=0

stage_raffle:
	cd /var/www/docker/$(PROJECT_NAME) && \
	docker compose -f docker-compose-prod.yml exec -T php php yii raffles/raffle
