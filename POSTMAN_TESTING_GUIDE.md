# 📬 Postman Testing Guide - TopDawg API

## 🚀 Quick Start (Local Testing)

This guide will help you test all TopDawg API endpoints using Postman with dummy data.

---

## 📋 Prerequisites

1. ✅ Laravel server running: `php artisan serve`
2. ✅ Database migrated: `php artisan migrate`
3. ✅ Postman installed

---

## 🔧 Setup Instructions

### Step 1: Import Postman Collection

You already have the collection file:
- **File:** `TopDawg_API.postman_collection.json`
- **Environment:** `TopDawg_Local.postman_environment.json`

**To Import:**
1. Open Postman
2. Click "Import" button (top left)
3. Drag and drop the `TopDawg_API.postman_collection.json` file
4. Repeat for `TopDawg_Local.postman_environment.json`

---

### Step 2: Generate Your API Key (First Time Only)

Before testing other endpoints, you need to generate an API key.

**In Postman:**

1. **Request:** `Enable Connection`
2. **Method:** POST
3. **URL:** `http://localhost:8000/api/v1/topdawg/connection/enable`
4. **Headers:** `Content-Type: application/json`
5. **Body (raw JSON):**

```json
{
  "tenant_id": 1,
  "tenant_code": "test_store",
  "db_name": "bonanza_db"
}
```

6. **Click Send**

**Expected Response:**
```json
{
  "success": true,
  "message": "TopDawg integration enabled successfully",
  "data": {
    "api_key": "bc_live_abc123...",
    "enabled": true,
    "tenant_id": 1,
    "webhook_urls": { ... }
  }
}
```

7. **COPY THE API KEY** - You'll need this for all other requests!

---

### Step 3: Update Postman Environment

1. Click on "Environments" (eye icon in top right)
2. Select "TopDawg_Local"
3. Update the `api_key` variable with your generated key
4. Click "Save"

---

## 📝 Testing All Endpoints

### 1️⃣ Health Check (No Auth Required)

**Request Details:**
- **Method:** GET
- **URL:** `http://localhost:8000/api/v1/topdawg/health`
- **Headers:** None needed
- **Body:** None

**Expected Response:**
```json
{
  "success": true,
  "message": "TopDawg API is healthy",
  "timestamp": "2025-11-29T11:22:49+00:00",
  "version": "1.0.0"
}
```

---

### 2️⃣ Configure Connection

**Request Details:**
- **Method:** POST
- **URL:** `http://localhost:8000/api/v1/topdawg/connection/configure`
- **Headers:** `Content-Type: application/json`
- **Body (raw JSON):**

```json
{
  "tenant_id": 1,
  "bearer_token": "dummy_topdawg_token_for_testing_123456",
  "account_email": "test@example.com",
  "auto_sync_inventory": true,
  "auto_push_orders": true
}
```

**Expected Response:**
```json
{
  "success": true,
  "message": "TopDawg configuration saved successfully",
  "data": {
    "account_email": "test@example.com",
    "auto_sync_inventory": true,
    "auto_push_orders": true
  }
}
```

---

### 3️⃣ Sync Products

**Request Details:**
- **Method:** POST
- **URL:** `http://localhost:8000/api/v1/topdawg/products/sync`
- **Headers:**
  - `Content-Type: application/json`
  - `Authorization: Bearer {{api_key}}`
- **Body (raw JSON):**

```json
{
  "products": [
    {
      "tdid": "TD-DEMO-001",
      "name": "Wireless Bluetooth Headphones",
      "sku": "WBH-001",
      "description": "Premium wireless headphones with noise cancellation",
      "cost_price": 45.00,
      "sales_price": 89.99,
      "quantity": 150,
      "brand": "AudioTech",
      "upc": "123456789012",
      "department": "Electronics",
      "section": "Audio",
      "category": "Headphones",
      "pack_of": 1,
      "international_shipping": "yes",
      "weight": 0.3,
      "dimensions": {
        "length": 20,
        "width": 18,
        "height": 8
      },
      "images": [
        "https://example.com/headphones-1.jpg",
        "https://example.com/headphones-2.jpg"
      ],
      "product_images": [
        "https://example.com/headphones-main.jpg"
      ],
      "channel_restrictions": [],
      "msrp": 129.99,
      "variant_group_id": null
    },
    {
      "tdid": "TD-DEMO-002",
      "name": "Wireless Mouse - Black",
      "sku": "WM-002-BLK",
      "description": "Ergonomic wireless mouse",
      "cost_price": 15.00,
      "sales_price": 29.99,
      "quantity": 200,
      "brand": "TechGear",
      "upc": "123456789013",
      "images": ["https://example.com/mouse-black.jpg"],
      "variant_group_id": "VG-MOUSE-01"
    },
    {
      "tdid": "TD-DEMO-003",
      "name": "Wireless Mouse - White",
      "sku": "WM-002-WHT",
      "description": "Ergonomic wireless mouse",
      "cost_price": 15.00,
      "sales_price": 29.99,
      "quantity": 180,
      "brand": "TechGear",
      "upc": "123456789014",
      "images": ["https://example.com/mouse-white.jpg"],
      "variant_group_id": "VG-MOUSE-01"
    }
  ]
}
```

**Expected Response:**
```json
{
  "success": true,
  "message": "Product sync completed successfully",
  "data": {
    "synced_count": 3,
    "failed_count": 0,
    "success": [
      {
        "tdid": "TD-DEMO-001",
        "product_id": 1,
        "action": "created"
      },
      {
        "tdid": "TD-DEMO-002",
        "product_id": 2,
        "action": "created"
      },
      {
        "tdid": "TD-DEMO-003",
        "product_id": 3,
        "action": "created"
      }
    ],
    "failed": []
  }
}
```

---

### 4️⃣ Update Inventory

**Request Details:**
- **Method:** POST
- **URL:** `http://localhost:8000/api/v1/topdawg/inventory/update`
- **Headers:**
  - `Content-Type: application/json`
  - `Authorization: Bearer {{api_key}}`
- **Body (raw JSON):**

```json
{
  "updates": [
    {
      "tdid": "TD-DEMO-001",
      "quantity": 175
    },
    {
      "tdid": "TD-DEMO-002",
      "quantity": 220
    },
    {
      "tdid": "TD-DEMO-003",
      "quantity": 195
    }
  ]
}
```

**Expected Response:**
```json
{
  "success": true,
  "message": "Inventory update completed successfully",
  "data": {
    "updated_count": 3,
    "failed_count": 0,
    "success": [
      {
        "tdid": "TD-DEMO-001",
        "variant_id": 1,
        "quantity": 175
      }
    ],
    "failed": []
  }
}
```

---

### 5️⃣ Update Prices

**Request Details:**
- **Method:** POST
- **URL:** `http://localhost:8000/api/v1/topdawg/prices/update`
- **Headers:**
  - `Content-Type: application/json`
  - `Authorization: Bearer {{api_key}}`
- **Body (raw JSON):**

```json
{
  "updates": [
    {
      "tdid": "TD-DEMO-001",
      "cost_price": 47.00,
      "sales_price": 94.99
    },
    {
      "tdid": "TD-DEMO-002",
      "cost_price": 16.00,
      "sales_price": 32.99
    }
  ]
}
```

**Expected Response:**
```json
{
  "success": true,
  "message": "Price update completed",
  "data": {
    "updated_count": 2,
    "failed_count": 0
  }
}
```

---

### 6️⃣ Update Fulfillment (Processing)

**Request Details:**
- **Method:** POST
- **URL:** `http://localhost:8000/api/v1/topdawg/fulfillment/update`
- **Headers:**
  - `Content-Type: application/json`
  - `Authorization: Bearer {{api_key}}`
- **Body (raw JSON):**

```json
{
  "order_reference": "1",
  "status": "processing"
}
```

**Expected Response:**
```json
{
  "success": true,
  "message": "Fulfillment updated successfully",
  "data": {
    "success": true,
    "order_id": 1,
    "fulfillment_status": "processing"
  }
}
```

---

### 7️⃣ Update Fulfillment (Shipped with Tracking)

**Request Details:**
- **Method:** POST
- **URL:** `http://localhost:8000/api/v1/topdawg/fulfillment/update`
- **Headers:**
  - `Content-Type: application/json`
  - `Authorization: Bearer {{api_key}}`
- **Body (raw JSON):**

```json
{
  "order_reference": "1",
  "status": "shipped",
  "tracking_number": "1Z999AA10123456784",
  "carrier": "UPS",
  "shipping_label_url": "https://example.com/label-12345.pdf",
  "shipped_at": "2025-11-29T10:00:00Z",
  "estimated_delivery": "2025-12-02T17:00:00Z",
  "items": [
    {
      "tdid": "TD-DEMO-001",
      "quantity": 2,
      "shipped": true
    }
  ]
}
```

**Expected Response:**
```json
{
  "success": true,
  "message": "Fulfillment updated successfully",
  "data": {
    "success": true,
    "order_id": 1,
    "fulfillment_status": "shipped"
  }
}
```

---

### 8️⃣ Product Update Webhook

**Request Details:**
- **Method:** POST
- **URL:** `http://localhost:8000/api/v1/topdawg/webhook/product-update`
- **Headers:**
  - `Content-Type: application/json`
  - `Authorization: Bearer {{api_key}}`
- **Body (raw JSON):**

```json
{
  "products": [
    {
      "tdid": "TD-DEMO-001",
      "name": "Wireless Bluetooth Headphones - Updated",
      "sales_price": 84.99,
      "quantity": 160
    }
  ]
}
```

**Expected Response:**
```json
{
  "success": true,
  "message": "Product updates processed",
  "data": {
    "synced_count": 1,
    "failed_count": 0
  }
}
```

---

### 9️⃣ Order Status Webhook

**Request Details:**
- **Method:** POST
- **URL:** `http://localhost:8000/api/v1/topdawg/webhook/order-status`
- **Headers:**
  - `Content-Type: application/json`
  - `Authorization: Bearer {{api_key}}`
- **Body (raw JSON):**

```json
{
  "order_reference": "1",
  "status": "delivered"
}
```

**Expected Response:**
```json
{
  "success": true,
  "message": "Order status updated",
  "data": {
    "order_reference": "1",
    "status": "delivered",
    "updated": true
  }
}
```

---

### 🔟 Delete Products

**Request Details:**
- **Method:** POST
- **URL:** `http://localhost:8000/api/v1/topdawg/products/delete`
- **Headers:**
  - `Content-Type: application/json`
  - `Authorization: Bearer {{api_key}}`
- **Body (raw JSON):**

```json
{
  "tdids": [
    "TD-DEMO-001",
    "TD-DEMO-002",
    "TD-DEMO-003"
  ]
}
```

**Expected Response:**
```json
{
  "success": true,
  "message": "Deleted 3 products successfully",
  "data": {
    "deleted_count": 3,
    "failed_count": 0,
    "details": {
      "deleted": ["TD-DEMO-001", "TD-DEMO-002", "TD-DEMO-003"],
      "failed": []
    }
  }
}
```

---

## 🎯 Complete Testing Workflow

Follow this order for the best testing experience:

1. **Health Check** - Verify API is running
2. **Enable Connection** - Generate API key
3. **Configure Connection** - Save dummy TopDawg token
4. **Sync Products** - Create test products
5. **Update Inventory** - Test inventory updates
6. **Update Prices** - Test price updates
7. **Update Fulfillment** - Test order status updates
8. **Webhooks** - Test webhook endpoints
9. **Delete Products** - Clean up test data

---

## 🔍 Troubleshooting

### Issue: "Unauthenticated" or 401 Error

**Solution:**
1. Make sure you generated an API key first
2. Copy the API key from the "Enable Connection" response
3. Update the `{{api_key}}` variable in Postman environment
4. Ensure the Authorization header is set correctly

### Issue: "Tenant not found" or 404 Error

**Solution:**
1. Make sure you ran migrations: `php artisan migrate`
2. Use `tenant_id: 1` in your requests
3. The tenant should be created when you enable the connection

### Issue: Server not responding

**Solution:**
1. Make sure Laravel server is running: `php artisan serve`
2. Check if the URL is correct: `http://localhost:8000`
3. Verify the database is accessible

### Issue: Validation errors

**Solution:**
1. Check that all required fields are present
2. Ensure JSON is properly formatted
3. Verify data types (strings, numbers, booleans)

---

## 📊 Sample Data Sets

### Minimal Product (Required fields only)
```json
{
  "products": [
    {
      "tdid": "TD-MIN-001",
      "name": "Minimal Test Product"
    }
  ]
}
```

### Complete Product (All fields)
```json
{
  "products": [
    {
      "tdid": "TD-FULL-001",
      "name": "Complete Test Product",
      "sku": "TEST-SKU-001",
      "description": "Full product with all fields",
      "cost_price": 25.00,
      "sales_price": 49.99,
      "quantity": 100,
      "brand": "TestBrand",
      "upc": "123456789012",
      "department": "Test Department",
      "section": "Test Section",
      "category": "Test Category",
      "pack_of": 1,
      "international_shipping": "yes",
      "weight": 1.5,
      "dimensions": {"length": 10, "width": 5, "height": 3},
      "images": ["https://example.com/img1.jpg"],
      "product_images": ["https://example.com/img2.jpg"],
      "channel_restrictions": ["amazon"],
      "msrp": 59.99,
      "variant_group_id": null
    }
  ]
}
```

---

## 📋 Checklist for Complete Testing

- [ ] Server is running (`php artisan serve`)
- [ ] Migrations are run (`php artisan migrate`)
- [ ] Postman collection imported
- [ ] API key generated via "Enable Connection"
- [ ] API key saved in Postman environment
- [ ] Health check returns success
- [ ] Products sync successfully
- [ ] Inventory updates work
- [ ] Price updates work
- [ ] Fulfillment updates work
- [ ] Webhooks process correctly
- [ ] Product deletion works

---

## 🎉 Success Criteria

You're successfully testing when:
- ✅ All endpoints return `"success": true`
- ✅ Products are created/updated in database
- ✅ Inventory and prices update correctly
- ✅ No authentication errors
- ✅ Proper error messages for invalid data

---

**Happy Testing! 🚀**

If you encounter any issues, check the Laravel logs:
```bash
tail -f storage/logs/laravel.log
```
