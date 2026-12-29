-- M15 : autres coûts d'une commande, en USD (frais de paiement, commission, livraison locale...).
-- La migration ajoute aussi la permission profits.view, accordée au super administrateur.
CREATE TABLE order_costs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  category ENUM('payment_fee','partner_commission','local_delivery','transport','customs','loss','other') NOT NULL,
  amount DECIMAL(18,2) NOT NULL,
  note VARCHAR(255) NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_order_costs_order FOREIGN KEY (order_id) REFERENCES orders(id),
  CONSTRAINT fk_order_costs_author FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;
