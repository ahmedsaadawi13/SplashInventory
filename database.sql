-- FILE: /database.sql
-- SplashInventory - Complete Database Schema
-- Multi-tenant SaaS Inventory & Stock Tracking System

SET FOREIGN_KEY_CHECKS=0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- ====================================================================
-- CORE TABLES
-- ====================================================================

-- Tenants Table
CREATE TABLE `tenants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT 'USA',
  `postal_code` varchar(20) DEFAULT NULL,
  `tax_number` varchar(100) DEFAULT NULL,
  `default_currency` varchar(3) DEFAULT 'USD',
  `default_tax_rate` decimal(5,2) DEFAULT 0.00,
  `default_timezone` varchar(50) DEFAULT 'UTC',
  `tax_inclusive` tinyint(1) DEFAULT 0,
  `api_key` varchar(64) DEFAULT NULL,
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  UNIQUE KEY `api_key` (`api_key`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Users Table
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `role` enum('platform_admin','tenant_admin','inventory_manager','purchaser','sales_clerk','accountant','viewer') NOT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `tenant_id` (`tenant_id`),
  KEY `role` (`role`),
  KEY `status` (`status`),
  CONSTRAINT `users_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Audit Log Table
CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `entity_type` varchar(100) NOT NULL,
  `entity_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `user_id` (`user_id`),
  KEY `entity_type` (`entity_type`,`entity_id`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- SUBSCRIPTION & BILLING TABLES
-- ====================================================================

-- Subscription Plans Table
CREATE TABLE `subscription_plans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price_monthly` decimal(10,2) NOT NULL,
  `price_yearly` decimal(10,2) NOT NULL,
  `max_products` int(11) DEFAULT NULL,
  `max_warehouses` int(11) DEFAULT NULL,
  `max_users` int(11) DEFAULT NULL,
  `max_documents_per_month` int(11) DEFAULT NULL,
  `max_storage_mb` int(11) DEFAULT NULL,
  `features` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tenant Subscriptions Table
CREATE TABLE `tenant_subscriptions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `plan_id` int(11) NOT NULL,
  `status` enum('trialing','active','past_due','canceled','expired') DEFAULT 'trialing',
  `billing_cycle` enum('monthly','yearly') DEFAULT 'monthly',
  `trial_ends_at` timestamp NULL DEFAULT NULL,
  `current_period_start` timestamp NOT NULL,
  `current_period_end` timestamp NOT NULL,
  `canceled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `plan_id` (`plan_id`),
  KEY `status` (`status`),
  CONSTRAINT `tenant_subscriptions_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tenant_subscriptions_plan_fk` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Usage Tracker Table
CREATE TABLE `usage_tracker` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `products_count` int(11) DEFAULT 0,
  `warehouses_count` int(11) DEFAULT 0,
  `users_count` int(11) DEFAULT 0,
  `documents_count` int(11) DEFAULT 0,
  `storage_used_mb` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `period` (`period_start`,`period_end`),
  CONSTRAINT `usage_tracker_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Invoices Table
CREATE TABLE `invoices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `invoice_number` varchar(50) NOT NULL,
  `subscription_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `tax_amount` decimal(10,2) DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('draft','pending','paid','overdue','canceled') DEFAULT 'pending',
  `issue_date` date NOT NULL,
  `due_date` date NOT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_number` (`invoice_number`),
  KEY `tenant_id` (`tenant_id`),
  KEY `subscription_id` (`subscription_id`),
  KEY `status` (`status`),
  CONSTRAINT `invoices_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Payments Table
CREATE TABLE `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `payment_method` enum('credit_card','bank_transfer','paypal','stripe','dummy') DEFAULT 'dummy',
  `transaction_id` varchar(255) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('pending','completed','failed','refunded') DEFAULT 'pending',
  `payment_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `invoice_id` (`invoice_id`),
  KEY `status` (`status`),
  CONSTRAINT `payments_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payments_invoice_fk` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- MASTER DATA TABLES
-- ====================================================================

-- Categories Table
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `parent_id` (`parent_id`),
  KEY `status` (`status`),
  CONSTRAINT `categories_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Brands Table
CREATE TABLE `brands` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `status` (`status`),
  CONSTRAINT `brands_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Products Table
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `brand_id` int(11) DEFAULT NULL,
  `sku` varchar(100) NOT NULL,
  `barcode` varchar(100) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `unit_of_measure` varchar(50) DEFAULT 'pcs',
  `cost_price` decimal(15,2) DEFAULT 0.00,
  `selling_price` decimal(15,2) DEFAULT 0.00,
  `wholesale_price` decimal(15,2) DEFAULT 0.00,
  `retail_price` decimal(15,2) DEFAULT 0.00,
  `tax_rate` decimal(5,2) DEFAULT 0.00,
  `reorder_level` int(11) DEFAULT 0,
  `max_stock_level` int(11) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenant_sku` (`tenant_id`,`sku`),
  KEY `tenant_id` (`tenant_id`),
  KEY `category_id` (`category_id`),
  KEY `brand_id` (`brand_id`),
  KEY `barcode` (`barcode`),
  KEY `status` (`status`),
  CONSTRAINT `products_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `products_category_fk` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `products_brand_fk` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Warehouses Table
CREATE TABLE `warehouses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `name` varchar(255) NOT NULL,
  `type` enum('warehouse','store','showroom','branch') DEFAULT 'warehouse',
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `manager_name` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenant_code` (`tenant_id`,`code`),
  KEY `tenant_id` (`tenant_id`),
  KEY `status` (`status`),
  CONSTRAINT `warehouses_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Suppliers Table
CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `name` varchar(255) NOT NULL,
  `contact_person` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `mobile` varchar(50) DEFAULT NULL,
  `fax` varchar(50) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `tax_number` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `payment_terms` varchar(100) DEFAULT NULL,
  `credit_limit` decimal(15,2) DEFAULT 0.00,
  `opening_balance` decimal(15,2) DEFAULT 0.00,
  `current_balance` decimal(15,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenant_code` (`tenant_id`,`code`),
  KEY `tenant_id` (`tenant_id`),
  KEY `status` (`status`),
  CONSTRAINT `suppliers_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Customers Table
CREATE TABLE `customers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `name` varchar(255) NOT NULL,
  `contact_person` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `mobile` varchar(50) DEFAULT NULL,
  `fax` varchar(50) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `tax_number` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `payment_terms` varchar(100) DEFAULT NULL,
  `credit_limit` decimal(15,2) DEFAULT 0.00,
  `opening_balance` decimal(15,2) DEFAULT 0.00,
  `current_balance` decimal(15,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenant_code` (`tenant_id`,`code`),
  KEY `tenant_id` (`tenant_id`),
  KEY `status` (`status`),
  CONSTRAINT `customers_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- STOCK MANAGEMENT TABLES
-- ====================================================================

-- Stock On Hand Table
CREATE TABLE `stock_on_hand` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `warehouse_id` int(11) NOT NULL,
  `quantity` decimal(15,3) DEFAULT 0.000,
  `average_cost` decimal(15,2) DEFAULT 0.00,
  `last_movement_date` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenant_product_warehouse` (`tenant_id`,`product_id`,`warehouse_id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `product_id` (`product_id`),
  KEY `warehouse_id` (`warehouse_id`),
  CONSTRAINT `stock_on_hand_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_on_hand_product_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_on_hand_warehouse_fk` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Stock Movements Table
CREATE TABLE `stock_movements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `warehouse_id` int(11) NOT NULL,
  `movement_type` enum('initial_balance','purchase_receive','purchase_return','sales_issue','sales_return','adjustment_increase','adjustment_decrease','transfer_out','transfer_in') NOT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `reference_number` varchar(100) DEFAULT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `unit_cost` decimal(15,2) DEFAULT 0.00,
  `movement_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `product_id` (`product_id`),
  KEY `warehouse_id` (`warehouse_id`),
  KEY `movement_type` (`movement_type`),
  KEY `reference` (`reference_type`,`reference_id`),
  KEY `movement_date` (`movement_date`),
  CONSTRAINT `stock_movements_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_movements_product_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_movements_warehouse_fk` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Stock Transfers Table
CREATE TABLE `stock_transfers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `transfer_number` varchar(50) NOT NULL,
  `from_warehouse_id` int(11) NOT NULL,
  `to_warehouse_id` int(11) NOT NULL,
  `transfer_date` date NOT NULL,
  `status` enum('draft','sent','approved','completed','rejected') DEFAULT 'draft',
  `notes` text DEFAULT NULL,
  `requested_by` int(11) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transfer_number` (`transfer_number`),
  KEY `tenant_id` (`tenant_id`),
  KEY `from_warehouse_id` (`from_warehouse_id`),
  KEY `to_warehouse_id` (`to_warehouse_id`),
  KEY `status` (`status`),
  CONSTRAINT `stock_transfers_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_transfers_from_warehouse_fk` FOREIGN KEY (`from_warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_transfers_to_warehouse_fk` FOREIGN KEY (`to_warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Stock Transfer Items Table
CREATE TABLE `stock_transfer_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transfer_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `transfer_id` (`transfer_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `stock_transfer_items_transfer_fk` FOREIGN KEY (`transfer_id`) REFERENCES `stock_transfers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_transfer_items_product_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Stock Adjustments Table
CREATE TABLE `stock_adjustments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `adjustment_number` varchar(50) NOT NULL,
  `warehouse_id` int(11) NOT NULL,
  `adjustment_date` date NOT NULL,
  `reason` enum('damage','loss','shrinkage','correction','production','other') NOT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `adjustment_number` (`adjustment_number`),
  KEY `tenant_id` (`tenant_id`),
  KEY `warehouse_id` (`warehouse_id`),
  CONSTRAINT `stock_adjustments_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_adjustments_warehouse_fk` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Stock Adjustment Items Table
CREATE TABLE `stock_adjustment_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `adjustment_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `adjustment_type` enum('increase','decrease') NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `unit_cost` decimal(15,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `adjustment_id` (`adjustment_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `stock_adjustment_items_adjustment_fk` FOREIGN KEY (`adjustment_id`) REFERENCES `stock_adjustments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_adjustment_items_product_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- PURCHASE MANAGEMENT TABLES
-- ====================================================================

-- Purchase Orders Table
CREATE TABLE `purchase_orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `po_number` varchar(50) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `warehouse_id` int(11) NOT NULL,
  `order_date` date NOT NULL,
  `expected_delivery_date` date DEFAULT NULL,
  `status` enum('draft','sent','partially_received','fully_received','canceled') DEFAULT 'draft',
  `subtotal` decimal(15,2) DEFAULT 0.00,
  `discount_amount` decimal(15,2) DEFAULT 0.00,
  `tax_amount` decimal(15,2) DEFAULT 0.00,
  `total_amount` decimal(15,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `po_number` (`po_number`),
  KEY `tenant_id` (`tenant_id`),
  KEY `supplier_id` (`supplier_id`),
  KEY `warehouse_id` (`warehouse_id`),
  KEY `status` (`status`),
  CONSTRAINT `purchase_orders_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `purchase_orders_supplier_fk` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `purchase_orders_warehouse_fk` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Purchase Order Items Table
CREATE TABLE `purchase_order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `po_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `received_quantity` decimal(15,3) DEFAULT 0.000,
  `unit_price` decimal(15,2) NOT NULL,
  `discount_percent` decimal(5,2) DEFAULT 0.00,
  `discount_amount` decimal(15,2) DEFAULT 0.00,
  `tax_rate` decimal(5,2) DEFAULT 0.00,
  `tax_amount` decimal(15,2) DEFAULT 0.00,
  `total_amount` decimal(15,2) NOT NULL,
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `po_id` (`po_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `purchase_order_items_po_fk` FOREIGN KEY (`po_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `purchase_order_items_product_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Goods Received Notes (GRN) Table
CREATE TABLE `goods_received_notes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `grn_number` varchar(50) NOT NULL,
  `po_id` int(11) DEFAULT NULL,
  `supplier_id` int(11) NOT NULL,
  `warehouse_id` int(11) NOT NULL,
  `received_date` date NOT NULL,
  `status` enum('draft','completed') DEFAULT 'draft',
  `notes` text DEFAULT NULL,
  `received_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `grn_number` (`grn_number`),
  KEY `tenant_id` (`tenant_id`),
  KEY `po_id` (`po_id`),
  KEY `supplier_id` (`supplier_id`),
  KEY `warehouse_id` (`warehouse_id`),
  CONSTRAINT `goods_received_notes_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `goods_received_notes_po_fk` FOREIGN KEY (`po_id`) REFERENCES `purchase_orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `goods_received_notes_supplier_fk` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `goods_received_notes_warehouse_fk` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- GRN Items Table
CREATE TABLE `grn_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `grn_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `unit_cost` decimal(15,2) NOT NULL,
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `grn_id` (`grn_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `grn_items_grn_fk` FOREIGN KEY (`grn_id`) REFERENCES `goods_received_notes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `grn_items_product_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Supplier Invoices Table
CREATE TABLE `supplier_invoices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `invoice_number` varchar(50) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `grn_id` int(11) DEFAULT NULL,
  `po_id` int(11) DEFAULT NULL,
  `invoice_date` date NOT NULL,
  `due_date` date NOT NULL,
  `subtotal` decimal(15,2) DEFAULT 0.00,
  `discount_amount` decimal(15,2) DEFAULT 0.00,
  `tax_amount` decimal(15,2) DEFAULT 0.00,
  `total_amount` decimal(15,2) DEFAULT 0.00,
  `paid_amount` decimal(15,2) DEFAULT 0.00,
  `payment_status` enum('unpaid','partial','paid') DEFAULT 'unpaid',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_number` (`invoice_number`),
  KEY `tenant_id` (`tenant_id`),
  KEY `supplier_id` (`supplier_id`),
  KEY `grn_id` (`grn_id`),
  KEY `po_id` (`po_id`),
  KEY `payment_status` (`payment_status`),
  CONSTRAINT `supplier_invoices_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `supplier_invoices_supplier_fk` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `supplier_invoices_grn_fk` FOREIGN KEY (`grn_id`) REFERENCES `goods_received_notes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `supplier_invoices_po_fk` FOREIGN KEY (`po_id`) REFERENCES `purchase_orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Purchase Returns Table
CREATE TABLE `purchase_returns` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `return_number` varchar(50) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `warehouse_id` int(11) NOT NULL,
  `grn_id` int(11) DEFAULT NULL,
  `return_date` date NOT NULL,
  `reason` text DEFAULT NULL,
  `subtotal` decimal(15,2) DEFAULT 0.00,
  `tax_amount` decimal(15,2) DEFAULT 0.00,
  `total_amount` decimal(15,2) DEFAULT 0.00,
  `status` enum('draft','completed') DEFAULT 'draft',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `return_number` (`return_number`),
  KEY `tenant_id` (`tenant_id`),
  KEY `supplier_id` (`supplier_id`),
  KEY `warehouse_id` (`warehouse_id`),
  CONSTRAINT `purchase_returns_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `purchase_returns_supplier_fk` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `purchase_returns_warehouse_fk` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Purchase Return Items Table
CREATE TABLE `purchase_return_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `return_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `unit_cost` decimal(15,2) NOT NULL,
  `tax_rate` decimal(5,2) DEFAULT 0.00,
  `tax_amount` decimal(15,2) DEFAULT 0.00,
  `total_amount` decimal(15,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `return_id` (`return_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `purchase_return_items_return_fk` FOREIGN KEY (`return_id`) REFERENCES `purchase_returns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `purchase_return_items_product_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- SALES MANAGEMENT TABLES
-- ====================================================================

-- Quotations Table
CREATE TABLE `quotations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `quotation_number` varchar(50) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `quotation_date` date NOT NULL,
  `valid_until` date NOT NULL,
  `status` enum('draft','sent','accepted','rejected','expired') DEFAULT 'draft',
  `subtotal` decimal(15,2) DEFAULT 0.00,
  `discount_amount` decimal(15,2) DEFAULT 0.00,
  `tax_amount` decimal(15,2) DEFAULT 0.00,
  `total_amount` decimal(15,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `quotation_number` (`quotation_number`),
  KEY `tenant_id` (`tenant_id`),
  KEY `customer_id` (`customer_id`),
  KEY `status` (`status`),
  CONSTRAINT `quotations_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `quotations_customer_fk` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Quotation Items Table
CREATE TABLE `quotation_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `quotation_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `unit_price` decimal(15,2) NOT NULL,
  `discount_percent` decimal(5,2) DEFAULT 0.00,
  `discount_amount` decimal(15,2) DEFAULT 0.00,
  `tax_rate` decimal(5,2) DEFAULT 0.00,
  `tax_amount` decimal(15,2) DEFAULT 0.00,
  `total_amount` decimal(15,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `quotation_id` (`quotation_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `quotation_items_quotation_fk` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `quotation_items_product_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sales Orders Table
CREATE TABLE `sales_orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `so_number` varchar(50) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `warehouse_id` int(11) NOT NULL,
  `order_date` date NOT NULL,
  `expected_delivery_date` date DEFAULT NULL,
  `status` enum('draft','confirmed','processing','completed','canceled') DEFAULT 'draft',
  `subtotal` decimal(15,2) DEFAULT 0.00,
  `discount_amount` decimal(15,2) DEFAULT 0.00,
  `tax_amount` decimal(15,2) DEFAULT 0.00,
  `total_amount` decimal(15,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `so_number` (`so_number`),
  KEY `tenant_id` (`tenant_id`),
  KEY `customer_id` (`customer_id`),
  KEY `warehouse_id` (`warehouse_id`),
  KEY `status` (`status`),
  CONSTRAINT `sales_orders_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sales_orders_customer_fk` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sales_orders_warehouse_fk` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sales Order Items Table
CREATE TABLE `sales_order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `so_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `fulfilled_quantity` decimal(15,3) DEFAULT 0.000,
  `unit_price` decimal(15,2) NOT NULL,
  `discount_percent` decimal(5,2) DEFAULT 0.00,
  `discount_amount` decimal(15,2) DEFAULT 0.00,
  `tax_rate` decimal(5,2) DEFAULT 0.00,
  `tax_amount` decimal(15,2) DEFAULT 0.00,
  `total_amount` decimal(15,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `so_id` (`so_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `sales_order_items_so_fk` FOREIGN KEY (`so_id`) REFERENCES `sales_orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sales_order_items_product_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sales Invoices Table
CREATE TABLE `sales_invoices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `invoice_number` varchar(50) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `warehouse_id` int(11) NOT NULL,
  `so_id` int(11) DEFAULT NULL,
  `invoice_date` date NOT NULL,
  `due_date` date NOT NULL,
  `subtotal` decimal(15,2) DEFAULT 0.00,
  `discount_amount` decimal(15,2) DEFAULT 0.00,
  `tax_amount` decimal(15,2) DEFAULT 0.00,
  `total_amount` decimal(15,2) DEFAULT 0.00,
  `paid_amount` decimal(15,2) DEFAULT 0.00,
  `payment_status` enum('unpaid','partial','paid') DEFAULT 'unpaid',
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_number` (`invoice_number`),
  KEY `tenant_id` (`tenant_id`),
  KEY `customer_id` (`customer_id`),
  KEY `warehouse_id` (`warehouse_id`),
  KEY `so_id` (`so_id`),
  KEY `payment_status` (`payment_status`),
  CONSTRAINT `sales_invoices_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sales_invoices_customer_fk` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sales_invoices_warehouse_fk` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sales_invoices_so_fk` FOREIGN KEY (`so_id`) REFERENCES `sales_orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sales Invoice Items Table
CREATE TABLE `sales_invoice_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `invoice_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `unit_price` decimal(15,2) NOT NULL,
  `discount_percent` decimal(5,2) DEFAULT 0.00,
  `discount_amount` decimal(15,2) DEFAULT 0.00,
  `tax_rate` decimal(5,2) DEFAULT 0.00,
  `tax_amount` decimal(15,2) DEFAULT 0.00,
  `total_amount` decimal(15,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `invoice_id` (`invoice_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `sales_invoice_items_invoice_fk` FOREIGN KEY (`invoice_id`) REFERENCES `sales_invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sales_invoice_items_product_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sales Returns Table
CREATE TABLE `sales_returns` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `return_number` varchar(50) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `warehouse_id` int(11) NOT NULL,
  `invoice_id` int(11) DEFAULT NULL,
  `return_date` date NOT NULL,
  `reason` text DEFAULT NULL,
  `subtotal` decimal(15,2) DEFAULT 0.00,
  `tax_amount` decimal(15,2) DEFAULT 0.00,
  `total_amount` decimal(15,2) DEFAULT 0.00,
  `status` enum('draft','completed') DEFAULT 'draft',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `return_number` (`return_number`),
  KEY `tenant_id` (`tenant_id`),
  KEY `customer_id` (`customer_id`),
  KEY `warehouse_id` (`warehouse_id`),
  CONSTRAINT `sales_returns_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sales_returns_customer_fk` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sales_returns_warehouse_fk` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sales Return Items Table
CREATE TABLE `sales_return_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `return_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` decimal(15,3) NOT NULL,
  `unit_price` decimal(15,2) NOT NULL,
  `tax_rate` decimal(5,2) DEFAULT 0.00,
  `tax_amount` decimal(15,2) DEFAULT 0.00,
  `total_amount` decimal(15,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `return_id` (`return_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `sales_return_items_return_fk` FOREIGN KEY (`return_id`) REFERENCES `sales_returns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sales_return_items_product_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- NOTIFICATIONS TABLE
-- ====================================================================

-- Notifications Table
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `type` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `user_id` (`user_id`),
  KEY `is_read` (`is_read`),
  CONSTRAINT `notifications_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notifications_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- SEED DATA
-- ====================================================================

-- Insert Subscription Plans
INSERT INTO `subscription_plans` (`name`, `slug`, `description`, `price_monthly`, `price_yearly`, `max_products`, `max_warehouses`, `max_users`, `max_documents_per_month`, `max_storage_mb`, `features`, `is_active`) VALUES
('Starter', 'starter', 'Perfect for small businesses just getting started', 29.99, 299.99, 100, 2, 3, 500, 1024, 'Basic inventory management, Purchase orders, Sales invoices, Stock movements, Email support', 1),
('Professional', 'professional', 'For growing businesses with advanced needs', 79.99, 799.99, 1000, 5, 10, 2000, 5120, 'All Starter features, Multiple warehouses, Advanced reports, Stock transfers, Priority support', 1),
('Enterprise', 'enterprise', 'For large organizations with complex requirements', 199.99, 1999.99, NULL, NULL, NULL, NULL, NULL, 'All Professional features, Unlimited products, Unlimited warehouses, Unlimited users, API access, Dedicated support', 1);

-- Insert Demo Tenants
INSERT INTO `tenants` (`name`, `slug`, `email`, `phone`, `address`, `city`, `state`, `country`, `postal_code`, `tax_number`, `default_currency`, `default_tax_rate`, `default_timezone`, `tax_inclusive`, `api_key`, `status`) VALUES
('TechVision Inc', 'techvision', 'admin@techvision.com', '+1-555-0101', '123 Tech Street', 'San Francisco', 'CA', 'USA', '94105', 'TAX-001-TV', 'USD', 10.00, 'America/Los_Angeles', 0, '1234567890abcdef1234567890abcdef1234567890abcdef1234567890abcdef', 'active'),
('GlobalTrade Co', 'globaltrade', 'admin@globaltrade.com', '+1-555-0202', '456 Commerce Ave', 'New York', 'NY', 'USA', '10001', 'TAX-002-GT', 'USD', 8.00, 'America/New_York', 0, 'fedcba0987654321fedcba0987654321fedcba0987654321fedcba0987654321', 'active');

-- Insert Demo Users for Tenant 1 (TechVision)
INSERT INTO `users` (`tenant_id`, `email`, `password`, `first_name`, `last_name`, `phone`, `role`, `status`) VALUES
(0, 'admin@splashinventory.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Platform', 'Admin', '+1-555-0000', 'platform_admin', 'active'),
(1, 'admin@techvision.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John', 'Doe', '+1-555-0101', 'tenant_admin', 'active'),
(1, 'inventory@techvision.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sarah', 'Johnson', '+1-555-0102', 'inventory_manager', 'active'),
(1, 'purchase@techvision.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mike', 'Wilson', '+1-555-0103', 'purchaser', 'active'),
(1, 'sales@techvision.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Emily', 'Brown', '+1-555-0104', 'sales_clerk', 'active'),
(1, 'accountant@techvision.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'David', 'Miller', '+1-555-0105', 'accountant', 'active');

-- Insert Demo Users for Tenant 2 (GlobalTrade)
INSERT INTO `users` (`tenant_id`, `email`, `password`, `first_name`, `last_name`, `phone`, `role`, `status`) VALUES
(2, 'admin@globaltrade.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane', 'Smith', '+1-555-0201', 'tenant_admin', 'active'),
(2, 'inventory@globaltrade.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Robert', 'Davis', '+1-555-0202', 'inventory_manager', 'active');

-- Insert Tenant Subscriptions
INSERT INTO `tenant_subscriptions` (`tenant_id`, `plan_id`, `status`, `billing_cycle`, `trial_ends_at`, `current_period_start`, `current_period_end`) VALUES
(1, 2, 'active', 'monthly', NULL, '2025-01-01 00:00:00', '2025-02-01 00:00:00'),
(2, 1, 'active', 'yearly', NULL, '2025-01-01 00:00:00', '2026-01-01 00:00:00');

-- Insert Usage Tracker
INSERT INTO `usage_tracker` (`tenant_id`, `period_start`, `period_end`, `products_count`, `warehouses_count`, `users_count`, `documents_count`, `storage_used_mb`) VALUES
(1, '2025-01-01', '2025-01-31', 25, 3, 5, 48, 125),
(2, '2025-01-01', '2025-01-31', 15, 2, 2, 22, 85);

-- Insert Demo Invoices
INSERT INTO `invoices` (`tenant_id`, `invoice_number`, `subscription_id`, `amount`, `tax_amount`, `total_amount`, `status`, `issue_date`, `due_date`, `paid_at`) VALUES
(1, 'SUB-INV-2025-001', 1, 79.99, 6.40, 86.39, 'paid', '2025-01-01', '2025-01-15', '2025-01-05 10:30:00'),
(2, 'SUB-INV-2025-002', 2, 299.99, 24.00, 323.99, 'paid', '2025-01-01', '2025-01-15', '2025-01-03 14:20:00');

-- Insert Demo Payments
INSERT INTO `payments` (`tenant_id`, `invoice_id`, `payment_method`, `transaction_id`, `amount`, `status`, `payment_date`) VALUES
(1, 1, 'dummy', 'TXN-2025-001', 86.39, 'completed', '2025-01-05 10:30:00'),
(2, 2, 'dummy', 'TXN-2025-002', 323.99, 'completed', '2025-01-03 14:20:00');

-- Insert Demo Categories for Tenant 1
INSERT INTO `categories` (`tenant_id`, `parent_id`, `name`, `code`, `description`, `status`) VALUES
(1, NULL, 'Electronics', 'ELEC', 'Electronic devices and components', 'active'),
(1, NULL, 'Computer Hardware', 'COMP', 'Computer parts and peripherals', 'active'),
(1, NULL, 'Office Supplies', 'OFFICE', 'Office equipment and supplies', 'active'),
(1, 1, 'Mobile Phones', 'MOBILE', 'Smartphones and accessories', 'active'),
(1, 1, 'Tablets', 'TABLET', 'Tablets and accessories', 'active');

-- Insert Demo Categories for Tenant 2
INSERT INTO `categories` (`tenant_id`, `parent_id`, `name`, `code`, `description`, `status`) VALUES
(2, NULL, 'Apparel', 'APPAREL', 'Clothing and fashion items', 'active'),
(2, NULL, 'Accessories', 'ACCESS', 'Fashion accessories', 'active');

-- Insert Demo Brands for Tenant 1
INSERT INTO `brands` (`tenant_id`, `name`, `code`, `description`, `status`) VALUES
(1, 'Apple', 'APPLE', 'Apple Inc.', 'active'),
(1, 'Samsung', 'SAMSUNG', 'Samsung Electronics', 'active'),
(1, 'Dell', 'DELL', 'Dell Technologies', 'active'),
(1, 'HP', 'HP', 'Hewlett-Packard', 'active'),
(1, 'Logitech', 'LOGITECH', 'Logitech International', 'active');

-- Insert Demo Warehouses for Tenant 1
INSERT INTO `warehouses` (`tenant_id`, `code`, `name`, `type`, `address`, `city`, `state`, `country`, `postal_code`, `phone`, `email`, `manager_name`, `status`) VALUES
(1, 'WH-MAIN', 'Main Warehouse', 'warehouse', '100 Storage Lane', 'San Francisco', 'CA', 'USA', '94105', '+1-555-1001', 'warehouse@techvision.com', 'Tom Anderson', 'active'),
(1, 'BR-SF-01', 'San Francisco Store', 'store', '200 Market Street', 'San Francisco', 'CA', 'USA', '94102', '+1-555-1002', 'sf-store@techvision.com', 'Lisa Chen', 'active'),
(1, 'BR-LA-01', 'Los Angeles Branch', 'branch', '300 Sunset Blvd', 'Los Angeles', 'CA', 'USA', '90028', '+1-555-1003', 'la-branch@techvision.com', 'James Rodriguez', 'active');

-- Insert Demo Warehouses for Tenant 2
INSERT INTO `warehouses` (`tenant_id`, `code`, `name`, `type`, `address`, `city`, `state`, `country`, `postal_code`, `phone`, `manager_name`, `status`) VALUES
(2, 'WH-NY-01', 'New York Warehouse', 'warehouse', '400 Broadway', 'New York', 'NY', 'USA', '10013', '+1-555-2001', 'Rachel Green', 'active'),
(2, 'ST-NY-01', 'Manhattan Store', 'store', '500 Fifth Avenue', 'New York', 'NY', 'USA', '10036', '+1-555-2002', 'Monica Geller', 'active');

-- Insert Demo Products for Tenant 1
INSERT INTO `products` (`tenant_id`, `category_id`, `brand_id`, `sku`, `barcode`, `name`, `description`, `unit_of_measure`, `cost_price`, `selling_price`, `wholesale_price`, `retail_price`, `tax_rate`, `reorder_level`, `max_stock_level`, `status`) VALUES
(1, 4, 1, 'SKU-IP14-128', '1234567890001', 'iPhone 14 128GB', 'Apple iPhone 14 with 128GB storage', 'pcs', 699.00, 899.00, 849.00, 899.00, 10.00, 10, 100, 'active'),
(1, 4, 1, 'SKU-IP14-256', '1234567890002', 'iPhone 14 256GB', 'Apple iPhone 14 with 256GB storage', 'pcs', 799.00, 999.00, 949.00, 999.00, 10.00, 10, 100, 'active'),
(1, 4, 2, 'SKU-S23-128', '1234567890003', 'Samsung Galaxy S23', 'Samsung Galaxy S23 smartphone', 'pcs', 649.00, 849.00, 799.00, 849.00, 10.00, 10, 100, 'active'),
(1, 5, 1, 'SKU-IPAD-64', '1234567890004', 'iPad Air 64GB', 'Apple iPad Air with 64GB storage', 'pcs', 499.00, 649.00, 599.00, 649.00, 10.00, 5, 50, 'active'),
(1, 5, 2, 'SKU-TAB-S8', '1234567890005', 'Samsung Galaxy Tab S8', 'Samsung Galaxy Tab S8 tablet', 'pcs', 449.00, 599.00, 549.00, 599.00, 10.00, 5, 50, 'active'),
(1, 2, 3, 'SKU-DELL-XPS', '1234567890006', 'Dell XPS 13 Laptop', 'Dell XPS 13 inch laptop', 'pcs', 999.00, 1299.00, 1199.00, 1299.00, 10.00, 5, 30, 'active'),
(1, 2, 4, 'SKU-HP-ELITE', '1234567890007', 'HP EliteBook 840', 'HP EliteBook 840 G9', 'pcs', 1099.00, 1399.00, 1299.00, 1399.00, 10.00, 5, 30, 'active'),
(1, 2, 5, 'SKU-LOG-MX3', '1234567890008', 'Logitech MX Master 3', 'Wireless mouse', 'pcs', 59.00, 99.00, 89.00, 99.00, 10.00, 20, 100, 'active'),
(1, 2, 5, 'SKU-LOG-KB', '1234567890009', 'Logitech MX Keys', 'Wireless keyboard', 'pcs', 79.00, 119.00, 109.00, 119.00, 10.00, 15, 80, 'active'),
(1, 3, NULL, 'SKU-PEN-BLK', '1234567890010', 'Ballpoint Pen Black', 'Black ballpoint pen', 'pcs', 0.50, 1.50, 1.00, 1.50, 10.00, 100, 1000, 'active');

-- Insert Demo Suppliers for Tenant 1
INSERT INTO `suppliers` (`tenant_id`, `code`, `name`, `contact_person`, `email`, `phone`, `mobile`, `tax_number`, `address`, `city`, `state`, `country`, `postal_code`, `payment_terms`, `credit_limit`, `opening_balance`, `current_balance`, `status`) VALUES
(1, 'SUP-001', 'Tech Distributors Inc', 'Mark Stevens', 'sales@techdist.com', '+1-555-3001', '+1-555-3002', 'TAX-SUP-001', '1000 Distribution Way', 'Oakland', 'CA', 'USA', '94601', 'Net 30', 50000.00, 0.00, 0.00, 'active'),
(1, 'SUP-002', 'Global Electronics Supply', 'Nancy White', 'orders@globalelec.com', '+1-555-3003', '+1-555-3004', 'TAX-SUP-002', '2000 Supply Street', 'San Jose', 'CA', 'USA', '95101', 'Net 45', 75000.00, 0.00, 0.00, 'active'),
(1, 'SUP-003', 'Office Supplies Pro', 'Kevin Lee', 'info@officesuppliespro.com', '+1-555-3005', '+1-555-3006', 'TAX-SUP-003', '3000 Commerce Blvd', 'Sacramento', 'CA', 'USA', '95814', 'Net 30', 25000.00, 0.00, 0.00, 'active');

-- Insert Demo Customers for Tenant 1
INSERT INTO `customers` (`tenant_id`, `code`, `name`, `contact_person`, `email`, `phone`, `mobile`, `tax_number`, `address`, `city`, `state`, `country`, `postal_code`, `payment_terms`, `credit_limit`, `opening_balance`, `current_balance`, `status`) VALUES
(1, 'CUST-001', 'Bay Area Retailers', 'Susan Clark', 'purchasing@bayarearetailers.com', '+1-555-4001', '+1-555-4002', 'TAX-CUST-001', '4000 Retail Plaza', 'San Francisco', 'CA', 'USA', '94110', 'Net 30', 30000.00, 0.00, 0.00, 'active'),
(1, 'CUST-002', 'Silicon Valley Tech Store', 'Chris Martinez', 'orders@svtechstore.com', '+1-555-4003', '+1-555-4004', 'TAX-CUST-002', '5000 Tech Avenue', 'Palo Alto', 'CA', 'USA', '94301', 'Net 45', 50000.00, 0.00, 0.00, 'active'),
(1, 'CUST-003', 'LA Electronics Hub', 'Patricia Garcia', 'sales@laelectronicshub.com', '+1-555-4005', '+1-555-4006', 'TAX-CUST-003', '6000 Electronics Way', 'Los Angeles', 'CA', 'USA', '90001', 'Net 30', 40000.00, 0.00, 0.00, 'active'),
(1, 'CUST-004', 'Walk-in Customer', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Cash', 0.00, 0.00, 0.00, 'active');

-- Insert Stock On Hand for Tenant 1
INSERT INTO `stock_on_hand` (`tenant_id`, `product_id`, `warehouse_id`, `quantity`, `average_cost`, `last_movement_date`) VALUES
(1, 1, 1, 50.000, 699.00, '2025-01-15'),
(1, 1, 2, 25.000, 699.00, '2025-01-15'),
(1, 2, 1, 30.000, 799.00, '2025-01-15'),
(1, 2, 2, 15.000, 799.00, '2025-01-15'),
(1, 3, 1, 40.000, 649.00, '2025-01-15'),
(1, 4, 1, 25.000, 499.00, '2025-01-15'),
(1, 5, 1, 20.000, 449.00, '2025-01-15'),
(1, 6, 1, 15.000, 999.00, '2025-01-15'),
(1, 7, 1, 10.000, 1099.00, '2025-01-15'),
(1, 8, 1, 50.000, 59.00, '2025-01-15'),
(1, 9, 1, 40.000, 79.00, '2025-01-15'),
(1, 10, 1, 500.000, 0.50, '2025-01-15');

-- Insert Stock Movements for Tenant 1
INSERT INTO `stock_movements` (`tenant_id`, `product_id`, `warehouse_id`, `movement_type`, `reference_type`, `reference_number`, `quantity`, `unit_cost`, `movement_date`, `notes`, `created_by`) VALUES
(1, 1, 1, 'initial_balance', 'initial', 'INIT-001', 50.000, 699.00, '2025-01-01', 'Initial stock for iPhone 14 128GB', 2),
(1, 1, 2, 'initial_balance', 'initial', 'INIT-002', 25.000, 699.00, '2025-01-01', 'Initial stock for iPhone 14 128GB at SF Store', 2),
(1, 2, 1, 'initial_balance', 'initial', 'INIT-003', 30.000, 799.00, '2025-01-01', 'Initial stock for iPhone 14 256GB', 2),
(1, 3, 1, 'initial_balance', 'initial', 'INIT-004', 40.000, 649.00, '2025-01-01', 'Initial stock for Samsung Galaxy S23', 2),
(1, 8, 1, 'initial_balance', 'initial', 'INIT-005', 50.000, 59.00, '2025-01-01', 'Initial stock for Logitech MX Master 3', 2);

-- Insert Demo Purchase Orders for Tenant 1
INSERT INTO `purchase_orders` (`tenant_id`, `po_number`, `supplier_id`, `warehouse_id`, `order_date`, `expected_delivery_date`, `status`, `subtotal`, `discount_amount`, `tax_amount`, `total_amount`, `created_by`) VALUES
(1, 'PO-20250115-ABC123', 1, 1, '2025-01-15', '2025-01-22', 'sent', 34950.00, 0.00, 3495.00, 38445.00, 4),
(1, 'PO-20250118-DEF456', 2, 1, '2025-01-18', '2025-01-25', 'draft', 24950.00, 0.00, 2495.00, 27445.00, 4);

-- Insert PO Items
INSERT INTO `purchase_order_items` (`po_id`, `product_id`, `quantity`, `received_quantity`, `unit_price`, `discount_percent`, `discount_amount`, `tax_rate`, `tax_amount`, `total_amount`) VALUES
(1, 1, 50.000, 0.000, 699.00, 0.00, 0.00, 10.00, 3495.00, 38445.00),
(2, 6, 25.000, 0.000, 999.00, 0.00, 0.00, 10.00, 2497.50, 27472.50);

-- Insert Demo Quotations for Tenant 1
INSERT INTO `quotations` (`tenant_id`, `quotation_number`, `customer_id`, `quotation_date`, `valid_until`, `status`, `subtotal`, `discount_amount`, `tax_amount`, `total_amount`, `created_by`) VALUES
(1, 'QT-20250110-XYZ789', 1, '2025-01-10', '2025-01-24', 'sent', 4495.00, 0.00, 449.50, 4944.50, 5);

-- Insert Quotation Items
INSERT INTO `quotation_items` (`quotation_id`, `product_id`, `quantity`, `unit_price`, `discount_percent`, `discount_amount`, `tax_rate`, `tax_amount`, `total_amount`) VALUES
(1, 1, 5.000, 899.00, 0.00, 0.00, 10.00, 449.50, 4944.50);

-- Insert Demo Sales Invoices for Tenant 1
INSERT INTO `sales_invoices` (`tenant_id`, `invoice_number`, `customer_id`, `warehouse_id`, `invoice_date`, `due_date`, `subtotal`, `discount_amount`, `tax_amount`, `total_amount`, `paid_amount`, `payment_status`, `created_by`) VALUES
(1, 'INV-20250112-001', 4, 2, '2025-01-12', '2025-01-12', 899.00, 0.00, 89.90, 988.90, 988.90, 'paid', 5),
(1, 'INV-20250113-002', 1, 1, '2025-01-13', '2025-02-12', 4495.00, 0.00, 449.50, 4944.50, 0.00, 'unpaid', 5);

-- Insert Sales Invoice Items
INSERT INTO `sales_invoice_items` (`invoice_id`, `product_id`, `quantity`, `unit_price`, `discount_percent`, `discount_amount`, `tax_rate`, `tax_amount`, `total_amount`) VALUES
(1, 1, 1.000, 899.00, 0.00, 0.00, 10.00, 89.90, 988.90),
(2, 1, 5.000, 899.00, 0.00, 0.00, 10.00, 449.50, 4944.50);

SET FOREIGN_KEY_CHECKS=1;
COMMIT;
