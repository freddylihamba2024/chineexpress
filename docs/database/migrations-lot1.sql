-- Référence lisible des migrations backend/app/Database/Migrations (M1 à M6).
-- Ne pas exécuter à la main : utiliser « php spark migrate ».
-- Ajouts uniquement : aucune suppression, aucun renommage. Testé sur MySQL 5.7.39.

-- M1 Authentification
CREATE TABLE refresh_tokens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  family_id CHAR(36) NOT NULL,
  expires_at DATETIME NOT NULL,
  revoked_at DATETIME NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_refresh_family (family_id),
  CONSTRAINT fk_refresh_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;
CREATE TABLE verification_codes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  purpose ENUM('phone_verification','email_verification','password_reset') NOT NULL,
  code_hash VARCHAR(255) NOT NULL,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  expires_at DATETIME NOT NULL,
  consumed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_codes_user_purpose (user_id, purpose, created_at),
  CONSTRAINT fk_codes_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;
-- M2 Profils clients
CREATE TABLE customer_profiles (
  user_id BIGINT UNSIGNED PRIMARY KEY,
  company_name VARCHAR(200) NULL,
  rccm_number VARCHAR(80) NULL,
  tax_number VARCHAR(80) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_customer_profiles_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;
-- M3 Pièces jointes
CREATE TABLE attachments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  entity_type VARCHAR(60) NOT NULL,
  entity_id BIGINT UNSIGNED NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  storage_path VARCHAR(500) NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  size_bytes BIGINT UNSIGNED NOT NULL,
  visibility ENUM('customer','partner','internal') NOT NULL DEFAULT 'internal',
  uploaded_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_attachments_entity (entity_type, entity_id),
  CONSTRAINT fk_attachments_user FOREIGN KEY (uploaded_by) REFERENCES users(id)
) ENGINE=InnoDB;
-- M4 Demandes et devis
ALTER TABLE inquiries
  ADD COLUMN sourcing_assigned_to BIGINT UNSIGNED NULL,
  ADD CONSTRAINT fk_inquiries_sourcing FOREIGN KEY (sourcing_assigned_to) REFERENCES users(id);
ALTER TABLE customer_quotes
  ADD COLUMN payment_terms VARCHAR(500) NULL,
  ADD COLUMN estimated_delay_days SMALLINT UNSIGNED NULL;
-- M5 Paiements
ALTER TABLE payments
  ADD COLUMN purpose ENUM('merchandise','shipping') NOT NULL DEFAULT 'merchandise',
  ADD COLUMN exchange_rate_snapshot DECIMAL(20,8) NULL,
  ADD COLUMN order_currency_amount DECIMAL(18,2) NULL,
  ADD COLUMN verified_by BIGINT UNSIGNED NULL,
  ADD COLUMN verified_at DATETIME NULL,
  ADD COLUMN rejection_reason VARCHAR(500) NULL,
  ADD KEY idx_payments_reference (transaction_reference),
  ADD CONSTRAINT fk_payments_verifier FOREIGN KEY (verified_by) REFERENCES users(id);
-- M6 Approvisionnement
ALTER TABLE purchase_orders
  ADD COLUMN assigned_to BIGINT UNSIGNED NULL,
  ADD COLUMN procurement_status ENUM('pending','supplier_payment','supplier_confirmed','in_preparation','goods_ready','awaiting_shipment','shipped','issue') NOT NULL DEFAULT 'pending',
  ADD CONSTRAINT fk_po_assignee FOREIGN KEY (assigned_to) REFERENCES users(id);
CREATE TABLE purchase_order_status_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  purchase_order_id BIGINT UNSIGNED NOT NULL,
  old_status VARCHAR(40) NULL,
  new_status VARCHAR(40) NOT NULL,
  note VARCHAR(1000) NULL,
  changed_by BIGINT UNSIGNED NULL,
  changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_po_history_date (purchase_order_id, changed_at),
  CONSTRAINT fk_po_history_po FOREIGN KEY (purchase_order_id) REFERENCES purchase_orders(id),
  CONSTRAINT fk_po_history_user FOREIGN KEY (changed_by) REFERENCES users(id)
) ENGINE=InnoDB;
