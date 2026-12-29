-- M12 : rappel avant l'expiration d'un devis, et nouvel essai des messages en échec.
ALTER TABLE customer_quotes
  ADD COLUMN reminded_at DATETIME NULL;

ALTER TABLE notifications
  ADD COLUMN attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN next_attempt_at DATETIME NULL;

-- M13 : prix affiché au client au moment de sa demande, en USD.
ALTER TABLE inquiry_items
  ADD COLUMN unit_price_snapshot DECIMAL(18,2) NULL;

-- M14 : auteur d'un paiement saisi par l'équipe et motif des frais réduits.
-- La migration ajoute aussi la permission quotes.discount, accordée au super administrateur.
ALTER TABLE payments
  ADD COLUMN recorded_by BIGINT UNSIGNED NULL,
  ADD CONSTRAINT fk_payments_recorder FOREIGN KEY (recorded_by) REFERENCES users(id);

ALTER TABLE customer_quotes
  ADD COLUMN fee_reason VARCHAR(500) NULL;
