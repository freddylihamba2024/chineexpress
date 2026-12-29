-- Structure ajoutée par M8 (prix dégressifs) et M9 (groupage). Référence de `php spark schema:check`.
-- Pour modifier la base, utiliser `php spark migrate`.

CREATE TABLE product_price_tiers (
  variant_id BIGINT UNSIGNED NOT NULL,
  min_quantity INT UNSIGNED NOT NULL,
  unit_price DECIMAL(18,2) NOT NULL,
  PRIMARY KEY (variant_id, min_quantity),
  CONSTRAINT fk_price_tiers_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE shipment_groups (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  group_number VARCHAR(40) NOT NULL UNIQUE,
  shipping_partner_id BIGINT UNSIGNED NULL,
  transport_mode ENUM('air','sea','road','multimodal','other') NOT NULL,
  status ENUM('open','closed','departed','arrived','cancelled') NOT NULL DEFAULT 'open',
  total_cost DECIMAL(18,2) NULL,
  currency_code CHAR(3) NOT NULL DEFAULT 'USD',
  closes_at DATETIME NULL,
  departed_at DATETIME NULL,
  arrived_at DATETIME NULL,
  notes TEXT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_shipment_groups_partner FOREIGN KEY (shipping_partner_id) REFERENCES shipping_partners(id),
  CONSTRAINT fk_shipment_groups_currency FOREIGN KEY (currency_code) REFERENCES currencies(code),
  CONSTRAINT fk_shipment_groups_author FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE shipment_group_items (
  shipment_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  group_id BIGINT UNSIGNED NOT NULL,
  cost_share DECIMAL(18,2) NULL,
  CONSTRAINT fk_group_items_shipment FOREIGN KEY (shipment_id) REFERENCES shipments(id),
  CONSTRAINT fk_group_items_group FOREIGN KEY (group_id) REFERENCES shipment_groups(id)
) ENGINE=InnoDB;
