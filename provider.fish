#!/usr/bin/env fish
set -lx COMPOSE_PROJECT_NAME moodle_provider
set -lx MOODLE_DOCKER_WWWROOT "$HOME/moodle-lti-lab/moodle-provider"
set -lx MOODLE_DOCKER_DB pgsql
set -lx MOODLE_DOCKER_DB_VERSION 16
set -lx MOODLE_DOCKER_PHP_VERSION 8.3
set -lx MOODLE_DOCKER_WEB_HOST moodle-provider.test
set -lx MOODLE_DOCKER_WEB_PORT "0.0.0.0:8001"
cd (dirname (status filename))
./bin/moodle-docker-compose $argv
