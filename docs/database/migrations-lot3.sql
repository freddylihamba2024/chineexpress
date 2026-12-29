-- M11 : poids d'une pièce.
ALTER TABLE product_variants
  ADD COLUMN weight_kg DECIMAL(10,3) NULL;
