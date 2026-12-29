# Migrations M8, M9, M10

**État : appliquées.** Les trois migrations n'ajoutent que des tables ou des lignes ; aucune table, colonne ou donnée existante n'est modifiée.
Les fichiers sont dans `backend/app/Database/Migrations/` (`2026-12-28-160001` à `160003`).

## M8 : prix dégressifs

- **Problème** : `product_variants` ne contient qu'un prix. Les paliers validés (par exemple 10 $ l'unité, 8 $ dès 100 pièces) n'ont nulle part où être enregistrés.
- **Modification** : une table `product_price_tiers`, une ligne par palier.
- **Impact** : nouvelle table vide. Sans elle, chaque variante garde un prix unique.

```sql
CREATE TABLE product_price_tiers (
  variant_id BIGINT UNSIGNED NOT NULL,
  min_quantity INT UNSIGNED NOT NULL,
  unit_price DECIMAL(18,2) NOT NULL,
  PRIMARY KEY (variant_id, min_quantity),
  CONSTRAINT fk_price_tiers_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE CASCADE
) ENGINE=InnoDB;
```

## M9 : groupage

- **Problème** : `shipments` appartient à une seule commande. Rien ne relie les expéditions de plusieurs clients à un même conteneur, ni ne partage son coût.
- **Modification** : `shipment_groups` (le groupe et son coût total) et `shipment_group_items` (les expéditions du groupe et leur part).
- **Impact** : deux tables vides ; `shipments` ne change pas. Sans elles, les écrans de groupage répondent « non disponible » et les expéditions simples fonctionnent.

```sql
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
```

## M10 : provinces et villes de la RDC

- **Problème** : `provinces` et `cities` étaient vides. Un client ne pouvait pas choisir sa ville dans son adresse.
- **Modification** : ajout des 26 provinces et de 40 villes. La liste complète est dans [le fichier](../../../backend/app/Database/Migrations/2026-12-28-160003_SeedCongoPlaces.php).
- **Impact** : des lignes en plus, aucune structure modifiée. Un lieu déjà présent n'est pas ajouté une deuxième fois.

Pour chaque province, puis chaque ville :

```sql
INSERT INTO provinces (country_id, name)
SELECT c.id, 'Kongo-Central' FROM countries c
WHERE c.iso2 = 'CD'
  AND NOT EXISTS (SELECT 1 FROM (SELECT * FROM provinces) p WHERE p.country_id = c.id AND p.name = 'Kongo-Central');

INSERT INTO cities (country_id, province_id, name)
SELECT c.id, p.id, 'Matadi' FROM countries c JOIN provinces p ON p.country_id = c.id AND p.name = 'Kongo-Central'
WHERE c.iso2 = 'CD'
  AND NOT EXISTS (SELECT 1 FROM (SELECT * FROM cities) v WHERE v.country_id = c.id AND v.name = 'Matadi');
```

## Application

Validées puis appliquées à `chineexpress_db` le 28 décembre 2026, après sauvegarde et répétition sur une copie de la base.
Annuler M8 ou M9 supprime ces nouvelles tables et leur contenu. Annuler M10 ne supprime rien, car des adresses peuvent déjà utiliser ces villes.
