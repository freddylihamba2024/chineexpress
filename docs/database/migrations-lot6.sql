-- M16 : photo d'une variante. Supprimer la photo garde la variante.
ALTER TABLE product_variants
  ADD COLUMN image_id BIGINT UNSIGNED NULL,
  ADD CONSTRAINT fk_variants_image FOREIGN KEY (image_id) REFERENCES product_images(id) ON DELETE SET NULL;
