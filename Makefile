# This file is part of the B24PhpSdk package.
#
#  For the full copyright and license information, please view the MIT-LICENSE.txt
#  file that was distributed with this source code.
#!/usr/bin/env make

export COMPOSE_HTTP_TIMEOUT=120
export DOCKER_CLIENT_TIMEOUT=120

.DEFAULT_GOAL := help

%:
	@: # silence

# load default and personal env-variables
ENV := $(PWD)/tests/.env
ENV_LOCAL := $(PWD)/tests/.env.local
include $(ENV)
-include $(ENV_LOCAL)

PHPUNIT := php -d auto_prepend_file=tests/phpunit-preload-guard.php vendor/bin/phpunit

help:
	@echo "-------------------------"
	@echo "    Bitrix24 PHP SDK"
	@echo "-------------------------"
	@echo ""
	@echo "docker-init               - first installation"
	@echo "docker-up                 - run docker"
	@echo "docker-down               - stop docker"
	@echo "docker-down-clear         - stop docker and remove orphaned containers"
	@echo "docker-pull               - pull Docker image from registry"
	@echo "docker-restart            - restart containers"
	@echo ""
	@echo "composer-install          - install dependencies from composer"
	@echo "composer-update           - update dependencies from composer"
	@echo "composer-dumpautoload     - regenerate composer autoload file"
	@echo "composer                  - run composer and pass arguments"
	@echo ""
	@echo "php-dev-server-up         - start php dev-server"
	@echo "php-dev-server-down       - stop php dev-server"
	@echo "php-cli-bash              - run container php-cli and open shell with arguments"
	@echo "oa-schema-build           - build a private snapshot in var/open-api/openapi.json"
	@echo "sdk-coverage-v1-show     - show SDK API coverage statistics in console"
	@echo "sdk-coverage-v3-show     - show OA schema snapshot vs SDK v3 coverage"
	@echo "sdk-coverage-v3-show-uncovered - show OA methods not covered by SDK v3"
	@echo "sdk-builder-coverage-v3-show  - audit SelectBuilder/ItemBuilder coverage for task scope"
	@echo "build-documentation       - build SDK API coverage documentation markdown"
	@echo "ngrok-up                  - start ngrok"
	@echo "ngrok-down                - stop ngrok"
	@echo ""
	@echo "lint-all                  - lint codebase with all linters step by step"
	@echo "lint-allowed-licenses     - lint dependencies for valid licenses"
	@echo "lint-cs-fixer             - lint source code with php-cs-fixer"
	@echo "lint-cs-fixer-fix         - fix source code with php-cs-fixer"
	@echo "lint-phpstan              - lint source code with phpstan"
	@echo "lint-rector               - lint source code with rector"
	@echo "lint-rector-fix           - fix source code with rector"
	@echo "lint-deptrac              - lint source code with deptrac (architecture checks)"
	@echo "lint-secrets              - scan git history for leaked secrets with gitleaks"
	@echo ""
	@echo "test-integration-main-user-history - run REST v3 user history tests"
	@echo "test-unit                 - run unit tests"
	@echo "test-file path=<path>     - run PHPUnit for a specific test file or directory"
	@echo "test-unit-coverage        - run unit tests with code coverage report (text, html, clover in var/coverage)"
	@echo "test-integration-coverage - run unit and integration tests by scope with merged code coverage report (var/coverage/merged)"
	@echo "test-integration-calendar-event - run Calendar Event integration tests"
	@echo "test-integration-calendar-resource - run Calendar Resource integration tests"
	@echo "test-integration-sale-basket-property - run BasketProperty integration tests"
	@echo "test-integration-sale-cashbox-handler - run CashboxHandler integration tests"
	@echo "test-integration-sale-cashbox - run Cashbox integration tests"
	@echo "test-integration-sale-delivery - run Delivery integration tests"
	@echo "test-integration-sale-delivery-extra-service - run DeliveryExtraService integration tests"
	@echo "test-integration-scope-paysystem - run Payment System integration tests"
	@echo "test-integration-scope-im-open-lines-connector - run IMOpenLines Connector integration tests"
	@echo "test-integration-sale-payment-item-basket - run PaymentItemBasket integration tests"
	@echo "test-integration-sale-payment-item-shipment - run PaymentItemShipment integration tests"
	@echo "test-integration-sale-property-relation - run PropertyRelation integration tests"
	@echo "test-integration-sale-delivery-request - run DeliveryRequest integration tests"
	@echo "test-integration-sale-person-type - run PersonType integration tests"
	@echo "test-integration-sale-person-type-status - run PersonTypeStatus integration tests"
	@echo "test-integration-sale-property - run Property integration tests"
	@echo "test-integration-sale-property-group - run PropertyGroup integration tests"
	@echo "test-integration-sale-property-variant - run PropertyVariant integration tests"
	@echo "test-integration-sale-trade-platform - run TradePlatform integration tests"
	@echo "test-integration-catalog-product-property-feature - run ProductPropertyFeature integration tests"
	@echo "test-integration-scope-booking - run Booking integration tests"
	@echo "test-integration-booking-batch - run Booking batch integration tests"
	@echo "test-integration-landing-page - run Landing Page integration tests"
	@echo "test-integration-landing-syspage - run Landing SysPage integration tests"
	@echo "test-integration-landing-repo - run Landing Repo integration tests"
	@echo "test-integration-landing-demos - run Landing Demos integration tests"
	@echo "test-integration-landing-role - run Landing Role integration tests"
	@echo "test-integration-landing-repowidget - run Landing RepoWidget integration tests"
	@echo "test-integration-scope-landing-template - run Landing Template integration tests"
	@echo "test-integration-im-disk - run IM Disk integration tests"
	@echo "test-integration-im-message - run IM Message integration tests"
	@echo "test-integration-im-dialog - run IM Dialog integration tests"
	@echo "test-integration-im-department - run IM Department integration tests"
	@echo "test-integration-im-user - run IM User integration tests"
	@echo "test-integration-im-revision - run IM Revision integration tests"
	@echo "test-integration-im-counters - run IM Counters integration tests"
	@echo "test-integration-im-recent - run IM Recent integration tests"
	@echo "test-integration-im-search - run IM Search integration tests"
	@echo "test-integration-im-user-status - run IM UserStatus integration tests"
	@echo "test-integration-im-open-lines-config - run IMOpenLines Config integration tests"
	@echo "test-integration-im-open-lines-crm-chat - run IMOpenLines CRMChat integration tests"
	@echo "test-integration-im-open-lines-session - run IMOpenLines Session integration tests"
	@echo "test-integration-im-open-lines-operator - run IMOpenLines Operator integration tests"
	@echo "test-integration-im-chat - run IM Chat integration tests"
	@echo "test-integration-im-chat-user - run IM Chat User integration tests"
	@echo "test-integration-im-notify - run IM Notify integration tests"
	@echo "test-integration-im-batch - run IM batch integration tests"
	@echo "test-integration-scope-humanresources - run HumanResources integration tests"
	@echo "test-integration-scope-lists - run Lists integration tests"
	@echo "test-integration-lists-service - run Lists Service integration tests"
	@echo "test-integration-lists-field - run Lists Field integration tests"
	@echo "test-integration-lists-section - run Lists Section integration tests"
	@echo "test-integration-lists-element - run Lists Element integration tests"
	@echo "test-integration-mailservice - run MailService integration tests"
	@echo "test-integration-scope-sign - run Sign B2e integration tests"
	@echo "test-integration-sign-document - run Sign Document integration tests"
	@echo "test-integration-sign-company-provider - run Sign CompanyProvider integration tests"
	@echo "test-integration-sign-personal-tail - run Sign PersonalTail integration tests"
	@echo "test-integration-sign-mysafe-tail - run Sign MySafeTail integration tests"
	@echo "test-integration-scope-imbot - run IMBot scope integration tests"
	@echo "test-integration-imbot-bot - run IMBot Bot integration tests"
	@echo "test-integration-imbot-chat - run IMBot Chat integration tests"
	@echo "test-integration-imbot-command - run IMBot Command integration tests"
	@echo "test-integration-imbot-revision - run IMBot Revision integration tests"
	@echo "test-integration-imbot-chat-message - run IMBot ChatMessage integration tests (incl. batch)"
	@echo "test-integration-imbot-event - run IMBot Event integration tests"
	@echo "test-integration-imbot-file - run IMBot File integration tests"
	@echo "test-integration-im-event-v2 - run IM EventV2 integration tests"
	@echo "test-integration-im-file-v2 - run IM FileV2 integration tests"
	@echo "test-integration-scope-catalog - run Catalog scope integration tests"
	@echo "test-integration-catalog-catalog - run Catalog Catalog integration tests"
	@echo "test-integration-catalog-product - run Catalog Product integration tests"
	@echo "test-integration-catalog-product-service - run Catalog ProductService integration tests"
	@echo "test-integration-catalog-product-sku - run Catalog Product Sku integration tests"
	@echo "test-integration-catalog-product-offer - run Catalog Product Offer integration tests"
	@echo "test-integration-scope-mail - run Mail scope integration tests"

t:
	docker compose run --rm php-cli sh
.PHONY: t

docker-init:
	@echo "remove all containers"
	docker compose down --remove-orphans
	@echo "pull Docker image from registry…"
	docker compose pull
	@echo "install dependencies"
	docker compose run --rm php-cli composer install
	@echo "run application…"
	docker compose up -d

.PHONY: docker-up
docker-up:
	@echo "run application…"
	docker compose up --build -d

.PHONY: docker-down
docker-down:
	@echo "stop application and remove containers"
	docker compose down --remove-orphans

.PHONY: docker-down-clear
docker-down-clear:
	@echo "stop application and remove containers with volumes"
	docker compose down -v --remove-orphans

.PHONY: docker-pull
docker-pull:
	@echo "pull Docker image from registry…"
	docker compose pull

.PHONY: docker-restart
docker-restart: down up

# work with composer in docker container
.PHONY: composer-install
composer-install:
	@echo "install dependencies…"
	docker compose run --rm php-cli composer install

.PHONY: composer-update
composer-update:
	@echo "update dependencies…"
	docker compose run --rm php-cli composer update

.PHONY: composer-dumpautoload
composer-dumpautoload:
	docker compose run --rm php-cli composer dumpautoload

.PHONY: composer
# call composer with any parameters
# make composer install
# make composer "install --no-dev"
composer:
	docker compose run --rm php-cli composer $(filter-out $@,$(MAKECMDGOALS))

# dev utilites

# Export only to these targets. Passing the variable by name keeps the URL out of make output and argv.
oa-schema-build sdk-coverage-v1-show: export BITRIX24_WEBHOOK := $(BITRIX24_WEBHOOK)
# Decoding and sanitizing a full portal catalog can exceed the image's 128M default.
OA_PHP := php -d memory_limit=256M

oa-schema-build:
	docker compose run --rm -T -e BITRIX24_WEBHOOK php-cli $(OA_PHP) bin/console b24-dev:build-schema
.PHONY: oa-schema-build

# linters and tests
.PHONY: lint-allowed-licenses
lint-allowed-licenses:
	docker compose run --rm php-cli vendor/bin/composer-license-checker

.PHONY: lint-cs-fixer
lint-cs-fixer:
	docker compose run --rm php-cli vendor/bin/php-cs-fixer check --verbose --diff

.PHONY: lint-cs-fixer-fix
lint-cs-fixer-fix:
	docker compose run --rm php-cli vendor/bin/php-cs-fixer fix --verbose --diff

.PHONY: lint-phpstan
lint-phpstan:
	docker compose run --rm php-cli vendor/bin/phpstan --memory-limit=2G analyse -vvv

.PHONY: lint-rector
lint-rector:
	docker compose run --rm php-cli vendor/bin/rector process --dry-run

.PHONY: lint-rector-fix
lint-rector-fix:
	docker compose run --rm php-cli vendor/bin/rector process

.PHONY: lint-deptrac
lint-deptrac:
	docker compose run --rm php-cli vendor/bin/deptrac analyse

.PHONY: lint-secrets
lint-secrets:
	docker run --rm -v $(PWD):/repo -w /repo --entrypoint sh ghcr.io/gitleaks/gitleaks:v8.30.1 \
		-c 'git config --global --add safe.directory /repo && gitleaks git --no-banner --redact --verbose --config .gitleaks.toml .'

.PHONY: lint-all
lint-all: lint-allowed-licenses lint-secrets lint-cs-fixer lint-phpstan lint-rector lint-deptrac

# unit tests
.PHONY: test-unit
test-unit:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite unit_tests --display-warnings

.PHONY: test-file
test-file:
ifndef path
	$(error path is required, usage: make test-file path=tests/Unit/ExampleTest.php)
endif
	docker compose run --rm php-cli $(PHPUNIT) $(path) --display-warnings

# memory_limit is passed to phpunit too, so tests in separate processes get it as well
PHPUNIT_WITH_COVERAGE = php -d memory_limit=-1 -d pcov.enabled=1 -d pcov.directory=src -d auto_prepend_file=tests/phpunit-preload-guard.php vendor/bin/phpunit -d memory_limit=-1

# unit tests with code coverage metrics: line, function and method, class and trait coverage
.PHONY: test-unit-coverage
test-unit-coverage:
	docker compose run --rm php-cli $(PHPUNIT_WITH_COVERAGE) --testsuite unit_tests \
		--coverage-text=var/coverage/coverage.txt --only-summary-for-coverage-text \
		--coverage-html var/coverage/html \
		--coverage-clover var/coverage/clover.xml
	@cat var/coverage/coverage.txt

# integration test suites for code coverage, each suite covers one top-level directory in tests/Integration
# run selected suites: make test-integration-coverage INTEGRATION_COVERAGE_SUITES="integration_tests_core integration_tests_scope_crm"
INTEGRATION_COVERAGE_SUITES ?= \
	integration_tests_core \
	integration_tests_scope_ai_admin \
	integration_tests_scope_biconnector \
	integration_tests_scope_booking \
	integration_tests_scope_calendar \
	integration_tests_scope_catalog \
	integration_tests_scope_crm \
	integration_tests_department \
	integration_tests_scope_disk \
	integration_tests_scope_documentgenerator \
	integration_tests_scope_entity \
	integration_tests_scope_humanresources \
	integration_tests_scope_im \
	integration_tests_scope_imbot \
	integration_tests_scope_im_open_lines \
	integration_tests_scope_landing \
	integration_tests_scope_lists \
	integration_tests_scope_log \
	integration_tests_scope_mail \
	integration_tests_mailservice \
	integration_tests_scope_main \
	integration_tests_scope_messageservice \
	integration_tests_scope_note \
	integration_tests_scope_paysystem \
	integration_tests_scope_placement \
	integration_tests_scope_rest \
	integration_tests_scope_sale \
	integration_tests_scope_sign \
	integration_tests_scope_sonet_group \
	integration_tests_task \
	integration_tests_scope_telephony \
	integration_tests_scope_timeman \
	integration_tests_scope_user \
	integration_tests_scope_user_consent \
	integration_tests_scope_workflows

# unit and integration tests with merged code coverage report, requires test Bitrix24 portal in tests/.env.local
# coverage of every suite is saved in var/coverage/php/*.cov, failed suites do not stop the run, but fail the target
.PHONY: test-integration-coverage
test-integration-coverage:
	rm -rf var/coverage/php var/coverage/merged
	mkdir -p var/coverage/php
	docker compose run --rm php-cli $(PHPUNIT_WITH_COVERAGE) --testsuite unit_tests --coverage-php var/coverage/php/unit_tests.cov
	@failed=""; \
	for suite in $(INTEGRATION_COVERAGE_SUITES); do \
		echo "run $$suite with code coverage…"; \
		docker compose run --rm php-cli $(PHPUNIT_WITH_COVERAGE) --testsuite $$suite --coverage-php var/coverage/php/$$suite.cov || failed="$$failed $$suite"; \
	done; \
	docker compose run --rm php-cli vendor/bin/phpcov merge \
		--text var/coverage/merged/coverage.txt \
		--html var/coverage/merged/html \
		--clover var/coverage/merged/clover.xml \
		var/coverage/php || exit 1; \
	sed -n '1,/Lines:/p' var/coverage/merged/coverage.txt; \
	if [ -n "$$failed" ]; then echo "failed test suites:$$failed"; exit 1; fi

# integration tests with granularity by api-scope
.PHONY: test-integration-voximplant-callback
test-integration-voximplant-callback:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_voximplant_callback

.PHONY: test-integration-scope-telephony
test-integration-scope-telephony:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_telephony

.PHONY: test-integration-telephony-followup
test-integration-telephony-followup:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_telephony_followup

.PHONY: test-integration-scope-workflows
test-integration-scope-workflows:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_workflows

.PHONY: test-integration-scope-im
test-integration-scope-im:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_im

.PHONY: test-integration-im-disk
test-integration-im-disk:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_im_disk

.PHONY: test-integration-im-message
test-integration-im-message:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_im_message

.PHONY: test-integration-im-dialog
test-integration-im-dialog:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_im_dialog

.PHONY: test-integration-im-department
test-integration-im-department:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_im_department

.PHONY: test-integration-im-user
test-integration-im-user:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_im_user

.PHONY: test-integration-im-revision
test-integration-im-revision:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_im_revision

.PHONY: test-integration-im-counters
test-integration-im-counters:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_im_counters

.PHONY: test-integration-im-recent
test-integration-im-recent:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_im_recent

.PHONY: test-integration-im-search
test-integration-im-search:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_im_search

.PHONY: test-integration-im-user-status
test-integration-im-user-status:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_im_user_status

.PHONY: test-integration-im-chat
test-integration-im-chat:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_im_chat

.PHONY: test-integration-im-chat-user
test-integration-im-chat-user:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_im_chat_user

.PHONY: test-integration-im-notify
test-integration-im-notify:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_im_notify

.PHONY: test-integration-placement-registrar
test-integration-placement-registrar:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_placement_registrar

.PHONY: test-integration-im-batch
test-integration-im-batch:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_im_batch

.PHONY: test-integration-scope-placement
test-integration-scope-placement:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_placement

.PHONY: test-integration-scope-paysystem
test-integration-scope-paysystem:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_paysystem

.PHONY: test-integration-scope-im-open-lines-connector
test-integration-scope-im-open-lines-connector:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_im_open_lines_connector

.PHONY: test-integration-paysystem-service
test-integration-paysystem-service:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_paysystem_service

.PHONY: test-integration-paysystem-settings
test-integration-paysystem-settings:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_paysystem_settings

.PHONY: test-integration-scope-im-open-lines
test-integration-scope-im-open-lines:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_im_open_lines

.PHONY: test-integration-im-open-lines-config
test-integration-im-open-lines-config:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_im_open_lines_config

.PHONY: test-integration-im-open-lines-crm-chat
test-integration-im-open-lines-crm-chat:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_im_open_lines_crm_chat

.PHONY: test-integration-im-open-lines-session
test-integration-im-open-lines-session:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_im_open_lines_session

.PHONY: test-integration-im-open-lines-operator
test-integration-im-open-lines-operator:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_im_open_lines_operator

.PHONY: test-integration-scope-lists
test-integration-scope-lists:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_lists

.PHONY: test-integration-lists-service
test-integration-lists-service:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_lists_service

.PHONY: test-integration-lists-field
test-integration-lists-field:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_lists_field

.PHONY: test-integration-lists-section
test-integration-lists-section:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_lists_section

.PHONY: test-integration-lists-element
test-integration-lists-element:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_lists_element

.PHONY: test-integration-scope-user
test-integration-scope-user:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_user

.PHONY: test-integration-scope-user-consent
test-integration-scope-user-consent:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_user_consent

.PHONY: test-integration-core
test-integration-core:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_core

.PHONY: test-integration-core-list
test-integration-core-list:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_core-list

.PHONY: test-integration-scope-entity
test-integration-scope-entity:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_entity

.PHONY: test-integration-scope-ai-admin
test-integration-scope-ai-admin:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_ai_admin

.PHONY: test-integration-scope-log
test-integration-scope-log:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_log

.PHONY: test-integration-scope-sale
test-integration-scope-sale:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_sale

.PHONY: test-integration-scope-landing
test-integration-scope-landing:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_landing

.PHONY: test-integration-scope-landing-template
test-integration-scope-landing-template:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_landing_template

.PHONY: test-integration-landing-block
test-integration-landing-block:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_landing_block

.PHONY: test-integration-landing-site
test-integration-landing-site:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_landing_site

.PHONY: test-integration-landing-page
test-integration-landing-page:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_landing_page

.PHONY: test-integration-landing-syspage
test-integration-landing-syspage:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_landing_syspage

.PHONY: test-integration-landing-repo
test-integration-landing-repo:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_landing_repo

.PHONY: test-integration-landing-demos
test-integration-landing-demos:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_landing_demos

.PHONY: test-integration-landing-role
test-integration-landing-role:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_landing_role

.PHONY: test-integration-landing-repowidget
test-integration-landing-repowidget:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_landing_repowidget

.PHONY: test-integration-scope-sonet-group
test-integration-scope-sonet-group:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_sonet_group

.PHONY: test-integration-scope-booking
test-integration-scope-booking:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_booking

.PHONY: test-integration-booking-batch
test-integration-booking-batch:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_booking_batch

.PHONY: test-integration-scope-disk
test-integration-scope-disk:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_disk

.PHONY: test-integration-disk-service
test-integration-disk-service:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_disk_service

.PHONY: test-integration-disk-file
test-integration-disk-file:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_disk_file

.PHONY: test-integration-disk-folder
test-integration-disk-folder:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_disk_folder

.PHONY: test-integration-disk-storage
test-integration-disk-storage:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_disk_storage
.PHONY: test-integration-scope-calendar
test-integration-scope-calendar:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_calendar

.PHONY: test-integration-calendar-event
test-integration-calendar-event:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_calendar_event

.PHONY: test-integration-calendar-resource
test-integration-calendar-resource:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_calendar_resource

.PHONY: test-integration-sale-status
test-integration-sale-status:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_status

.PHONY: test-integration-sale-status-lang
test-integration-sale-status-lang:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_status_lang

.PHONY: test-integration-scope-sale-shipment
test-integration-scope-sale-shipment:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_shipment

.PHONY: test-integration-scope-sale-shipment-property
test-integration-scope-sale-shipment-property:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_shipment_property

.PHONY: test-integration-scope-sale-shipment-property-value
test-integration-scope-sale-shipment-property-value:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_shipment_property_value

.PHONY: test-integration-scope-sale-shipment-item
test-integration-scope-sale-shipment-item:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_shipment_item

.PHONY: test-integration-sale-basket-property
test-integration-sale-basket-property:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_basket_property

.PHONY: test-integration-sale-basket
test-integration-sale-basket:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_basket
	
.PHONY: test-integration-sale-order
test-integration-sale-order:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_order

.PHONY: test-integration-sale-cashbox-handler
test-integration-sale-cashbox-handler:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_cashbox_handler

.PHONY: test-integration-sale-cashbox
test-integration-sale-cashbox:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_cashbox
 
.PHONY: test-integration-sale-payment-item-basket
test-integration-sale-payment-item-basket:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_payment_item_basket

.PHONY: test-integration-sale-payment-item-shipment
test-integration-sale-payment-item-shipment:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_payment_item_shipment

.PHONY: test-integration-sale-property-relation
test-integration-sale-property-relation:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_property_relation

.PHONY: test-integration-sale-delivery-request
test-integration-sale-delivery-request:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_delivery_request

.PHONY: test-integration-sale-person-type
test-integration-sale-person-type:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_person_type

.PHONY: test-integration-sale-person-type-status
test-integration-sale-person-type-status:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_person_type_status

.PHONY: test-integration-sale-property
test-integration-sale-property:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_property

.PHONY: test-integration-sale-property-group
test-integration-sale-property-group:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_property_group

.PHONY: test-integration-sale-property-variant
test-integration-sale-property-variant:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_property_variant

.PHONY: test-integration-sale-trade-platform
test-integration-sale-trade-platform:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_trade_platform

.PHONY: test-integration-scope-crm
test-integration-scope-crm:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_crm

.PHONY: test-integration-crm-calllist
test-integration-crm-calllist:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_crm_calllist

.PHONY: test-integration-crm-type
test-integration-crm-type:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_crm_type

.PHONY: test-integration-crm-userfieldconfig
test-integration-crm-userfieldconfig:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_crm_userfieldconfig

.PHONY: integration_tests_scope_crm_address
integration_tests_scope_crm_address:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_crm_address
	
.PHONY: integration_tests_scope_crm_deal_details
integration_tests_scope_crm_deal_details:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_crm_deal_details

.PHONY: integration_tests_scope_crm_contact_details
integration_tests_scope_crm_contact_details:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_crm_contact_details

.PHONY: integration_tests_lead_userfield
integration_tests_lead_userfield:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_lead_userfield
	
.PHONY: integration_tests_lead_userfield_use_case
integration_tests_lead_userfield_use_case:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_lead_userfield_use_case
  
.PHONY: integration_tests_scope_crm_currency
integration_tests_scope_crm_currency:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_crm_currency

.PHONY: integration_tests_deal_recurring
integration_tests_deal_recurring:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_deal_recurring
	
.PHONY: integration_tests_lead_contacts
integration_tests_lead_contacts:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_lead_contacts

.PHONY: integration_tests_lead_details
integration_tests_lead_details:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_lead_details

.PHONY: integration_tests_scope_automation
integration_tests_scope_automation:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_automation
	
.PHONY: integration_tests_crm_item
integration_tests_crm_item:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_crm_item

.PHONY: integration_tests_lead_productrows
integration_tests_lead_productrows:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_lead_productrows

.PHONY: integration_tests_crm_quote
integration_tests_crm_quote:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_crm_quote
	
.PHONY: integration_tests_crm_requisite
integration_tests_crm_requisite:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_crm_requisite
	
.PHONY: integration_tests_crm_preset_field
integration_tests_crm_preset_field:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_crm_preset_field
	
.PHONY: integration_tests_crm_requisite_userfield
integration_tests_crm_requisite_userfield:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_crm_requisite_userfield

.PHONY: integration_tests_crm_status
integration_tests_crm_status:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_crm_status

.PHONY: integration_tests_crm_timeline
integration_tests_crm_timeline:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_crm_timeline

.PHONY: integration_tests_department
integration_tests_department:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_department
	
.PHONY: integration_tests_task
integration_tests_task:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_task

.PHONY: test-integration-task-chat-message-field
test-integration-task-chat-message-field:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_task_chat_message_field

.PHONY: test-integration-task-file-field
test-integration-task-file-field:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_task_file_field

.PHONY: test-integration-task-access-field
test-integration-task-access-field:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_task_access_field

.PHONY: test-integration-task-field
test-integration-task-field:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_task_field

.PHONY: test-integration-legacy-task
test-integration-legacy-task:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_legacy_task

.PHONY: test-integration-main-user-history
test-integration-main-user-history:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_main_user_history

.PHONY: test-integration-main-eventlog
test-integration-main-eventlog:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_main_eventlog

.PHONY: test-integration-main-event
test-integration-main-event:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_main_event

.PHONY: test-integration-rest-scope
test-integration-rest-scope:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_rest_scope_service

.PHONY: test-integration-scope-timeman
test-integration-scope-timeman:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_timeman

.PHONY: test-integration-scope-mail
test-integration-scope-mail:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_mail
.PHONY: test-integration-scope-humanresources
test-integration-scope-humanresources:
	@docker compose run --rm -e BITRIX24_WEBHOOK="$(BITRIX24_WEBHOOK)" php-cli $(PHPUNIT) --testsuite integration_tests_scope_humanresources
.PHONY: test-integration-timeman-record
test-integration-timeman-record:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_timeman_record

.PHONY: test-integration-scope-note
test-integration-scope-note:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_note

.PHONY: test-integration-note-collection
test-integration-note-collection:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_note_collection

.PHONY: test-integration-note-document
test-integration-note-document:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_note_document

.PHONY: test-integration-note-file
test-integration-note-file:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_note_file

.PHONY: integration_tests_sale
integration_tests_sale:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale
	
.PHONY: integration_tests_sale_payment
integration_tests_sale_payment:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_payment

.PHONY: test-integration-sale-delivery-handler
test-integration-sale-delivery-handler:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_delivery_handler

.PHONY: test-integration-sale-delivery
test-integration-sale-delivery:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_delivery

.PHONY: test-integration-sale-delivery-extra-service
test-integration-sale-delivery-extra-service:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_delivery_extra_service
.PHONY: integration_tests_sale_payment_item_basket
integration_tests_sale_payment_item_basket:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_sale_payment_item_basket

.PHONY: integration_tests_crm_documentgenerator_numerator
integration_tests_crm_documentgenerator_numerator:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_crm_documentgenerator_numerator

.PHONY: integration_tests_crm_documentgenerator_document
integration_tests_crm_documentgenerator_document:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_crm_documentgenerator_document

.PHONY: integration_tests_crm_documentgenerator_template
integration_tests_crm_documentgenerator_template:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_crm_documentgenerator_template

.PHONY: integration_tests_scope_documentgenerator
integration_tests_scope_documentgenerator:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_documentgenerator

.PHONY: integration_tests_documentgenerator_document
integration_tests_documentgenerator_document:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_documentgenerator_document

.PHONY: integration_tests_documentgenerator_template
integration_tests_documentgenerator_template:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_documentgenerator_template

.PHONY: integration_tests_documentgenerator_template_service
integration_tests_documentgenerator_template_service:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_documentgenerator_template_service

.PHONY: integration_tests_documentgenerator_template_annotations
integration_tests_documentgenerator_template_annotations:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_documentgenerator_template_annotations

.PHONY: integration_tests_documentgenerator_numerator
integration_tests_documentgenerator_numerator:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_documentgenerator_numerator

.PHONY: integration_tests_documentgenerator_numerator_service
integration_tests_documentgenerator_numerator_service:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_documentgenerator_numerator_service

.PHONY: integration_tests_documentgenerator_numerator_annotations
integration_tests_documentgenerator_numerator_annotations:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_documentgenerator_numerator_annotations

.PHONY: integration_tests_documentgenerator_region
integration_tests_documentgenerator_region:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_documentgenerator_region

.PHONY: integration_tests_documentgenerator_region_service
integration_tests_documentgenerator_region_service:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_documentgenerator_region_service

.PHONY: integration_tests_documentgenerator_region_annotations
integration_tests_documentgenerator_region_annotations:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_documentgenerator_region_annotations

.PHONY: integration_tests_documentgenerator_role
integration_tests_documentgenerator_role:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_documentgenerator_role

.PHONY: integration_tests_documentgenerator_role_service
integration_tests_documentgenerator_role_service:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_documentgenerator_role_service

.PHONY: integration_tests_documentgenerator_role_annotations
integration_tests_documentgenerator_role_annotations:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_documentgenerator_role_annotations

.PHONY: test-integration-scope-biconnector
test-integration-scope-biconnector:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_biconnector

.PHONY: test-integration-biconnector-connector
test-integration-biconnector-connector:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_biconnector_connector

.PHONY: test-integration-biconnector-source
test-integration-biconnector-source:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_biconnector_source

.PHONY: test-integration-biconnector-dataset
test-integration-biconnector-dataset:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_biconnector_dataset

.PHONY: test-integration-mailservice
test-integration-mailservice:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_mailservice
.PHONY: test-integration-scope-messageservice
test-integration-scope-messageservice:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_messageservice

.PHONY: test-integration-messageservice-sender
test-integration-messageservice-sender:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_messageservice_sender

.PHONY: test-integration-messageservice-message-status
test-integration-messageservice-message-status:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_messageservice_message_status

.PHONY: test-integration-scope-sign
test-integration-scope-sign:
	docker compose run --rm php-cli vendor/bin/phpunit --testsuite integration_tests_scope_sign

.PHONY: test-integration-sign-document
test-integration-sign-document:
	docker compose run --rm php-cli vendor/bin/phpunit --testsuite integration_tests_sign_document

.PHONY: test-integration-sign-company-provider
test-integration-sign-company-provider:
	docker compose run --rm php-cli vendor/bin/phpunit --testsuite integration_tests_sign_company_provider

.PHONY: test-integration-sign-personal-tail
test-integration-sign-personal-tail:
	docker compose run --rm php-cli vendor/bin/phpunit --testsuite integration_tests_sign_personal_tail

.PHONY: test-integration-sign-mysafe-tail
test-integration-sign-mysafe-tail:
	docker compose run --rm php-cli vendor/bin/phpunit --testsuite integration_tests_sign_mysafe_tail
.PHONY: test-integration-scope-imbot
test-integration-scope-imbot:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_imbot

.PHONY: test-integration-imbot-bot
test-integration-imbot-bot:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_imbot_bot

.PHONY: test-integration-imbot-chat
test-integration-imbot-chat:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_imbot_chat

.PHONY: test-integration-imbot-command
test-integration-imbot-command:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_imbot_command

.PHONY: test-integration-imbot-revision
test-integration-imbot-revision:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_imbot_revision

.PHONY: test-integration-imbot-chat-message
test-integration-imbot-chat-message:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_imbot_chat_message

.PHONY: test-integration-imbot-event
test-integration-imbot-event:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_imbot_event

.PHONY: test-integration-imbot-file
test-integration-imbot-file:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_imbot_file

.PHONY: test-integration-im-event-v2
test-integration-im-event-v2:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_im_event_v2

.PHONY: test-integration-im-file-v2
test-integration-im-file-v2:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_im_file_v2
.PHONY: test-integration-scope-catalog
test-integration-scope-catalog:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_catalog

.PHONY: test-integration-catalog-catalog
test-integration-catalog-catalog:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_catalog

.PHONY: test-integration-catalog-product
test-integration-catalog-product:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_product

.PHONY: test-integration-catalog-product-service
test-integration-catalog-product-service:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_product_service

.PHONY: test-integration-catalog-product-sku
test-integration-catalog-product-sku:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_product_sku

.PHONY: test-integration-catalog-product-offer
test-integration-catalog-product-offer:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_product_offer
.PHONY: test-integration-catalog-enum
test-integration-catalog-enum:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_enum

.PHONY: test-integration-catalog-extra
test-integration-catalog-extra:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_extra

.PHONY: test-integration-catalog-measure
test-integration-catalog-measure:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_measure

.PHONY: test-integration-catalog-price
test-integration-catalog-price:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_price

.PHONY: test-integration-catalog-price-type
test-integration-catalog-price-type:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_price_type

.PHONY: test-integration-catalog-price-type-lang
test-integration-catalog-price-type-lang:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_price_type_lang

.PHONY: test-integration-catalog-price-type-group
test-integration-catalog-price-type-group:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_price_type_group

.PHONY: test-integration-catalog-product-image
test-integration-catalog-product-image:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_product_image
.PHONY: integration-tests-catalog-product-property
integration-tests-catalog-product-property:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_product_property

.PHONY: integration-tests-catalog-product-property-service
integration-tests-catalog-product-property-service:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_product_property_service

.PHONY: integration-tests-catalog-product-property-annotations
integration-tests-catalog-product-property-annotations:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_product_property_annotations
.PHONY: test-integration-catalog-product-property-enum
test-integration-catalog-product-property-enum:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_product_property_enum

.PHONY: test-integration-catalog-product-property-enum-annotations
test-integration-catalog-product-property-enum-annotations:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_product_property_enum_annotations
.PHONY: test-integration-catalog-product-property-feature
test-integration-catalog-product-property-feature:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_product_property_feature
.PHONY: test-integration-scope-catalog-product-property-section
test-integration-scope-catalog-product-property-section:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_scope_catalog_product_property_section

.PHONY: test-integration-catalog-document
test-integration-catalog-document:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_document
.PHONY: test-integration-catalog-document-annotations
test-integration-catalog-document-annotations:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_document_annotations

.PHONY: test-integration-catalog-document-element
test-integration-catalog-document-element:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_document_element
.PHONY: test-integration-catalog-document-element-annotations
test-integration-catalog-document-element-annotations:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_document_element_annotations

.PHONY: test-integration-catalog-userfield-document
test-integration-catalog-userfield-document:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_userfield_document
.PHONY: test-integration-catalog-userfield-document-annotations
test-integration-catalog-userfield-document-annotations:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_userfield_document_annotations
.PHONY: test-integration-catalog-store-product
test-integration-catalog-store-product:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_store_product
.PHONY: test-integration-catalog-section
test-integration-catalog-section:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_section
.PHONY: test-integration-catalog-section-annotations
test-integration-catalog-section-annotations:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_section_annotations
.PHONY: test-integration-catalog-rounding-rule
test-integration-catalog-rounding-rule:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_rounding_rule
.PHONY: test-integration-catalog-ratio
test-integration-catalog-ratio:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_ratio
.PHONY: test-integration-catalog-document-contractor
test-integration-catalog-document-contractor:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_document_contractor
.PHONY: test-integration-catalog-document-contractor-annotations
test-integration-catalog-document-contractor-annotations:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_document_contractor_annotations
.PHONY: test-integration-catalog-vat
test-integration-catalog-vat:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_vat

.PHONY: test-integration-catalog-v3-vat
test-integration-catalog-v3-vat:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_v3_vat

.PHONY: test-integration-catalog-v3-measure
test-integration-catalog-v3-measure:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_v3_measure

.PHONY: test-integration-catalog-v3-section
test-integration-catalog-v3-section:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_v3_section

.PHONY: test-integration-catalog-v3-catalog
test-integration-catalog-v3-catalog:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_catalog_v3_catalog

.PHONY: test-integration-crm-v3-form
test-integration-crm-v3-form:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_crm_v3_form

.PHONY: test-integration-crm-v3-form-embedding
test-integration-crm-v3-form-embedding:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_crm_v3_form_embedding

.PHONY: test-integration-crm-v3-form-directories
test-integration-crm-v3-form-directories:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_crm_v3_form_directories

.PHONY: test-integration-crm-v3-form-placements
test-integration-crm-v3-form-placements:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_crm_v3_form_placements

# work dev environment
.PHONY: php-dev-server-up
php-dev-server-up:
	docker compose run --rm -p 10080:10080 php-cli php -S 0.0.0.0:10080 -t tests/ApplicationBridge

.PHONY: php-dev-server-down
php-dev-server-down:
	docker compose down --remove-orphans

.PHONY: php-cli-bash
php-cli-bash:
	docker compose run --rm php-cli sh $(filter-out $@,$(MAKECMDGOALS))

.PHONY: ngrok-up
ngrok-up:
	ngrok http 127.0.0.1:10080

.PHONY: ngrok-down
ngrok-down:
	@pids=$$(ps aux | grep ' ngrok http' | grep -v 'grep' | awk '{print $$2}'); \
	if [ -n "$$pids" ]; then \
		echo "Killing process(es): $$pids"; \
		echo "$$pids" | xargs kill; \
	else \
		echo "No ngrok process found."; \
	fi


debug-show-env:
	@echo BITRIX24_WEBHOOK $(if $(BITRIX24_WEBHOOK),configured,unset)
	@echo DOCUMENTATION_DEFAULT_TARGET_BRANCH $(DOCUMENTATION_DEFAULT_TARGET_BRANCH)

# build documentation
build-documentation:
	docker compose run --rm php-cli php bin/console b24-dev:generate-coverage-documentation \
	--webhook=$(BITRIX24_WEBHOOK) \
	--repository-url=https://github.com/bitrix24/b24phpsdk \
	--repository-branch=$(DOCUMENTATION_DEFAULT_TARGET_BRANCH) \
	--file=docs/EN/Services/bitrix24-php-sdk-methods.md

sdk-coverage-v1-show:
	docker compose run --rm -T -e BITRIX24_WEBHOOK php-cli php bin/console b24-dev:show-sdk-coverage-statistics \
	--show=scope-stat $(ARGS)

.PHONY: test-integration-coverage-command
test-integration-coverage-command:
	docker compose run --rm -T php-cli $(PHPUNIT) tests/Integration/Infrastructure/Console/ShowCoverageStatisticsCommandTest.php

sdk-coverage-v3-show:
	docker compose run --rm -T php-cli $(OA_PHP) bin/console b24-dev:show-oa-sdk-coverage \
	$(ARGS)

sdk-coverage-v3-show-uncovered:
	docker compose run --rm -T php-cli $(OA_PHP) bin/console b24-dev:show-oa-sdk-coverage \
	--show-uncovered

sdk-builder-coverage-v3-show:
	docker compose run --rm php-cli php bin/console b24-dev:show-v3-builder-coverage task \
	--show-unmapped --show-missing-select --show-missing-item \
	--show-invalid --show-select-mismatches --show-duplicates

dev-show-fields-description:
	php bin/console b24-dev:show-fields-description --webhook=$(BITRIX24_WEBHOOK)

# build examples for rest-api documentation
build-examples-for-documentation:
	@php bin/console b24-dev:generate-examples \
	--examples-folder=docs/api \
	--prompt-template=docs/api/file-templates/gpt/master-prompt-template.md \
	--example-template=docs/api/file-templates/examples/master-example.php \
	--openai-api-key=$(DOCUMENTATION_OPEN_AI_API_KEY) \
	--docs-repo-folder=$(DOCUMENTATION_REPOSITORY_FOLDER)

# Safe Pull integration suites: no events, notifications or watch mutations.
.PHONY: test-integration-pull-channel
test-integration-pull-channel:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_pull_channel

.PHONY: test-integration-pull
test-integration-pull:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration_tests_pull
.PHONY: test-integration-scope-timeman-readonly
test-integration-scope-timeman-readonly:
	docker compose run --rm php-cli $(PHPUNIT) --testsuite integration-scope-timeman-readonly --display-warnings
