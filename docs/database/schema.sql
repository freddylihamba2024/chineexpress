-- ============================================================
-- CHINE EXPRESS RDC
-- Schéma relationnel de référence - MySQL 8.0+
-- Version : 1.0 | Modèle hybride | Catalogue hybride | Paiement via Chine Express
-- Encodage : utf8mb4 | Moteur : InnoDB
--
-- IMPORTANT :
-- 1. Exécuter dans une base vide (ou adapter le nom de la base).
-- 2. Les montants sont stockés en DECIMAL et accompagnés d'une devise.
-- 3. Le paiement client et le décaissement fournisseur sont distincts.
-- 4. Les prix de commande/devis sont des instantanés : ne pas les recalculer
--    à partir du catalogue courant.
-- ============================================================

CREATE DATABASE IF NOT EXISTS chine_express_rdc
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE chine_express_rdc;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 01. RÉFÉRENTIELS GÉOGRAPHIQUES ET DEVISES
-- ------------------------------------------------------------
CREATE TABLE countries (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  iso2 CHAR(2) NOT NULL UNIQUE,
  iso3 CHAR(3) NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  phone_code VARCHAR(10) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE provinces (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  country_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  UNIQUE KEY uq_province_country_name (country_id, name),
  CONSTRAINT fk_provinces_country FOREIGN KEY (country_id) REFERENCES countries(id)
) ENGINE=InnoDB;

CREATE TABLE cities (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  province_id BIGINT UNSIGNED NULL,
  country_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  UNIQUE KEY uq_city_country_province_name (country_id, province_id, name),
  CONSTRAINT fk_cities_country FOREIGN KEY (country_id) REFERENCES countries(id),
  CONSTRAINT fk_cities_province FOREIGN KEY (province_id) REFERENCES provinces(id)
) ENGINE=InnoDB;

CREATE TABLE currencies (
  code CHAR(3) PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  symbol VARCHAR(10) NULL,
  decimal_places TINYINT UNSIGNED NOT NULL DEFAULT 2,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE exchange_rates (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  base_currency CHAR(3) NOT NULL,
  quote_currency CHAR(3) NOT NULL,
  rate DECIMAL(20,8) NOT NULL,
  effective_at DATETIME NOT NULL,
  source VARCHAR(120) NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_exchange_pair_date (base_currency, quote_currency, effective_at),
  CONSTRAINT fk_exchange_base FOREIGN KEY (base_currency) REFERENCES currencies(code),
  CONSTRAINT fk_exchange_quote FOREIGN KEY (quote_currency) REFERENCES currencies(code),
  CONSTRAINT chk_exchange_rate_positive CHECK (rate > 0)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 02. UTILISATEURS, RÔLES ET ADRESSES
-- ------------------------------------------------------------
CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(100) NOT NULL,
  last_name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NULL UNIQUE,
  phone VARCHAR(30) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  account_type ENUM('individual','business','staff') NOT NULL DEFAULT 'individual',
  status ENUM('pending','active','suspended','closed') NOT NULL DEFAULT 'pending',
  email_verified_at DATETIME NULL,
  phone_verified_at DATETIME NULL,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  KEY idx_users_status (status)
) ENGINE=InnoDB;

CREATE TABLE roles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(60) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  description VARCHAR(255) NULL,
  is_system TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE permissions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(100) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  module VARCHAR(60) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE user_roles (
  user_id BIGINT UNSIGNED NOT NULL,
  role_id BIGINT UNSIGNED NOT NULL,
  assigned_by BIGINT UNSIGNED NULL,
  assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, role_id),
  CONSTRAINT fk_user_roles_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_user_roles_role FOREIGN KEY (role_id) REFERENCES roles(id),
  CONSTRAINT fk_user_roles_assigner FOREIGN KEY (assigned_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE role_permissions (
  role_id BIGINT UNSIGNED NOT NULL,
  permission_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  CONSTRAINT fk_role_permissions_role FOREIGN KEY (role_id) REFERENCES roles(id),
  CONSTRAINT fk_role_permissions_permission FOREIGN KEY (permission_id) REFERENCES permissions(id)
) ENGINE=InnoDB;

CREATE TABLE addresses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  country_id BIGINT UNSIGNED NOT NULL,
  province_id BIGINT UNSIGNED NULL,
  city_id BIGINT UNSIGNED NULL,
  label VARCHAR(80) NULL,
  recipient_name VARCHAR(160) NOT NULL,
  recipient_phone VARCHAR(30) NOT NULL,
  address_line1 VARCHAR(255) NOT NULL,
  address_line2 VARCHAR(255) NULL,
  postal_code VARCHAR(30) NULL,
  landmark VARCHAR(255) NULL,
  address_type ENUM('billing','delivery','other') NOT NULL DEFAULT 'delivery',
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_addresses_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_addresses_country FOREIGN KEY (country_id) REFERENCES countries(id),
  CONSTRAINT fk_addresses_province FOREIGN KEY (province_id) REFERENCES provinces(id),
  CONSTRAINT fk_addresses_city FOREIGN KEY (city_id) REFERENCES cities(id),
  KEY idx_addresses_user (user_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 03. CATALOGUE ET VARIANTES
-- ------------------------------------------------------------
CREATE TABLE categories (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  parent_id BIGINT UNSIGNED NULL,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(150) NOT NULL UNIQUE,
  description TEXT NULL,
  image_path VARCHAR(500) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_categories_parent FOREIGN KEY (parent_id) REFERENCES categories(id)
) ENGINE=InnoDB;

CREATE TABLE products (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id BIGINT UNSIGNED NULL,
  sku VARCHAR(80) NULL UNIQUE,
  name VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  short_description VARCHAR(500) NULL,
  description LONGTEXT NULL,
  brand VARCHAR(120) NULL,
  product_type ENUM('physical','service') NOT NULL DEFAULT 'physical',
  listing_mode ENUM('curated','marketplace','both') NOT NULL DEFAULT 'curated',
  publication_status ENUM('draft','pending_review','published','rejected','archived') NOT NULL DEFAULT 'draft',
  created_by BIGINT UNSIGNED NULL,
  published_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id),
  CONSTRAINT fk_products_creator FOREIGN KEY (created_by) REFERENCES users(id),
  KEY idx_products_category_status (category_id, publication_status),
  FULLTEXT KEY ft_products_search (name, short_description, description)
) ENGINE=InnoDB;

CREATE TABLE product_images (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL,
  image_url VARCHAR(1000) NOT NULL,
  alt_text VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_product_images_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  KEY idx_product_images_product (product_id, sort_order)
) ENGINE=InnoDB;

CREATE TABLE product_attributes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  code VARCHAR(100) NOT NULL UNIQUE,
  data_type ENUM('text','number','boolean','color','size') NOT NULL DEFAULT 'text'
) ENGINE=InnoDB;

CREATE TABLE product_attribute_values (
  product_id BIGINT UNSIGNED NOT NULL,
  attribute_id BIGINT UNSIGNED NOT NULL,
  value VARCHAR(255) NOT NULL,
  PRIMARY KEY (product_id, attribute_id, value),
  CONSTRAINT fk_pav_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_pav_attribute FOREIGN KEY (attribute_id) REFERENCES product_attributes(id)
) ENGINE=InnoDB;

CREATE TABLE product_variants (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL,
  sku VARCHAR(100) NULL UNIQUE,
  variant_name VARCHAR(160) NOT NULL,
  attributes_json JSON NULL,
  indicative_price DECIMAL(18,2) NULL,
  currency_code CHAR(3) NULL,
  minimum_order_quantity INT UNSIGNED NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_variants_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_variants_currency FOREIGN KEY (currency_code) REFERENCES currencies(code),
  CONSTRAINT chk_variant_price CHECK (indicative_price IS NULL OR indicative_price >= 0)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 04. SOURCES EXTERNES ET IMPORTATION DE PRODUITS
-- ------------------------------------------------------------
CREATE TABLE external_platforms (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  base_url VARCHAR(500) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE product_sources (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL,
  platform_id BIGINT UNSIGNED NOT NULL,
  source_url VARCHAR(1500) NOT NULL,
  external_product_id VARCHAR(160) NULL,
  source_title VARCHAR(500) NULL,
  source_price DECIMAL(18,2) NULL,
  source_currency CHAR(3) NULL,
  minimum_order_quantity INT UNSIGNED NULL,
  last_checked_at DATETIME NULL,
  source_status ENUM('active','unavailable','unverified') NOT NULL DEFAULT 'unverified',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_product_sources_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_product_sources_platform FOREIGN KEY (platform_id) REFERENCES external_platforms(id),
  CONSTRAINT fk_product_sources_currency FOREIGN KEY (source_currency) REFERENCES currencies(code),
  KEY idx_product_sources_external (platform_id, external_product_id)
) ENGINE=InnoDB;

CREATE TABLE catalog_import_jobs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  source_url VARCHAR(1500) NOT NULL,
  platform_id BIGINT UNSIGNED NULL,
  requested_by BIGINT UNSIGNED NULL,
  status ENUM('queued','processing','completed','failed','needs_review') NOT NULL DEFAULT 'queued',
  imported_product_id BIGINT UNSIGNED NULL,
  raw_payload JSON NULL,
  error_message TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at DATETIME NULL,
  CONSTRAINT fk_import_platform FOREIGN KEY (platform_id) REFERENCES external_platforms(id),
  CONSTRAINT fk_import_user FOREIGN KEY (requested_by) REFERENCES users(id),
  CONSTRAINT fk_import_product FOREIGN KEY (imported_product_id) REFERENCES products(id),
  KEY idx_import_status_date (status, created_at)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 05. FOURNISSEURS ET OFFRES
-- ------------------------------------------------------------
CREATE TABLE suppliers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  platform_id BIGINT UNSIGNED NULL,
  external_supplier_id VARCHAR(160) NULL,
  country_id BIGINT UNSIGNED NOT NULL,
  city_id BIGINT UNSIGNED NULL,
  website_url VARCHAR(1000) NULL,
  profile_url VARCHAR(1500) NULL,
  verification_status ENUM('unverified','in_review','verified','rejected') NOT NULL DEFAULT 'unverified',
  supplier_type ENUM('manufacturer','trading_company','wholesaler','other') NOT NULL DEFAULT 'other',
  notes TEXT NULL,
  status ENUM('active','inactive','blocked') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_suppliers_platform FOREIGN KEY (platform_id) REFERENCES external_platforms(id),
  CONSTRAINT fk_suppliers_country FOREIGN KEY (country_id) REFERENCES countries(id),
  CONSTRAINT fk_suppliers_city FOREIGN KEY (city_id) REFERENCES cities(id),
  KEY idx_suppliers_status_country (status, country_id)
) ENGINE=InnoDB;

CREATE TABLE supplier_contacts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  supplier_id BIGINT UNSIGNED NOT NULL,
  contact_name VARCHAR(160) NULL,
  email VARCHAR(190) NULL,
  phone VARCHAR(40) NULL,
  messaging_app VARCHAR(40) NULL,
  messaging_handle VARCHAR(160) NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  CONSTRAINT fk_supplier_contacts_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE supplier_products (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  supplier_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  supplier_product_url VARCHAR(1500) NULL,
  supplier_sku VARCHAR(100) NULL,
  current_unit_price DECIMAL(18,2) NULL,
  currency_code CHAR(3) NULL,
  moq INT UNSIGNED NOT NULL DEFAULT 1,
  lead_time_days SMALLINT UNSIGNED NULL,
  is_preferred TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('active','inactive','unverified') NOT NULL DEFAULT 'unverified',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_supplier_products_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
  CONSTRAINT fk_supplier_products_product FOREIGN KEY (product_id) REFERENCES products(id),
  CONSTRAINT fk_supplier_products_currency FOREIGN KEY (currency_code) REFERENCES currencies(code),
  UNIQUE KEY uq_supplier_product (supplier_id, product_id),
  KEY idx_supplier_products_product (product_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 06. DEMANDES CLIENTS
-- ------------------------------------------------------------
CREATE TABLE inquiries (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  inquiry_number VARCHAR(40) NOT NULL UNIQUE,
  customer_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(200) NULL,
  message TEXT NULL,
  preferred_currency CHAR(3) NOT NULL,
  destination_address_id BIGINT UNSIGNED NULL,
  status ENUM('submitted','under_review','supplier_search','quoted','accepted','rejected','cancelled','converted') NOT NULL DEFAULT 'submitted',
  assigned_to BIGINT UNSIGNED NULL,
  submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  closed_at DATETIME NULL,
  CONSTRAINT fk_inquiries_customer FOREIGN KEY (customer_id) REFERENCES users(id),
  CONSTRAINT fk_inquiries_currency FOREIGN KEY (preferred_currency) REFERENCES currencies(code),
  CONSTRAINT fk_inquiries_address FOREIGN KEY (destination_address_id) REFERENCES addresses(id),
  CONSTRAINT fk_inquiries_assignee FOREIGN KEY (assigned_to) REFERENCES users(id),
  KEY idx_inquiries_customer_status (customer_id, status)
) ENGINE=InnoDB;

CREATE TABLE inquiry_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  inquiry_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NULL,
  variant_id BIGINT UNSIGNED NULL,
  product_name_snapshot VARCHAR(250) NOT NULL,
  reference_url VARCHAR(1500) NULL,
  requested_quantity INT UNSIGNED NOT NULL,
  requested_specifications JSON NULL,
  customer_note TEXT NULL,
  CONSTRAINT fk_inquiry_items_inquiry FOREIGN KEY (inquiry_id) REFERENCES inquiries(id) ON DELETE CASCADE,
  CONSTRAINT fk_inquiry_items_product FOREIGN KEY (product_id) REFERENCES products(id),
  CONSTRAINT fk_inquiry_items_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id),
  CONSTRAINT chk_inquiry_qty CHECK (requested_quantity > 0)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 07. CONSULTATIONS FOURNISSEURS ET DEVIS CLIENTS
-- ------------------------------------------------------------
CREATE TABLE supplier_quotes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  inquiry_item_id BIGINT UNSIGNED NOT NULL,
  supplier_id BIGINT UNSIGNED NOT NULL,
  supplier_product_id BIGINT UNSIGNED NULL,
  quoted_quantity INT UNSIGNED NOT NULL,
  unit_price DECIMAL(18,2) NOT NULL,
  currency_code CHAR(3) NOT NULL,
  moq INT UNSIGNED NULL,
  production_days SMALLINT UNSIGNED NULL,
  valid_until DATETIME NULL,
  supplier_reference VARCHAR(160) NULL,
  notes TEXT NULL,
  status ENUM('received','selected','rejected','expired') NOT NULL DEFAULT 'received',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_supplier_quotes_item FOREIGN KEY (inquiry_item_id) REFERENCES inquiry_items(id),
  CONSTRAINT fk_supplier_quotes_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
  CONSTRAINT fk_supplier_quotes_supplier_product FOREIGN KEY (supplier_product_id) REFERENCES supplier_products(id),
  CONSTRAINT fk_supplier_quotes_currency FOREIGN KEY (currency_code) REFERENCES currencies(code),
  CONSTRAINT chk_supplier_quote_price CHECK (unit_price >= 0)
) ENGINE=InnoDB;

CREATE TABLE customer_quotes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  quote_number VARCHAR(40) NOT NULL UNIQUE,
  inquiry_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NOT NULL,
  currency_code CHAR(3) NOT NULL,
  merchandise_subtotal DECIMAL(18,2) NOT NULL DEFAULT 0,
  service_fee DECIMAL(18,2) NOT NULL DEFAULT 0,
  other_fees DECIMAL(18,2) NOT NULL DEFAULT 0,
  shipping_estimate DECIMAL(18,2) NULL,
  total_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
  exchange_rate_snapshot DECIMAL(20,8) NULL,
  terms TEXT NULL,
  status ENUM('draft','sent','accepted','rejected','expired','withdrawn') NOT NULL DEFAULT 'draft',
  valid_until DATETIME NULL,
  created_by BIGINT UNSIGNED NULL,
  sent_at DATETIME NULL,
  responded_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_customer_quotes_inquiry FOREIGN KEY (inquiry_id) REFERENCES inquiries(id),
  CONSTRAINT fk_customer_quotes_customer FOREIGN KEY (customer_id) REFERENCES users(id),
  CONSTRAINT fk_customer_quotes_currency FOREIGN KEY (currency_code) REFERENCES currencies(code),
  CONSTRAINT fk_customer_quotes_creator FOREIGN KEY (created_by) REFERENCES users(id),
  KEY idx_customer_quotes_customer_status (customer_id, status)
) ENGINE=InnoDB;

CREATE TABLE customer_quote_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  quote_id BIGINT UNSIGNED NOT NULL,
  inquiry_item_id BIGINT UNSIGNED NULL,
  supplier_quote_id BIGINT UNSIGNED NULL,
  product_id BIGINT UNSIGNED NULL,
  description VARCHAR(500) NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  unit_price DECIMAL(18,2) NOT NULL,
  line_total DECIMAL(18,2) NOT NULL,
  currency_code CHAR(3) NOT NULL,
  CONSTRAINT fk_quote_items_quote FOREIGN KEY (quote_id) REFERENCES customer_quotes(id) ON DELETE CASCADE,
  CONSTRAINT fk_quote_items_inquiry_item FOREIGN KEY (inquiry_item_id) REFERENCES inquiry_items(id),
  CONSTRAINT fk_quote_items_supplier_quote FOREIGN KEY (supplier_quote_id) REFERENCES supplier_quotes(id),
  CONSTRAINT fk_quote_items_product FOREIGN KEY (product_id) REFERENCES products(id),
  CONSTRAINT fk_quote_items_currency FOREIGN KEY (currency_code) REFERENCES currencies(code),
  CONSTRAINT chk_quote_item_qty CHECK (quantity > 0)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 08. COMMANDES CLIENTS
-- ------------------------------------------------------------
CREATE TABLE orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_number VARCHAR(40) NOT NULL UNIQUE,
  customer_id BIGINT UNSIGNED NOT NULL,
  quote_id BIGINT UNSIGNED NULL UNIQUE,
  currency_code CHAR(3) NOT NULL,
  merchandise_subtotal DECIMAL(18,2) NOT NULL DEFAULT 0,
  service_fee DECIMAL(18,2) NOT NULL DEFAULT 0,
  other_fees DECIMAL(18,2) NOT NULL DEFAULT 0,
  shipping_amount DECIMAL(18,2) NULL,
  total_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
  amount_paid DECIMAL(18,2) NOT NULL DEFAULT 0,
  payment_status ENUM('unpaid','partially_paid','paid','refunded','partially_refunded') NOT NULL DEFAULT 'unpaid',
  order_status ENUM('awaiting_payment','confirmed','procurement','in_production','ready_to_ship','shipping','arrived','delivery','completed','cancelled','on_hold') NOT NULL DEFAULT 'awaiting_payment',
  delivery_address_id BIGINT UNSIGNED NULL,
  customer_note TEXT NULL,
  internal_note TEXT NULL,
  confirmed_at DATETIME NULL,
  completed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES users(id),
  CONSTRAINT fk_orders_quote FOREIGN KEY (quote_id) REFERENCES customer_quotes(id),
  CONSTRAINT fk_orders_currency FOREIGN KEY (currency_code) REFERENCES currencies(code),
  CONSTRAINT fk_orders_address FOREIGN KEY (delivery_address_id) REFERENCES addresses(id),
  KEY idx_orders_customer_status (customer_id, order_status),
  KEY idx_orders_created (created_at)
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NULL,
  variant_id BIGINT UNSIGNED NULL,
  product_name_snapshot VARCHAR(250) NOT NULL,
  sku_snapshot VARCHAR(100) NULL,
  specifications_snapshot JSON NULL,
  quantity INT UNSIGNED NOT NULL,
  unit_price DECIMAL(18,2) NOT NULL,
  line_total DECIMAL(18,2) NOT NULL,
  currency_code CHAR(3) NOT NULL,
  CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id),
  CONSTRAINT fk_order_items_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id),
  CONSTRAINT fk_order_items_currency FOREIGN KEY (currency_code) REFERENCES currencies(code),
  CONSTRAINT chk_order_item_qty CHECK (quantity > 0)
) ENGINE=InnoDB;

CREATE TABLE order_status_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  old_status VARCHAR(40) NULL,
  new_status VARCHAR(40) NOT NULL,
  note VARCHAR(1000) NULL,
  changed_by BIGINT UNSIGNED NULL,
  changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_order_history_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_order_history_user FOREIGN KEY (changed_by) REFERENCES users(id),
  KEY idx_order_history_date (order_id, changed_at)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 09. APPROVISIONNEMENT ET DÉCAISSEMENTS FOURNISSEURS
-- ------------------------------------------------------------
CREATE TABLE purchase_orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  purchase_order_number VARCHAR(40) NOT NULL UNIQUE,
  order_id BIGINT UNSIGNED NOT NULL,
  supplier_id BIGINT UNSIGNED NOT NULL,
  currency_code CHAR(3) NOT NULL,
  merchandise_total DECIMAL(18,2) NOT NULL DEFAULT 0,
  supplier_shipping_cost DECIMAL(18,2) NOT NULL DEFAULT 0,
  total_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
  status ENUM('draft','pending_approval','approved','sent','partially_paid','paid','in_progress','received','cancelled') NOT NULL DEFAULT 'draft',
  supplier_order_reference VARCHAR(160) NULL,
  ordered_at DATETIME NULL,
  expected_ready_at DATETIME NULL,
  received_at DATETIME NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_po_order FOREIGN KEY (order_id) REFERENCES orders(id),
  CONSTRAINT fk_po_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
  CONSTRAINT fk_po_currency FOREIGN KEY (currency_code) REFERENCES currencies(code),
  CONSTRAINT fk_po_creator FOREIGN KEY (created_by) REFERENCES users(id),
  KEY idx_po_order (order_id, status)
) ENGINE=InnoDB;

CREATE TABLE purchase_order_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  purchase_order_id BIGINT UNSIGNED NOT NULL,
  order_item_id BIGINT UNSIGNED NULL,
  supplier_product_id BIGINT UNSIGNED NULL,
  description VARCHAR(500) NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  unit_cost DECIMAL(18,2) NOT NULL,
  line_total DECIMAL(18,2) NOT NULL,
  currency_code CHAR(3) NOT NULL,
  CONSTRAINT fk_poi_po FOREIGN KEY (purchase_order_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_poi_order_item FOREIGN KEY (order_item_id) REFERENCES order_items(id),
  CONSTRAINT fk_poi_supplier_product FOREIGN KEY (supplier_product_id) REFERENCES supplier_products(id),
  CONSTRAINT fk_poi_currency FOREIGN KEY (currency_code) REFERENCES currencies(code)
) ENGINE=InnoDB;

CREATE TABLE supplier_disbursements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  purchase_order_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(18,2) NOT NULL,
  currency_code CHAR(3) NOT NULL,
  payment_method VARCHAR(60) NULL,
  recipient_reference VARCHAR(160) NULL,
  transaction_reference VARCHAR(160) NULL,
  status ENUM('pending','processing','successful','failed','reversed') NOT NULL DEFAULT 'pending',
  paid_at DATETIME NULL,
  proof_url VARCHAR(1000) NULL,
  recorded_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_disbursement_po FOREIGN KEY (purchase_order_id) REFERENCES purchase_orders(id),
  CONSTRAINT fk_disbursement_currency FOREIGN KEY (currency_code) REFERENCES currencies(code),
  CONSTRAINT fk_disbursement_user FOREIGN KEY (recorded_by) REFERENCES users(id),
  CONSTRAINT chk_disbursement_amount CHECK (amount > 0)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 10. PAIEMENTS CLIENTS, FRAIS ET REMBOURSEMENTS
-- ------------------------------------------------------------
CREATE TABLE payment_methods (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  provider VARCHAR(100) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_number VARCHAR(40) NOT NULL UNIQUE,
  order_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NOT NULL,
  payment_method_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(18,2) NOT NULL,
  currency_code CHAR(3) NOT NULL,
  status ENUM('initiated','pending','successful','failed','cancelled','refunded') NOT NULL DEFAULT 'initiated',
  provider_reference VARCHAR(190) NULL,
  transaction_reference VARCHAR(190) NULL,
  proof_url VARCHAR(1000) NULL,
  paid_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(id),
  CONSTRAINT fk_payments_customer FOREIGN KEY (customer_id) REFERENCES users(id),
  CONSTRAINT fk_payments_method FOREIGN KEY (payment_method_id) REFERENCES payment_methods(id),
  CONSTRAINT fk_payments_currency FOREIGN KEY (currency_code) REFERENCES currencies(code),
  CONSTRAINT chk_payment_amount CHECK (amount > 0),
  KEY idx_payments_order_status (order_id, status)
) ENGINE=InnoDB;

CREATE TABLE payment_transactions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_id BIGINT UNSIGNED NOT NULL,
  transaction_type ENUM('authorization','capture','confirmation','reversal','refund') NOT NULL,
  amount DECIMAL(18,2) NOT NULL,
  currency_code CHAR(3) NOT NULL,
  external_reference VARCHAR(190) NULL,
  status ENUM('pending','successful','failed') NOT NULL,
  response_payload JSON NULL,
  processed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_payment_tx_payment FOREIGN KEY (payment_id) REFERENCES payments(id),
  CONSTRAINT fk_payment_tx_currency FOREIGN KEY (currency_code) REFERENCES currencies(code)
) ENGINE=InnoDB;

CREATE TABLE refunds (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(18,2) NOT NULL,
  currency_code CHAR(3) NOT NULL,
  reason VARCHAR(1000) NOT NULL,
  status ENUM('requested','approved','processing','completed','rejected','failed') NOT NULL DEFAULT 'requested',
  requested_by BIGINT UNSIGNED NOT NULL,
  processed_by BIGINT UNSIGNED NULL,
  external_reference VARCHAR(190) NULL,
  processed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_refunds_payment FOREIGN KEY (payment_id) REFERENCES payments(id),
  CONSTRAINT fk_refunds_currency FOREIGN KEY (currency_code) REFERENCES currencies(code),
  CONSTRAINT fk_refunds_requester FOREIGN KEY (requested_by) REFERENCES users(id),
  CONSTRAINT fk_refunds_processor FOREIGN KEY (processed_by) REFERENCES users(id),
  CONSTRAINT chk_refund_amount CHECK (amount > 0)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 11. LOGISTIQUE, EXPÉDITIONS ET LIVRAISON
-- ------------------------------------------------------------
CREATE TABLE shipping_partners (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(180) NOT NULL,
  contact_name VARCHAR(160) NULL,
  email VARCHAR(190) NULL,
  phone VARCHAR(40) NULL,
  website_url VARCHAR(500) NULL,
  service_type ENUM('air','sea','road','multimodal','other') NOT NULL DEFAULT 'other',
  origin_country_id BIGINT UNSIGNED NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  notes TEXT NULL,
  CONSTRAINT fk_shipping_origin_country FOREIGN KEY (origin_country_id) REFERENCES countries(id)
) ENGINE=InnoDB;

CREATE TABLE shipments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  shipment_number VARCHAR(40) NOT NULL UNIQUE,
  order_id BIGINT UNSIGNED NOT NULL,
  shipping_partner_id BIGINT UNSIGNED NULL,
  origin_country_id BIGINT UNSIGNED NOT NULL,
  destination_country_id BIGINT UNSIGNED NOT NULL,
  tracking_number VARCHAR(160) NULL,
  transport_mode ENUM('air','sea','road','multimodal','other') NOT NULL DEFAULT 'other',
  status ENUM('preparing','picked_up','in_transit','customs','arrived','out_for_delivery','delivered','exception','cancelled') NOT NULL DEFAULT 'preparing',
  shipping_cost DECIMAL(18,2) NULL,
  currency_code CHAR(3) NULL,
  estimated_departure_at DATETIME NULL,
  departed_at DATETIME NULL,
  estimated_arrival_at DATETIME NULL,
  arrived_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_shipments_order FOREIGN KEY (order_id) REFERENCES orders(id),
  CONSTRAINT fk_shipments_partner FOREIGN KEY (shipping_partner_id) REFERENCES shipping_partners(id),
  CONSTRAINT fk_shipments_origin FOREIGN KEY (origin_country_id) REFERENCES countries(id),
  CONSTRAINT fk_shipments_destination FOREIGN KEY (destination_country_id) REFERENCES countries(id),
  CONSTRAINT fk_shipments_currency FOREIGN KEY (currency_code) REFERENCES currencies(code),
  KEY idx_shipments_order_status (order_id, status),
  KEY idx_shipments_tracking (tracking_number)
) ENGINE=InnoDB;

CREATE TABLE shipment_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  shipment_id BIGINT UNSIGNED NOT NULL,
  order_item_id BIGINT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  package_count INT UNSIGNED NOT NULL DEFAULT 1,
  weight_kg DECIMAL(10,3) NULL,
  volume_m3 DECIMAL(10,4) NULL,
  CONSTRAINT fk_shipment_items_shipment FOREIGN KEY (shipment_id) REFERENCES shipments(id) ON DELETE CASCADE,
  CONSTRAINT fk_shipment_items_order_item FOREIGN KEY (order_item_id) REFERENCES order_items(id),
  CONSTRAINT chk_shipment_item_qty CHECK (quantity > 0)
) ENGINE=InnoDB;

CREATE TABLE shipment_tracking_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  shipment_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(80) NOT NULL,
  location VARCHAR(180) NULL,
  description VARCHAR(1000) NULL,
  event_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_tracking_shipment FOREIGN KEY (shipment_id) REFERENCES shipments(id) ON DELETE CASCADE,
  KEY idx_tracking_shipment_date (shipment_id, event_at)
) ENGINE=InnoDB;

CREATE TABLE deliveries (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  shipment_id BIGINT UNSIGNED NULL,
  address_id BIGINT UNSIGNED NOT NULL,
  delivery_status ENUM('pending','scheduled','out_for_delivery','delivered','failed','returned') NOT NULL DEFAULT 'pending',
  delivery_agent_name VARCHAR(160) NULL,
  delivery_agent_phone VARCHAR(40) NULL,
  scheduled_at DATETIME NULL,
  delivered_at DATETIME NULL,
  delivery_fee DECIMAL(18,2) NULL,
  currency_code CHAR(3) NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_deliveries_order FOREIGN KEY (order_id) REFERENCES orders(id),
  CONSTRAINT fk_deliveries_shipment FOREIGN KEY (shipment_id) REFERENCES shipments(id),
  CONSTRAINT fk_deliveries_address FOREIGN KEY (address_id) REFERENCES addresses(id),
  CONSTRAINT fk_deliveries_currency FOREIGN KEY (currency_code) REFERENCES currencies(code)
) ENGINE=InnoDB;

CREATE TABLE delivery_confirmations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  delivery_id BIGINT UNSIGNED NOT NULL,
  confirmed_by_name VARCHAR(160) NOT NULL,
  confirmation_type ENUM('signature','photo','otp','staff_confirmation','other') NOT NULL,
  proof_url VARCHAR(1000) NULL,
  notes VARCHAR(1000) NULL,
  confirmed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_delivery_confirmation_delivery FOREIGN KEY (delivery_id) REFERENCES deliveries(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 12. COMMUNICATION ET SUPPORT
-- ------------------------------------------------------------
CREATE TABLE conversations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id BIGINT UNSIGNED NOT NULL,
  order_id BIGINT UNSIGNED NULL,
  subject VARCHAR(200) NULL,
  status ENUM('open','pending','closed') NOT NULL DEFAULT 'open',
  assigned_to BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_conversations_customer FOREIGN KEY (customer_id) REFERENCES users(id),
  CONSTRAINT fk_conversations_order FOREIGN KEY (order_id) REFERENCES orders(id),
  CONSTRAINT fk_conversations_assignee FOREIGN KEY (assigned_to) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE conversation_messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  conversation_id BIGINT UNSIGNED NOT NULL,
  sender_id BIGINT UNSIGNED NULL,
  sender_type ENUM('customer','staff','system') NOT NULL,
  message TEXT NOT NULL,
  attachment_url VARCHAR(1000) NULL,
  read_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_messages_conversation FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id) REFERENCES users(id),
  KEY idx_messages_conversation_date (conversation_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  channel ENUM('in_app','email','sms','whatsapp') NOT NULL DEFAULT 'in_app',
  title VARCHAR(200) NOT NULL,
  body TEXT NOT NULL,
  data JSON NULL,
  status ENUM('queued','sent','failed','read') NOT NULL DEFAULT 'queued',
  sent_at DATETIME NULL,
  read_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id),
  KEY idx_notifications_user_status (user_id, status, created_at)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 13. ADMINISTRATION, AUDIT ET PARAMÈTRES
-- ------------------------------------------------------------
CREATE TABLE system_settings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(150) NOT NULL UNIQUE,
  setting_value JSON NOT NULL,
  description VARCHAR(500) NULL,
  is_public TINYINT(1) NOT NULL DEFAULT 0,
  updated_by BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_settings_user FOREIGN KEY (updated_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  action VARCHAR(100) NOT NULL,
  entity_type VARCHAR(100) NOT NULL,
  entity_id BIGINT UNSIGNED NULL,
  old_values JSON NULL,
  new_values JSON NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users(id),
  KEY idx_activity_entity (entity_type, entity_id),
  KEY idx_activity_user_date (user_id, created_at)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 14. DONNÉES DE RÉFÉRENCE MINIMALES
-- ------------------------------------------------------------
INSERT INTO currencies (code, name, symbol, decimal_places) VALUES
('USD', 'US Dollar', '$', 2),
('CDF', 'Franc congolais', 'FC', 2),
('CNY', 'Chinese Yuan', '¥', 2);

INSERT INTO countries (iso2, iso3, name, phone_code) VALUES
('CD', 'COD', 'République démocratique du Congo', '+243'),
('CN', 'CHN', 'Chine', '+86'),
('RW', 'RWA', 'Rwanda', '+250');

INSERT INTO external_platforms (code, name, base_url) VALUES
('ALIBABA', 'Alibaba', 'https://www.alibaba.com'),
('1688', '1688', 'https://www.1688.com'),
('ALIEXPRESS', 'AliExpress', 'https://www.aliexpress.com'),
('MANUAL', 'Référencement manuel', NULL);

INSERT INTO payment_methods (code, name, provider) VALUES
('MOBILE_MONEY', 'Mobile Money', 'À configurer'),
('BANK_TRANSFER', 'Virement bancaire', 'À configurer'),
('CASH', 'Paiement en espèces', 'À configurer'),
('OTHER', 'Autre moyen', NULL);

INSERT INTO roles (code, name, description, is_system) VALUES
('SUPER_ADMIN', 'Super administrateur', 'Accès complet à la plateforme', 1),
('ADMIN', 'Administrateur', 'Administration de la plateforme', 1),
('SALES_AGENT', 'Agent commercial', 'Gestion des clients, demandes et devis', 1),
('PROCUREMENT_AGENT', 'Agent approvisionnement', 'Gestion des fournisseurs et achats', 1),
('LOGISTICS_AGENT', 'Agent logistique', 'Gestion des expéditions et livraisons', 1),
('CUSTOMER', 'Client', 'Compte client', 1),
('SUPPLIER', 'Fournisseur', 'Compte fournisseur marketplace futur', 1);

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- FIN DU SCHÉMA
--
-- À implémenter dans la couche applicative (transactions/services) :
-- - recalculer amount_paid et payment_status après chaque paiement confirmé ;
-- - vérifier les sommes remboursées et les décaissements ;
-- - historiser chaque transition de statut ;
-- - empêcher la modification des prix historiques de devis/commandes ;
-- - valider que le propriétaire d'une adresse est bien le client concerné ;
-- - valider les quantités expédiées vs quantités commandées ;
-- - protéger les changements financiers par autorisation et audit.
--
-- Ne jamais stocker de numéro de carte, CVV ou mot de passe en clair.
-- Les URL d'images, justificatifs et documents doivent pointer vers un
-- stockage sécurisé ; éviter les fichiers binaires dans les tables métier.
-- ============================================================
