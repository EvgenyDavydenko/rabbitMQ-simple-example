<?php

require __DIR__ . '/../vendor/autoload.php';

use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;

// Объявляем константы
define('RABBITMQ_HOST', 'rabbitmq_server');
define('RABBITMQ_PORT', 5672);
define('RABBITMQ_USER', 'guest');
define('RABBITMQ_PASS', 'guest');

define('QUEUE_NAME', 'hello_queue');
define('QUEUE_TYPE', 'quorum');

define('PREFETCH_COUNT', 5);
define('PREFETCH_GLOBAL', false);


try {
    // Устанавливаем соединение с сервером
    $connection = new AMQPStreamConnection(
        RABBITMQ_HOST,
        RABBITMQ_PORT,
        RABBITMQ_USER,
        RABBITMQ_PASS
    );

    // Создаем канал
    $channel = $connection->channel();

    echo "[INFO] Соединение установлено. Жду 20 секунд...\n";
    sleep(20);

    // Объявляем очередь
    $channel->queue_declare(
        QUEUE_NAME, 
        false,  // passive
        true,   // durable
        false,  // exclusive
        false,  // auto_delete
        false,  // nowait
        new AMQPTable(['x-queue-type' => QUEUE_TYPE])
    );

    // не отправлять рабочему процессу
    // более PREFETCH_COUNT сообщений одновременно
    $channel->basic_qos(null, PREFETCH_COUNT, PREFETCH_GLOBAL);

    // Счетчик сообщений
    $procCount = 0;
    $maxMsg = PREFETCH_COUNT;

    // Функция обратного вызова
    $callback = function (AMQPMessage $msg) use ($channel, &$procCount, $maxMsg) {
        $procCount++;
        echo "[INFO] Сообщение получено: " . $msg->getBody() . "\n";

        // Ручное подтверждение обработки
        $msg->ack();

        // Имитация тяжелой работы
        sleep(3);

        // если достигли лимита — отписываемся
        if ($procCount >= $maxMsg) {
            echo "[INFO] Достигнут лимит {$maxMsg}, отписываюсь...\n";
            $channel->stopConsume();

            echo "[INFO] Жду 20 секунд...\n";
            sleep(20);
        }
    };

    // Подписка на очередь
    $channel->basic_consume(
        QUEUE_NAME,    // queue
        '',            // consumer_tag (пусто = автогенерация)
        false,         // no_local
        false,         // no_ack (FALSE = ручное подтверждение)
        false,         // exclusive
        false,         // no_wait
        $callback      // callback
    );
    $channel->consume();

} catch (\Exception $e) {
    fwrite(STDERR, sprintf('[ERROR] %s in %s on line %d' . PHP_EOL, 
        $e->getMessage(), 
        $e->getFile(), 
        $e->getLine()
    ));

} finally {
    // Корректное закрытие ресурсов
    if (isset($channel) && $channel->is_open()) {
        $channel->close();
    }
    if (isset($connection) && $connection->isConnected()) {
        $connection->close();
    }
    echo "[INFO] Соединение закрыто.\n";
}