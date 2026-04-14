# Запуск всех контейнеров
up:
	@echo "Starting docker containers..."
	docker compose -f ./rabbitMQ/docker-compose.yml up -d
	docker compose -f ./consumerService/docker-compose.yml up -d
	docker compose -f ./producerService/docker-compose.yml up -d

# Останов и удаление контейнеров
down:
	@echo "Stopping docker containers..."
	docker compose -f ./producerService/docker-compose.yml down
	docker compose -f ./consumerService/docker-compose.yml down
	docker compose -f ./rabbitMQ/docker-compose.yml down

# Сборка всех контейнеров
build:
	@echo "Building docker containers..."
	docker compose -f ./rabbitMQ/docker-compose.yml up -d --build
	docker compose -f ./consumerService/docker-compose.yml up -d --build
	docker compose -f ./producerService/docker-compose.yml up -d --build

# Установка зависимостей PHP через Composer
install:
	@echo "Installing dependencies for Services..."
	docker exec phpcli-producer composer install --no-interaction --prefer-dist	
	docker exec phpcli-consumer composer install --no-interaction --prefer-dist

# Отправка сообщений из producerService в Rabbit
send:
	@echo "Send message..."
	docker exec phpcli-producer php /var/www/backend/bin/publisher.php

# Получить PREFETCH_COUNT сообщений из Rabbit в consumerService
receive:
	@echo "Receive message..."
	docker exec phpcli-consumer php /var/www/backend/bin/subscriber.php
