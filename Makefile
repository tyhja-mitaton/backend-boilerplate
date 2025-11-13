.PHONY:  check_dir create_env create_db create_db_user make-dns update_caddy compose_deploy migrate_db stage_raffle

REPO_NAME := cr.yandex/crpldn46qe0f228827ui
IMAGE_NAME := 2025-adv-mars-petcare-16-poraduyte-pitomca-izyskannym-menyu
IMAGE_TAG := $(CI_COMMIT_SHORT_SHA)-$(CI_COMMIT_BRANCH)
CADDYFILE_PATH := /opt/caddy/Caddyfile
PROJECT_DIR := /var/www/docker/$(PROJECT_NAME)
DOCKEFILE_PATH := $(PROJECT_DIR)/project/docker/php/Dockerfile
DOMAIN_NAME := $(DOMAIN_NAME)
IP_ADDR := $(IP_ADDR)
CONTAINER_NAME := poraduyte-pitomca-izyskannym-$(CI_COMMIT_BRANCH)
DBS_NAME := $(DB_NAME)
DBS_USER := $(DB_USER)
DBS_PASSWORD := $(DB_PASSWORD)
DNS_ZONE := "mnbvcx.ru"
CADDY_CONTAINER_NAME := caddy
FNS_MASTER_TOKEN=1oBiZNM64Tf8GtgOKTdsGl1gQDVSr20YwutpfUyIbk04jBWO88ip9ZmpwIbL4SO4Y0QjmNVW5a4s7b5MlNHfmbKQHNzyfhI8FztqDSPpdiouIR4OwympQrzydwlQjSUA
JWT_KEY_PASSPHRASE=secret
JWT_KEY=bcw8yr3982bdwie@ew3849rhew@!$@#fnskdjfns
JWT_PARAMS_ID=alk422!@!4rfda#9#*23edr_l123
JWT_PARAMS_ISSUER=https://api.example.com
JWT_PARAMS_AUDIENCE=https://frontend.example.com
UNISENDER_PROJECT_API_KEY=6apqdhhz8i5dm7dexbum8riioxuded9o57jrcbho
UNISENDER_AUTH_CODE_API_KEY=6fafz8ypmzumhwk1ayk83a4xuesjj1tc8qsqsbta
COOKIE_VALIDATION=84dslvz_avzOIw23ds_bvYN275VET5xJlv_Xk
FTP_CDN_LOGIN=84316
FTP_CDN_PASSWORD=f7z3Oh^X@C
PROCHECK_TOKEN=17050.xPvdiSGAcE1bfwVfH
FNS_PROXY_USERPWD=root:98[LoR5z$%
PASSWORD_SECRET=o482ryf9n34r2093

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

	@if [ -f "$(PROJECT_DIR)/project/.env" ]; then \
		echo ".env file exist, removing"; \
		rm $(PROJECT_DIR)/project/.env; \
	fi
	cd $(PROJECT_DIR) && \
	echo "BACKEND_IMAGE=$(REPO_NAME)/$(IMAGE_NAME):$(IMAGE_TAG)" > .env && \
	echo "CONTAINER_NAME=$(CONTAINER_NAME)" >> .env && \
	cd $(PROJECT_DIR)/project && \
	echo "MARIADB_HOST=rc1d-jjtuh9dd05eck7qt.mdb.yandexcloud.net" >> .env && \
	echo "MARIADB_DATABASE=$(DBS_NAME)" >> .env && \
	echo "MARIADB_USER=$(DBS_USER)" >> .env && \
	echo "MARIADB_PASSWORD=$(DBS_PASSWORD)" >> .env && \
	echo "MARIADB_SSL=yes" >> .env && \
	echo "STICKER_PRIZE=$(STICKER_PRIZE)" >> .env && \
	echo "DADATA_TOKEN=$(DADATA_TOKEN)" >> .env && \
	echo "PASSWORD_SECRET=$(PASSWORD_SECRET)" >> .env && \
	echo "FNS_MASTER_TOKEN=$(FNS_MASTER_TOKEN)" >> .env && \
	echo "JWT_KEY_CONTENTS=$(JWT_KEY_CONTENTS)" >> .env && \
	echo "JWT_KEY_PASSPHRASE=$(JWT_KEY_CONTENTS)" >> .env && \
	echo "JWT_PARAMS_ISSUER=$(JWT_PARAMS_ISSUER)" >> .env && \
	echo "JWT_PARAMS_AUDIENCE=$(JWT_PARAMS_AUDIENCE)" >> .env && \
	echo "JWT_KEY=$(JWT_KEY)" >> .env && \
	echo "JWT_PARAMS_ID=$(JWT_PARAMS_ID)" >> .env && \
	echo "UNISENDER_PROJECT_API_KEY=$(UNISENDER_PROJECT_API_KEY)" >> .env && \
	echo "UNISENDER_AUTH_CODE_API_KEY=$(UNISENDER_AUTH_CODE_API_KEY)" >> .env && \
	echo "COOKIE_VALIDATION=$(COOKIE_VALIDATION)" >> .env && \
	echo "FTP_CDN_LOGIN=$(FTP_CDN_LOGIN)" >> .env && \
	echo "FTP_CDN_PASSWORD=$(FTP_CDN_PASSWORD)" >> .env && \
	echo "PROCHECK_TOKEN=$(PROCHECK_TOKEN)" >> .env && \
	echo "FNS_PROXY_USERPWD=$(FNS_PROXY_USERPWD)" >> .env && \
	echo "GRAYLOG_HOST=158.160.139.122" >> .env && \
	echo "GRAYLOG_PORT=12201" >> .env && \
	echo "GRAYLOG_SOURCE=$(CONTAINER_NAME)" >> .env && \
	echo "STICKER_RECEIPT_APPROVED=$(STICKER_RECEIPT_APPROVED)" >> .env && \
	echo "STICKER_RECEIPT_REJECTED=$(STICKER_RECEIPT_REJECTED)" >> .env && \
	echo "STICKER_RECEIPT_WINNER=$(STICKER_RECEIPT_WINNER)" >> .env && \
	echo "APP_DEBUG=$(APP_DEBUG)" >> .env && \
	echo "YII_ENV=$(YII_ENV)" >> .env && \
	echo "REFERENCE_CENTER_API_URL=$(REFERENCE_CENTER_API_URL)" >> .env && \
	echo "REFERENCE_CENTER_API_TOKEN=$(REFERENCE_CENTER_API_TOKEN)" >> .env && \
	echo "S3_BUCKET=$(S3_BUCKET)" >> .env && \
	echo "S3_ENDPOINT=$(S3_ENDPOINT)" >> .env && \
	echo "S3_KEY=$(S3_KEYID)" >> .env && \
	echo "S3_SECRET=$(S3_SECRETKEY)" >> .env && \
	echo "S3_FOLDER=$(S3_FOLDER)" >> .env && \
	echo "TELEGRAM_LOG_CHAT_ID=$(TELEGRAM_LOG_CHAT_ID)" >> .env && \
	echo "TELEGRAM_LOG_BOT_TOKEN=$(TELEGRAM_LOG_BOT_TOKEN)" >> .env

create_db:
	/home/gitlab-runner/yandex-cloud/bin/yc managed-mysql database create $(DBS_NAME) --cluster-id c9qhb2purs09ftfug5qn

create_db_user: create_db
	/home/gitlab-runner/yandex-cloud/bin/yc managed-mysql user create $(DBS_USER) --cluster-id c9qhb2purs09ftfug5qn --password $(DBS_PASSWORD) && \
	/home/gitlab-runner/yandex-cloud/bin/yc managed-mysql user grant-permission "$(DBS_USER)""  --cluster-id c9qhb2purs09ftfug5qn  --database $(DBS_NAME) --permissions ALL

registry_login:
	docker login -u $(CI_REGISTRY_USER) -p $(CI_REGISTRY_PASSWORD) $(CI_REGISTRY)
	echo $(OAUTH_TOKEN) | docker login --username oauth --password-stdin cr.yandex

backend-build: create_env
	cd $(PROJECT_DIR)/project && \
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

stage_raffle:
	cd /var/www/docker/$(PROJECT_NAME) && \
	docker compose exec -T php php yii raffles/raffle
