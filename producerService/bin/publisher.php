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

define('EXCHANGE_NAME', '');
define('QUEUE_NAME', 'hello_queue');
define('QUEUE_TYPE', 'quorum');
define('ROUTING_KEY', QUEUE_NAME);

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
    // Включаем режим подтверждений от брокера (Publisher Confirms)
    $channel->confirm_select();

    // Обработчики подтверждения получения (ACK\NACK) сообщения
    $channel->set_ack_handler(function (AMQPMessage $msg) {
        echo "[CONFIRM ACKed] Сообщение доставлено: " . $msg->getBody() . "\n";
    });    
    $channel->set_nack_handler(function (AMQPMessage $msg) {
        echo "[ERROR NACKed] Сообщение недоставлено: " . $msg->getBody() . "\n";
        // Здесь можно добавить логику повторной отправки
    });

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

    $counter = 1;
    $maxMsg = 10;

    while ($counter <= $maxMsg) {
        // Подготовка сообщения
        $msgBody = 'Hello RabbitMQ!!! Sent at: ' . date('Y-m-d H:i:s');
        $msg = new AMQPMessage($msgBody, [
            'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT
        ]);

        // Публикация сообщения
        $channel->basic_publish($msg, EXCHANGE_NAME, ROUTING_KEY);

        echo "[INFO] Сообщение передано: " . $msg->getBody() . "\n";

        // Ждем подтверждения от брокера (таймаут 5 сек)
        $channel->wait_for_pending_acks(5.0);
        
        $counter++;
        sleep(2);
    }

    echo "[INFO] Все {$maxMsg} сообщений переданы. Жду 20 секунд...\n";
    sleep(20);
  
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