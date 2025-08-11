.PHONY:  check_dir create_env create_db create_db_user make-dns update_caddy compose_deploy migrate_db stage_raffle


REPO_NAME := cr.yandex/crpldn46qe0f228827ui
IMAGE_NAME := 2025-adv-mars-petcare-13-royal-canin-v-petshop-2
IMAGE_TAG := $(CI_COMMIT_SHORT_SHA)-$(CI_COMMIT_BRANCH)
CADDYFILE_PATH := /opt/caddy/Caddyfile
PROJECT_DIR := /var/www/docker/$(PROJECT_NAME)
DOCKEFILE_PATH := $(PROJECT_DIR)/docker/php/Dockerfile
DOMAIN_NAME := $(DOMAIN_NAME)
IP_ADDR := $(IP_ADDR)
CONTAINER_NAME := royal-canin-v-petshop-2-$(CI_COMMIT_BRANCH)
DBS_NAME := $(DB_NAME)
DBS_USER := $(DB_USER)
DBS_PASSWORD := $(DB_PASSWORD)
DNS_ZONE := "mnbvcx.ru"
CADDY_CONTAINER_NAME := caddy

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

	git checkout $(CI_COMMIT_BRANCH)
	git pull origin $(CI_COMMIT_BRANCH)
	rsync -au ./ /var/www/docker/$(PROJECT_NAME)

	@if [ -f "$(PROJECT_DIR)/.env" ]; then \
		echo ".env file exist, removing"; \
		rm $(PROJECT_DIR)/.env; \
	fi
	cd $(PROJECT_DIR) && \
	echo "CONTAINER_NAME=$(CONTAINER_NAME)" > .env && \
	echo "BACKEND_IMAGE=$(REPO_NAME)/$(IMAGE_NAME):$(IMAGE_TAG)" >> .env && \
	echo "HOSTNAME=$(CONTEXT)" >> .env && \
	export IAM_TOKEN_JSON=`curl --silent --header "Metadata-Flavor: Google" http://169.254.169.254/computeMetadata/v1/instance/service-accounts/default/token` && \
	export TOKEN=`echo $(IAM_TOKEN_JSON) | jq -rMc '.access_token'` && \
	curl --silent --header "Authorization: Bearer $(TOKEN)" https://payload.lockbox.api.cloud.yandex.net/lockbox/v1/secrets/$(SECRET_ID)/payload && \
	export SECRET_JSON=`curl --silent --header "Authorization: Bearer $(TOKEN)" https://payload.lockbox.api.cloud.yandex.net/lockbox/v1/secrets/$(SECRET_ID)/payload` && \
	export VALUE_OF_MY_SECRET=`echo $(SECRET_JSON) | jq -rMc '.entries[] | select(.key | contains("DB_PASSWORD_PROD")) | .textValue'` && \
	cd $(PROJECT_DIR)/project && \
	echo "MARIADB_HOST=rc1d-jjtuh9dd05eck7qt.mdb.yandexcloud.net" >> .env && \
	echo "MARIADB_DATABASE=$(DBS_NAME)" >> .env && \
	echo "MARIADB_USER=$(DBS_USER)" >> .env && \
	echo "MARIADB_PASSWORD=$(VALUE_OF_MY_SECRET)" >> .env && \
	echo "MARIADB_SSL=yes" >> .env && \
	echo "DADATA_TOKEN=$(DADATA_TOKEN)" >> .env && \
	echo "GRAYLOG_HOST=158.160.139.122" >> .env && \
	echo "GRAYLOG_PORT=12201" >> .env && \
	echo "GRAYLOG_SOURCE=$(CONTAINER_NAME)" >> .env && \
	echo "TELEGRAM_LOG_BOT_TOKEN=$(TELEGRAM_LOG_BOT_TOKEN)" >> .env && \
	echo "STICKER_RECEIPT_APPROVED=$(STICKER_RECEIPT_APPROVED)" >> .env && \
	echo "STICKER_RECEIPT_REJECTED=$(STICKER_RECEIPT_REJECTED)" >> .env && \
	echo "STICKER_PETCOINS_COUNT=$(STICKER_PETCOINS_COUNT)" >> .env && \
	echo "STICKER_PRIZE=$(STICKER_PRIZE)" >> .env

create_db:
	/home/gitlab-runner/yandex-cloud/bin/yc managed-mysql database create $(DBS_NAME) --cluster-id c9qhb2purs09ftfug5qn

create_db_user: create_db
	/home/gitlab-runner/yandex-cloud/bin/yc managed-mysql user create $(DBS_USER) --cluster-id c9qhb2purs09ftfug5qn --password $(DBS_PASSWORD) && \
	/home/gitlab-runner/yandex-cloud/bin/yc managed-mysql user grant-permission "$(DBS_USER)""  --cluster-id c9qhb2purs09ftfug5qn  --database $(DBS_NAME) --permissions ALL

registry_login:
	docker login -u $(CI_REGISTRY_USER) -p $(CI_REGISTRY_PASSWORD) $(CI_REGISTRY)
	echo $(OAUTH_TOKEN) | docker login --username oauth --password-stdin cr.yandex

backend-build: create_env
	cd $(PROJECT_DIR) && \
	docker build -f $(DOCKEFILE_PATH) --platform=linux/amd64 -t $(REPO_NAME)/$(IMAGE_NAME):$(IMAGE_TAG) .

push: registry_login
	docker push $(REPO_NAME)/$(IMAGE_NAME):$(IMAGE_TAG)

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
		echo "${DOMAIN_NAME}.${DNS_ZONE} {" >>${CADDYFILE_PATH}; \
		echo "    reverse_proxy ${CONTAINER_NAME}:80" >>${CADDYFILE_PATH}; \
		echo "}" >>${CADDYFILE_PATH}; \
		docker restart ${CADDY_CONTAINER_NAME}; \
		echo "${DOMAIN_NAME} added to Caddy."; \
	fi

backend-deploy: registry_login
	@echo "Starting deployment..."
	git checkout $(CI_COMMIT_BRANCH)
	git pull origin $(CI_COMMIT_BRANCH)
	rsync -au ./ /var/www/docker/$(PROJECT_NAME)
	echo "$(CONTAINER_NAME) is starting..."
	docker pull $(REPO_NAME)/$(IMAGE_NAME):$(IMAGE_TAG)
	cd $(PROJECT_DIR) && docker compose -f docker-compose.yml up -d --remove-orphans
	@echo "Deployment completed"

migrate_db:
	cd /var/www/docker/$(PROJECT_NAME) && \
	docker compose exec -T php php yii migrate --interactive=0
	cd /var/www/docker/$(PROJECT_NAME) && chmod 777 web/assets
	cd /var/www/docker/$(PROJECT_NAME) && chmod 777 web/uploads
	cd /var/www/docker/$(PROJECT_NAME) && chmod 777 web/uploads/report

stage_raffle:
	cd /var/www/docker/$(PROJECT_NAME) && \
	docker compose exec -T php php yii raffles/raffle