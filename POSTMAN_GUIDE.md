# TopDawg API - Postman Collection Guide

## Import the Collection

1. Open Postman
2. Click **Import** button (top left)
3. Select **File** tab
4. Import both files:
   - `TopDawg_API.postman_collection.json` (the collection)
   - `TopDawg_Local.postman_environment.json` (the environment)

## Setup

1. After importing, select the **"TopDawg - Local"** environment from the dropdown in the top right
2. The collection is pre-configured with:
   - Base URL: `http://localhost:8000`
   - Test API Key: `bc_live_test_key_0db4e5a79fc494181146072de517c501955be479`

## Available Endpoints

### 1. Health Check (No Auth Required)
**GET** `/api/v1/topdawg/health`
- Quick test to verify the API is running
- No authentication needed

### 2. Sync Products
**POST** `/api/v1/topdawg/products/sync`
- Syncs products from TopDawg to BonanzaConnect
- Includes examples with:
  - Simple products
  - Product variants with variant_group_id
  - Images, pricing, inventory

### 3. Update Inventory
**POST** `/api/v1/topdawg/inventory/update`
- Updates product quantities
- Batch update multiple products at once

### 4. Update Fulfillment
**POST** `/api/v1/topdawg/fulfillment/update`
- Updates order fulfillment status
- Includes tracking info, carrier, shipping label URL
- Multiple examples provided:
  - Full update with tracking
  - Simple status update (processing)
  - Delivered status

### 5. Cancel Fulfillment
**POST** `/api/v1/topdawg/fulfillment/cancel`
- Cancels an order
- Includes reason and refund amount

### 6. Delete Products
**POST** `/api/v1/topdawg/products/delete`
- Deletes products by TopDawg IDs
- Batch delete multiple products

### 7. Enable Connection
**POST** `/api/v1/topdawg/connection/enable`
- Generates new API key for tenant
- No auth required (would use session auth in production)

### 8. Configure Connection
**POST** `/api/v1/topdawg/connection/configure`
- Configures TopDawg credentials
- Stores bearer token for pushing orders to TopDawg

### 9. Connection Status
**GET** `/api/v1/topdawg/connection/status`
- Get sync statistics and connection info

## Authentication

Most endpoints require authentication using Bearer token:
```
Authorization: Bearer bc_live_test_key_0db4e5a79fc494181146072de517c501955be479
```

The collection automatically adds this header to authenticated requests.

## Testing Flow

**Recommended test sequence:**

1. **Health Check** - Verify API is running
2. **Sync Products** - Create test products
3. **Update Inventory** - Update quantities
4. **Connection Status** - View sync logs
5. **Update Fulfillment** - Test order updates
6. **Delete Products** - Clean up test data

## Environment Variables

You can edit environment variables in Postman:
- `base_url` - API base URL (default: http://localhost:8000)
- `api_key` - Bearer token for authentication
- `tenant_code` - Tenant identifier (for reference)

## Creating Additional Environments

For staging/production:

1. Duplicate the "TopDawg - Local" environment
2. Rename it (e.g., "TopDawg - Staging")
3. Update the variables:
   - `base_url`: Your staging/production URL
   - `api_key`: Production API key

## Response Codes

- **200** - Success
- **401** - Unauthorized (invalid/missing API key)
- **403** - Forbidden (integration disabled)
- **404** - Not found (order/product not found)
- **422** - Validation error (check request body)
- **500** - Server error

## Example Responses

### Success Response:
```json
{
    "success": true,
    "message": "Product sync completed",
    "data": {
        "synced_count": 3,
        "failed_count": 0,
        "products": [...],
        "errors": []
    }
}
```

### Error Response:
```json
{
    "success": false,
    "error": "Validation failed",
    "messages": {
        "products.0.tdid": ["The tdid field is required."]
    }
}
```

## Tips

- Use the **Tests** tab in Postman to add assertions
- Use **Pre-request Scripts** to generate dynamic data
- Save example responses for documentation
- Use **Collections Runner** for automated testing
- Export environment variables to share with team

## Troubleshooting

**401 Unauthorized:**
- Check that API key is set in environment
- Verify tenant exists in database with this API key

**500 Server Error:**
- Check Laravel logs: `storage/logs/laravel.log`
- Verify database connection
- Check that migrations have run

**Connection Refused:**
- Verify server is running: `php artisan serve --port=8000`
- Check that port 8000 is not blocked
