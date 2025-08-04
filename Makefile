include .env

# Include local.env file if it exists
ifneq ("$(wildcard .env.local)","")
	include .env.local
endif

# CONSOLE COLORS (Red, Green, Blue, Yellow, Default)
R  = \033[0;31m
LR = \033[1;31m
G  = \033[0;32m
LG = \033[1;32m
B  = \033[0;36m
LB = \033[1;36m
Y  = \033[0;33m
LY = \033[1;33m
D  = \033[0m

bash:
	@docker-compose exec -it php bash

cache:
	@docker-compose exec php bin/console cache:clear

composer-install:
	@docker-compose exec php composer install

composer-dump:
	@docker-compose exec php composer dump-autoload

init:
	@$(MAKE) -s composer-install
	@$(MAKE) -s migrations-migrate

kill:
	@echo "${LR}Brutally murdering all Docker containers...${D}"
	@docker stop $(shell docker ps -qa)
	@docker rm $(shell docker ps -qa)

migrations-schema:
	@docker-compose exec php bin/console doctrine:schema:update --force

migrations-migrate:
	@docker-compose exec php bin/console doctrine:migrations:migrate --no-interaction

router:
	@docker-compose exec php bin/console debug:router

restart:
	@$(MAKE) -s stop
	@$(MAKE) -s start

start:
	@echo "${LY}Starting Docker Localhost with build${D}"
	@docker-compose up -d --build

stop:
	@echo "${LY}Stopping Docker Localhost${D}"
	@docker-compose down --remove-orphans

test:
	@echo "${LY}Running tests... We must all face the choice between what is right and what is easy.${D}"
	@docker-compose exec php bin/console doctrine:database:drop --force --env=test
	@docker-compose exec php bin/console doctrine:database:create --env=test
	@docker-compose exec php bin/console doctrine:migrations:migrate --no-interaction --env=test
	@docker-compose exec php vendor/bin/phpunit --colors=always --testdox

## FIX WSL FILE PERMISSIONS
CURRENT_GROUP_ID := $(shell id -g)

fix-permission:
	@echo -e "\n${LB}// Fix project file permissions${D}"
	@echo -e "${LY}// change group for all files to ${CURRENT_GROUP_ID}${D}"
	sudo chown -R :${CURRENT_GROUP_ID} *
	@echo -e "${LY}// allow group to write${D}"
	sudo chmod g+w -R *
