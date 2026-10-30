<?php
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/services/MongoDBService.php';

$mongo = MongoDBService::getInstance();
if (!$mongo->isConnected()) {
    echo "MongoDB not connected: " . $mongo->getLastError() . "\n";
    exit(1);
}

try {
    $cmd = [
        'createIndexes' => 'products',
        'indexes' => [
            [
                'name' => 'idx_products_sku_unique',
                'key' => ['sku' => 1],
                'unique' => true,
                'sparse' => true // sparse so any legacy documents without sku won't conflict
            ]
        ]
    ];
    $result = $mongo->executeCommand($cmd);
    echo "Index creation result:\n";
    print_r($result);
    echo "\nMongoDB unique index on products.sku successfully ensured! ✅\n";
} catch (Throwable $e) {
    echo "Index creation note/error: " . $e->getMessage() . "\n";
}

