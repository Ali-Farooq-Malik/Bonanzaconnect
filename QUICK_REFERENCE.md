# 🚀 TopDawg API - Quick Reference Card

## Base URL
```
http://localhost:8000/api/v1/topdawg
```

## 📋 Quick Start (3 Steps)

### Step 1: Enable Integration
```bash
curl -X POST http://localhost:8000/api/v1/topdawg/connection/enable \
  -H "Content-Type: application/json" \
  -d '{"tenant_id": 1, "tenant_code": "test", "db_name": "tenant_db"}'
```
**Save the `api_key` from response!**

### Step 2: Configure TopDawg Token
```bash
curl -X POST http://localhost:8000/api/v1/topdawg/connection/configure \
  -H "Content-Type: application/json" \
  -d '{"tenant_id": 1, "bearer_token": "YOUR_TD_TOKEN", "account_email": "test@example.com"}'
```

### Step 3: Run Tests
```bash
php test_topdawg_api.php
```

---

## 🔑 Authentication

Every request (except health & setup) needs:
```
Authorization: Bearer YOUR_API_KEY
```

---

## 📦 Common Endpoints

### Health Check
```bash
curl http://localhost:8000/api/v1/topdawg/health
```

### Sync Products
```bash
curl -X POST http://localhost:8000/api/v1/topdawg/products/sync \
  -H "Authorization: Bearer YOUR_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "products": [{
      "tdid": "TD-001",
      "name": "Test Product",
      "cost_price": 25.00,
      "sales_price": 49.99,
      "quantity": 100
    }]
  }'
```

### Update Inventory
```bash
curl -X POST http://localhost:8000/api/v1/topdawg/inventory/update \
  -H "Authorization: Bearer YOUR_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "updates": [
      {"tdid": "TD-001", "quantity": 150}
    ]
  }'
```

### Update Prices
```bash
curl -X POST http://localhost:8000/api/v1/topdawg/prices/update \
  -H "Authorization: Bearer YOUR_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "updates": [
      {"tdid": "TD-001", "cost_price": 27.00, "sales_price": 54.99}
    ]
  }'
```

### Update Fulfillment
```bash
curl -X POST http://localhost:8000/api/v1/topdawg/fulfillment/update \
  -H "Authorization: Bearer YOUR_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "order_reference": "1",
    "status": "shipped",
    "tracking_number": "1Z999AA10123456784",
    "carrier": "UPS"
  }'
```

### Create Order (to TopDawg)
```bash
curl -X POST http://localhost:8000/api/v1/topdawg/orders \
  -H "Authorization: Bearer YOUR_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{"order_id": 123, "tenant_id": 1}'
```

### Get Order Status
```bash
curl http://localhost:8000/api/v1/topdawg/orders/123?tenant_id=1 \
  -H "Authorization: Bearer YOUR_API_KEY"
```

### Get Tracking Info
```bash
curl http://localhost:8000/api/v1/topdawg/orders/123/tracking \
  -H "Authorization: Bearer YOUR_API_KEY"
```

### Delete Products
```bash
curl -X POST http://localhost:8000/api/v1/topdawg/products/delete \
  -H "Authorization: Bearer YOUR_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{"tdids": ["TD-001", "TD-002"]}'
```

---

## 🎯 All 16 Endpoints

| # | Method | Endpoint | Auth | Purpose |
|---|--------|----------|------|---------|
| 1 | GET | `/health` | ❌ | Health check |
| 2 | POST | `/connection/enable` | ❌ | Generate API key |
| 3 | POST | `/connection/configure` | ❌ | Save credentials |
| 4 | GET | `/connection/status` | ✅ | Connection status |
| 5 | POST | `/products/sync` | ✅ | Sync products |
| 6 | POST | `/products/delete` | ✅ | Delete products |
| 7 | POST | `/inventory/update` | ✅ | Update inventory |
| 8 | POST | `/prices/update` | ✅ | Update prices |
| 9 | POST | `/orders` | ✅ | Create order |
| 10 | GET | `/orders/{id}` | ✅ | Get order status |
| 11 | GET | `/orders/{id}/tracking` | ✅ | Get tracking |
| 12 | POST | `/fulfillment/update` | ✅ | Update fulfillment |
| 13 | POST | `/fulfillment/cancel` | ✅ | Cancel order |
| 14 | POST | `/webhook/product-update` | ✅ | Product webhook |
| 15 | POST | `/webhook/order-status` | ✅ | Status webhook |
| 16 | POST | `/webhook/fulfillment` | ✅ | Fulfillment webhook |

---

## ✅ Test Results

```
Total Tests:  19
Passed:       19
Failed:       0
Pass Rate:    100.0%

🎉 ALL TESTS PASSED!
```

---

## 📚 Documentation Files

1. **API_DOCUMENTATION.md** - Complete endpoint reference
2. **walkthrough.md** - Implementation details
3. **implementation_plan.md** - Technical plan
4. **TopDawg_API.postman_collection.json** - Postman collection

---

## 🔍 Troubleshooting

### Check Logs
```sql
SELECT * FROM topdawg_sync_logs 
WHERE status = 'failed' 
ORDER BY created_at DESC 
LIMIT 10;
```

### Test Authentication
```bash
curl http://localhost:8000/api/v1/topdawg/connection/status \
  -H "Authorization: Bearer YOUR_API_KEY"
```

Expected: `200 OK`

### Invalid Key Test
```bash
curl http://localhost:8000/api/v1/topdawg/connection/status \
  -H "Authorization: Bearer invalid_key"
```

Expected: `401 Unauthorized`

---

## 📝 Key Features

✅ **5/5 Requirements Implemented**
- API Key Authentication ✅
- Product Sync ✅
- Order Creation ✅
- Product Updates ✅
- Order Progress Tracking ✅

✅ **All Endpoints Working**
- 16 API endpoints
- Full CRUD operations
- Webhook support
- Comprehensive error handling

✅ **Production Ready**
- Database migrations complete
- Comprehensive testing done
- Full documentation provided
- Code cleaned and optimized

---

## 🚀 Production Deployment

1. Update base URL to production domain
2. Configure webhooks with TopDawg
3. Enable SSL/TLS
4. Monitor sync logs
5. Set up cron jobs (if needed)

---

**Last Updated:** November 29, 2025  
**Version:** 1.0.0  
**Status:** ✅ Production Ready
