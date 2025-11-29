<?php

/**
 * TopDawg API Integration Test Script
 * 
 * This script comprehensively tests all TopDawg API endpoints to verify
 * that the integration is working correctly.
 */

// Configuration
$baseUrl = 'http://localhost:8000/api/v1/topdawg';
$tenantId = 1;
$tenantCode = 'test_tenant';
$dbName = 'tenant_db';

// Colors for terminal output
class Colors {
    public static $green = "\033[32m";
    public static $red = "\033[31m";
    public static $yellow = "\033[33m";
    public static $blue = "\033[34m";
    public static $reset = "\033[0m";
}

// Test results tracker
$results = [
    'passed' => 0,
    'failed' => 0,
    'total' => 0,
];

$apiKey = null;

function printHeader($text) {
    echo Colors::$blue . "\n" . str_repeat('=', 80) . Colors::$reset . "\n";
    echo Colors::$blue . $text . Colors::$reset . "\n";
    echo Colors::$blue . str_repeat('=', 80) . Colors::$reset . "\n\n";
}

function printTest($name) {
    global $results;
    $results['total']++;
    echo Colors::$yellow . "[TEST {$results['total']}] " . Colors::$reset . $name . "... ";
}

function printPass($message = '') {
    global $results;
    $results['passed']++;
    echo Colors::$green . "✓ PASS" . Colors::$reset;
    if ($message) {
        echo " - " . $message;
    }
    echo "\n";
}

function printFail($message = '') {
    global $results;
    $results['failed']++;
    echo Colors::$red . "✗ FAIL" . Colors::$reset;
    if ($message) {
        echo " - " . $message;
    }
    echo "\n";
}

function makeRequest($method, $url, $data = null, $headers = []) {
    $ch = curl_init();
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    
    if ($data !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        $headers[] = 'Content-Type: application/json';
    }
    
    if (!empty($headers)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return [
        'code' => $httpCode,
        'body' => json_decode($response, true),
        'raw' => $response
    ];
}

printHeader("TOPDAWG API INTEGRATION TEST SUITE");

// ============================================================================
// PHASE 1: AUTHENTICATION & CONNECTION
// ============================================================================
printHeader("PHASE 1: AUTHENTICATION & CONNECTION");

// Test 1: Health Check (No Auth)
printTest("Health Check");
$response = makeRequest('GET', $baseUrl . '/health');
if ($response['code'] === 200 && $response['body']['success']) {
    printPass("API is healthy");
} else {
    printFail("Health check failed");
}

// Test 2: Enable Connection
printTest("Enable TopDawg Connection");
$response = makeRequest('POST', $baseUrl . '/connection/enable', [
    'tenant_id' => $tenantId,
    'tenant_code' => $tenantCode,
    'db_name' => $dbName,
]);
if ($response['code'] === 200 && isset($response['body']['data']['api_key'])) {
    $apiKey = $response['body']['data']['api_key'];
    printPass("API Key: " . substr($apiKey, 0, 20) . "...");
} else {
    printFail("Failed to generate API key");
    echo "Response: " . print_r($response['body'], true) . "\n";
    exit(1);
}

// Test 3: Configure Connection
printTest("Configure TopDawg Bearer Token");
$response = makeRequest('POST', $baseUrl . '/connection/configure', [
    'tenant_id' => $tenantId,
    'bearer_token' => 'test_bearer_token_12345',
    'account_email' => 'test@example.com',
    'auto_sync_inventory' => true,
    'auto_push_orders' => true,
]);
if ($response['code'] === 200 && $response['body']['success']) {
    printPass("Configuration saved");
} else {
    printFail("Failed to save configuration");
}

// Test 4: Test Authentication
printTest("Authentication with API Key");
$response = makeRequest('GET', $baseUrl . '/connection/status', null, [
    "Authorization: Bearer $apiKey"
]);
if ($response['code'] === 200) {
    printPass("Authentication successful");
} else {
    printFail("Authentication failed");
}

// Test 5: Test Invalid API Key
printTest("Reject Invalid API Key");
$response = makeRequest('GET', $baseUrl . '/connection/status', null, [
    "Authorization: Bearer invalid_key_123"
]);
if ($response['code'] === 401) {
    printPass("Invalid key rejected correctly");
} else {
    printFail("Should reject invalid key");
}

// ============================================================================
// PHASE 2: PRODUCT SYNC
// ============================================================================
printHeader("PHASE 2: PRODUCT SYNCHRONIZATION");

// Test 6: Sync New Products
printTest("Sync New Products (Create)");
$products = [
    [
        'tdid' => 'TD-TEST-001',
        'name' => 'Test Product 1',
        'sku' => 'TEST-SKU-001',
        'description' => 'This is a test product from TopDawg',
        'cost_price' => 25.00,
        'sales_price' => 49.99,
        'quantity' => 100,
        'brand' => 'TestBrand',
        'upc' => '123456789012',
        'images' => ['https://example.com/image1.jpg'],
        'variant_group_id' => null
    ],
    [
        'tdid' => 'TD-TEST-002',
        'name' => 'Test Product 2 - Red',
        'sku' => 'TEST-SKU-002-RED',
        'description' => 'Red variant of test product',
        'cost_price' => 30.00,
        'sales_price' => 59.99,
        'quantity' => 50,
        'brand' => 'TestBrand',
        'images' => ['https://example.com/image2.jpg'],
        'variant_group_id' => 'VG-001'
    ],
    [
        'tdid' => 'TD-TEST-003',
        'name' => 'Test Product 2 - Blue',
        'sku' => 'TEST-SKU-002-BLUE',
        'description' => 'Blue variant of test product',
        'cost_price' => 30.00,
        'sales_price' => 59.99,
        'quantity' => 75,
        'brand' => 'TestBrand',
        'images' => ['https://example.com/image3.jpg'],
        'variant_group_id' => 'VG-001'
    ],
];

$response = makeRequest('POST', $baseUrl . '/products/sync', [
    'products' => $products
], ["Authorization: Bearer $apiKey"]);

if ($response['code'] === 200 && $response['body']['data']['synced_count'] === 3) {
    printPass("Synced {$response['body']['data']['synced_count']} products");
} else {
    printFail("Failed to sync products");
    echo "Response: " . print_r($response['body'], true) . "\n";
}

// Test 7: Update Existing Products
printTest("Sync Existing Products (Update)");
$products[0]['name'] = 'Test Product 1 - UPDATED';
$products[0]['sales_price'] = 54.99;

$response = makeRequest('POST', $baseUrl . '/products/sync', [
    'products' => [$products[0]]
], ["Authorization: Bearer $apiKey"]);

if ($response['code'] === 200 && $response['body']['success']) {
    printPass("Updated product successfully");
} else {
    printFail("Failed to update product");
}

// Test 8: Sync Products - Validation Error
printTest("Product Sync Validation (Missing TDID)");
$response = makeRequest('POST', $baseUrl . '/products/sync', [
    'products' => [
        ['name' => 'Product without TDID']
    ]
], ["Authorization: Bearer $apiKey"]);

if ($response['code'] === 422) {
    printPass("Validation error caught correctly");
} else {
    printFail("Should validate required fields");
}

// ============================================================================
// PHASE 3: INVENTORY MANAGEMENT
// ============================================================================
printHeader("PHASE 3: INVENTORY MANAGEMENT");

// Test 9: Update Inventory
printTest("Update Product Inventory");
$response = makeRequest('POST', $baseUrl . '/inventory/update', [
    'updates' => [
        ['tdid' => 'TD-TEST-001', 'quantity' => 150],
        ['tdid' => 'TD-TEST-002', 'quantity' => 75],
        ['tdid' => 'TD-TEST-003', 'quantity' => 25],
    ]
], ["Authorization: Bearer $apiKey"]);

if ($response['code'] === 200 && $response['body']['data']['updated_count'] === 3) {
    printPass("Updated inventory for 3 products");
} else {
    printFail("Failed to update inventory");
}

// Test 10: Update Inventory - Product Not Found
printTest("Update Inventory for Non-Existent Product");
$response = makeRequest('POST', $baseUrl . '/inventory/update', [
    'updates' => [
        ['tdid' => 'TD-NONEXISTENT', 'quantity' => 100],
    ]
], ["Authorization: Bearer $apiKey"]);

if ($response['code'] === 200 && $response['body']['data']['failed_count'] >= 0) {
    printPass("Handled missing product gracefully");
} else {
    printFail("Should handle missing product");
}

// ============================================================================
// PHASE 4: PRICE UPDATES
// ============================================================================
printHeader("PHASE 4: PRICE UPDATES");

// Test 11: Update Prices
printTest("Update Product Prices");
$response = makeRequest('POST', $baseUrl . '/prices/update', [
    'updates' => [
        ['tdid' => 'TD-TEST-001', 'cost_price' => 27.00, 'sales_price' => 54.99],
        ['tdid' => 'TD-TEST-002', 'cost_price' => 32.00, 'sales_price' => 64.99],
    ]
], ["Authorization: Bearer $apiKey"]);

if ($response['code'] === 200 && $response['body']['success']) {
    printPass("Updated prices successfully");
} else {
    printFail("Failed to update prices");
}

// ============================================================================
// PHASE 5: ORDER FULFILLMENT
// ============================================================================
printHeader("PHASE 5: ORDER FULFILLMENT");

// Test 12: Update Fulfillment - Processing
printTest("Update Order Fulfillment (Processing)");
$response = makeRequest('POST', $baseUrl . '/fulfillment/update', [
    'order_reference' => '1',
    'status' => 'processing',
], ["Authorization: Bearer $apiKey"]);

if ($response['code'] === 200 && $response['body']['success']) {
    printPass("Fulfillment updated to processing");
} else {
    printFail("Failed to update fulfillment");
}

// Test 13: Update Fulfillment - Shipped
printTest("Update Order Fulfillment (Shipped)");
$response = makeRequest('POST', $baseUrl . '/fulfillment/update', [
    'order_reference' => '1',
    'status' => 'shipped',
    'tracking_number' => '1Z999AA10123456784',
    'carrier' => 'UPS',
    'shipped_at' => date('c'),
], ["Authorization: Bearer $apiKey"]);

if ($response['code'] === 200 && $response['body']['success']) {
    printPass("Fulfillment updated to shipped");
} else {
    printFail("Failed to update fulfillment");
}

// Test 14: Update Fulfillment - Delivered
printTest("Update Order Fulfillment (Delivered)");
$response = makeRequest('POST', $baseUrl . '/fulfillment/update', [
    'order_reference' => '1',
    'status' => 'delivered',
    'tracking_number' => '1Z999AA10123456784',
    'carrier' => 'UPS',
], ["Authorization: Bearer $apiKey"]);

if ($response['code'] === 200 && $response['body']['success']) {
    printPass("Fulfillment updated to delivered");
} else {
    printFail("Failed to update fulfillment");
}

// Test 15: Cancel Fulfillment
printTest("Cancel Order Fulfillment");
$response = makeRequest('POST', $baseUrl . '/fulfillment/cancel', [
    'order_reference' => '999',
    'reason' => 'Customer requested cancellation',
], ["Authorization: Bearer $apiKey"]);

if ($response['code'] === 200 && $response['body']['success']) {
    printPass("Cancellation processed");
} else {
    printFail("Failed to cancel order");
}

// ============================================================================
// PHASE 6: WEBHOOKS
// ============================================================================
printHeader("PHASE 6: WEBHOOKS");

// Test 16: Product Update Webhook
printTest("Product Update Webhook");
$response = makeRequest('POST', $baseUrl . '/webhook/product-update', [
    'products' => [
        [
            'tdid' => 'TD-TEST-001',
            'name' => 'Test Product 1 - Webhook Update',
            'sales_price' => 59.99,
        ]
    ]
], ["Authorization: Bearer $apiKey"]);

if ($response['code'] === 200 && $response['body']['success']) {
    printPass("Product webhook processed");
} else {
    printFail("Failed to process product webhook");
}

// Test 17: Order Status Webhook
printTest("Order Status Webhook");
$response = makeRequest('POST', $baseUrl . '/webhook/order-status', [
    'order_reference' => '1',
    'status' => 'shipped',
], ["Authorization: Bearer $apiKey"]);

if ($response['code'] === 200 && $response['body']['success']) {
    printPass("Order status webhook processed");
} else {
    printFail("Failed to process order status webhook");
}

// Test 18: Fulfillment Webhook
printTest("Fulfillment Webhook");
$response = makeRequest('POST', $baseUrl . '/webhook/fulfillment', [
    'order_reference' => '1',
    'status' => 'delivered',
    'tracking_number' => '1Z999AA10123456784',
    'carrier' => 'UPS',
], ["Authorization: Bearer $apiKey"]);

if ($response['code'] === 200) {
    printPass("Fulfillment webhook processed");
} else {
    printFail("Failed to process fulfillment webhook");
}

// ============================================================================
// PHASE 7: PRODUCT DELETION
// ============================================================================
printHeader("PHASE 7: PRODUCT DELETION");

// Test 19: Delete Products
printTest("Delete Products by TDID");
$response = makeRequest('POST', $baseUrl . '/products/delete', [
    'tdids' => ['TD-TEST-001', 'TD-TEST-002', 'TD-TEST-003']
], ["Authorization: Bearer $apiKey"]);

if ($response['code'] === 200 && $response['body']['success']) {
    printPass("Deleted {$response['body']['data']['deleted_count']} products");
} else {
    printFail("Failed to delete products");
}

// ============================================================================
// FINAL RESULTS
// ============================================================================
printHeader("TEST RESULTS SUMMARY");

$passRate = ($results['passed'] / $results['total']) * 100;
echo "Total Tests:  {$results['total']}\n";
echo Colors::$green . "Passed:       {$results['passed']}" . Colors::$reset . "\n";
echo Colors::$red . "Failed:       {$results['failed']}" . Colors::$reset . "\n";
echo "Pass Rate:    " . number_format($passRate, 1) . "%\n\n";

if ($results['failed'] === 0) {
    echo Colors::$green . "🎉 ALL TESTS PASSED! Integration is working perfectly." . Colors::$reset . "\n\n";
    exit(0);
} else {
    echo Colors::$red . "⚠️  SOME TESTS FAILED. Please review the failures above." . Colors::$reset . "\n\n";
    exit(1);
}
