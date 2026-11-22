<?php
/**
 * Copyright © Acme. All rights reserved.
 *
 * Sandbox install parameters for the integration tests. Defaults match the Warden environment;
 * CI overrides them with ACME_IT_* environment variables. Uses its own database and RabbitMQ
 * virtual host so test messages never reach the development consumer.
 */
declare(strict_types=1);

$env = static fn (string $name, string $default): string => (string)(getenv($name) ?: $default);

return [
    'db-host' => $env('ACME_IT_DB_HOST', 'db'),
    'db-user' => $env('ACME_IT_DB_USER', 'magento'),
    'db-password' => $env('ACME_IT_DB_PASSWORD', 'magento'),
    'db-name' => $env('ACME_IT_DB_NAME', 'magento_integration_tests'),
    'db-prefix' => '',
    'backend-frontname' => 'backend',
    'search-engine' => 'opensearch',
    'opensearch-host' => $env('ACME_IT_OPENSEARCH_HOST', 'opensearch'),
    'opensearch-port' => (int)$env('ACME_IT_OPENSEARCH_PORT', '9200'),
    'opensearch-index-prefix' => 'magento_integration_tests',
    'admin-user' => \Magento\TestFramework\Bootstrap::ADMIN_NAME,
    'admin-password' => \Magento\TestFramework\Bootstrap::ADMIN_PASSWORD,
    'admin-email' => \Magento\TestFramework\Bootstrap::ADMIN_EMAIL,
    'admin-firstname' => \Magento\TestFramework\Bootstrap::ADMIN_FIRSTNAME,
    'admin-lastname' => \Magento\TestFramework\Bootstrap::ADMIN_LASTNAME,
    'amqp-host' => $env('ACME_IT_AMQP_HOST', 'rabbitmq'),
    'amqp-port' => $env('ACME_IT_AMQP_PORT', '5672'),
    'amqp-user' => $env('ACME_IT_AMQP_USER', 'guest'),
    'amqp-password' => $env('ACME_IT_AMQP_PASSWORD', 'guest'),
    'amqp-virtualhost' => $env('ACME_IT_AMQP_VHOST', 'magento_integration_tests'),
    'consumers-wait-for-messages' => '0',
];
