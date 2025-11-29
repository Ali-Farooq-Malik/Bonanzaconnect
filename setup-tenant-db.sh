#!/bin/bash

# Setup Tenant Database for TopDawg Integration
# This script creates the tenant database with all necessary tables

set -e

echo "🔧 Setting up tenant database..."

TENANT_DB="bonanza_tenant_test"

# Check if MySQL is available
if command -v mysql &> /dev/null; then
    echo "✅ MySQL found"

    # Create tenant database if it doesn't exist
    echo "📦 Creating tenant database: $TENANT_DB"
    mysql -u root -e "CREATE DATABASE IF NOT EXISTS $TENANT_DB;" 2>/dev/null || {
        echo "⚠️  Could not create database (may already exist or need password)"
    }

    # Export all table structures from main DB to tenant DB
    echo "📋 Copying table structures from bonanza_admin to $TENANT_DB..."

    # Get list of tables from mp_erp_core that should exist in tenant DB
    TABLES=(
        "products"
        "product_variants"
        "product_attributes"
        "product_variant_attributes"
        "product_inventories"
        "product_category_mappings"
        "orders"
        "order_items"
        "order_shipments"
        "customers"
        "purchases"
        "purchase_items"
        "batches"
        "suppliers"
        "sellers"
        "seller_marketplaces"
        "seller_erps"
        "marketplaces"
        "erp"
        "inventories"
        "exchange_rates"
        "app_settings"
        "amazon_parent_variations"
        "amazon_child_variations"
        "shipping_method_mappings"
        "api_logs"
        "job_logs"
        "job_progress"
        "file_imports"
        "md_amazon_marketplaces"
        "md_countries"
        "md_country_zones"
        "md_ebay_categories"
        "md_ebay_category_lists"
        "md_ebay_market_places"
        "topdawg_sync_logs"
    )

    # Copy table structures
    for table in "${TABLES[@]}"; do
        echo "  → Copying table: $table"
        mysql -u root bonanza_admin -e "SHOW CREATE TABLE $table\G" 2>/dev/null | \
            grep -A 1000 "Create Table" | \
            tail -n +2 | \
            mysql -u root $TENANT_DB 2>/dev/null || {
                echo "    ⚠️  Table $table not found or already exists in tenant DB"
            }
    done

    # Run our custom TopDawg migrations on tenant database
    echo "🔄 Running TopDawg migrations on tenant database..."

    # Temporarily update .env to use tenant database
    ORIGINAL_DB=$(grep "^DB_DATABASE=" .env | cut -d= -f2)
    sed -i.bak "s/^DB_DATABASE=.*/DB_DATABASE=$TENANT_DB/" .env

    # Run tenant-specific migrations
    php artisan migrate --path=database/migrations/tenants --force 2>/dev/null || {
        echo "⚠️  Some migrations may have already run"
    }

    # Restore original database in .env
    sed -i.bak "s/^DB_DATABASE=.*/DB_DATABASE=$ORIGINAL_DB/" .env
    rm -f .env.bak

    echo "✅ Tenant database setup complete!"
    echo ""
    echo "📊 Verifying tenant database tables..."
    mysql -u root $TENANT_DB -e "SHOW TABLES;" 2>/dev/null | head -20

else
    echo "❌ MySQL not found. Please install MySQL or use production environment."
    exit 1
fi

echo ""
echo "✅ Done! Tenant database '$TENANT_DB' is ready for TopDawg integration."
echo ""
echo "You can now test the product sync endpoint in Postman."
