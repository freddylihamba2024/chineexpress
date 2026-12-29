# Règles d'architecture

## Backend : une responsabilité par couche

| Couche | Fait | Ne fait jamais |
|---|---|---|
| Controller | Lit la requête, valide le format, appelle un service, répond | Règle métier, SQL |
| Service | Règles métier, calculs, transitions de statut | SQL, query builder, connexion à la base |
| Model | **Toutes** les requêtes et tout le SQL, en méthodes explicites | Règle métier |
| DTO | Choisit les champs visibles selon le profil | Accès à la base |

```php
// Service : décide
if (Money::compare($order['amount_paid'], $order['total_amount']) < 0) {
    throw ApiException::conflict('La marchandise doit être soldée avant l\'achat.');
}

// Model : interroge
public function lock(int $orderId): ?array { /* SQL ici, FOR UPDATE */ }
```

Quand plusieurs écritures doivent réussir ensemble, le service appelle `$model->atomic(fn () => ...)`.
`tests/unit/ArchitectureTest.php` échoue si une requête apparaît hors d'un modèle.

## Modules

Chaque dossier de `app/Modules/` déclare ses routes dans `Config/Routes.php` ; elles sont chargées sous `/api/v1`.
Un module utilise le service d'un autre module, jamais ses modèles.

| Module | Contenu |
|---|---|
| Authentication, Users, Customers | Connexion, comptes et rôles, profils et adresses |
| Categories, Products, ProductImports | Catalogue ; import depuis un lien, toujours relu par un humain |
| Suppliers, Quotations | Fournisseurs ; demandes, propositions du partenaire, devis |
| Orders, Payments, Procurement | Commandes ; paiements et remboursements ; achats en Chine et décaissements |
| Logistics | Expéditions, livraisons, groupage, calculateur de fret |
| Support, Notifications, Attachments | Conversations, messages, fichiers privés |
| Storefront | Sitemap et aperçus de liens des pages produit (hors `/api/v1`) |
| Administration | Tableaux de bord, rapports, référentiels, paramètres, audit |

Import d'un produit : l'extension Chrome (`extension/`) lit la page du fournisseur ouverte par l'équipe et l'envoie dans
`catalog_import_jobs` (`needs_review`). `PricingService` propose le prix de vente. Après relecture dans `/admin/imports`,
`ImportService::confirm()` copie les photos et crée le produit, ses variantes, ses prix et son lien d'origine : tout, ou rien.

Aucun connecteur automatique (API d'Alibaba, 1688 ou AliExpress) n'est branché. Pour en ajouter un, implémenter `ProductConnector` et le déclarer dans `ConnectorRegistry`.

## Site public

Les pages publiques sont dans `frontend/src/features/storefront`. Les robots de WhatsApp n'exécutent pas JavaScript : le backend
renvoie donc `/produits/{slug}` avec le titre, la description et l'image du produit, à partir du `index.html` construit.

En production, le site et l'API partagent le même domaine. Le serveur web transmet au backend `/api`, `/media`, `/produits` et
`/sitemap.xml` ; les autres adresses servent le `index.html` du frontend. Renseigner `storefront.publicUrl` dans `.env`.

Le partenaire en Chine voit la note de chaque article demandé, mais pas le message : ville et budget vont dans le message.

## Espaces de travail

| Adresse | Pour qui |
|---|---|
| `/compte` | Clients |
| `/admin` | Équipe : comptes ayant au moins une permission interne |
| `/partenaire` | Partenaire en Chine : demandes et achats qui lui sont assignés, sans l'identité du client |

`homeOf(user)` choisit l'espace après la connexion. Les adresses et leur permission sont dans `frontend/src/app/router/workspaceRoutes.tsx`,
le menu dans `frontend/src/app/layouts/workspaceLinks.ts`. L'interface masque ce qui n'est pas permis ; seule l'API protège les données.

Ces pages sont dans un fichier JavaScript séparé, que les clients ne téléchargent pas. Elles partagent `frontend/src/components/workspace` :
`ListPage` (liste, filtres, pages), `RecordView` (dossier), `RecordForm` (formulaire décrit par ses champs) et `Action` (bouton avec confirmation).
Dans une requête `PUT`, un champ absent est effacé : le formulaire renvoie toujours les valeurs existantes.

## Argent et accès simultanés

- Les montants sont des chaînes calculées par `Money`, jamais des nombres à virgule flottante.
- Le total d'une commande exclut le transport, suivi à part (`shipping_amount`, paiements `purpose = 'shipping'`).
- Avant de changer un montant ou un statut, le service verrouille la ligne dans la transaction. Toujours dans le même ordre, pour
  éviter les blocages : demande puis devis ; commande puis paiement, achat ou expédition.

## Paramètres

L'énumération `Setting` liste les paramètres modifiables par l'administration : coordonnées, instructions de paiement, validité des
devis, transport payé avant la remise, tarifs de fret. Ils sont stockés dans la table `settings` existante.

## Documentation de l'API

Les attributs `#[OA\Get]`, `#[Body]`, `#[Reply]` (contrôleurs) et `#[Shape]` (DTO) produisent `docs/api/openapi.json` avec
`composer openapi`. À relancer après chaque changement de route.

## Format des réponses

- Succès : `{ "data": ..., "meta": ... }`
- Erreur : `{ "error": { "code", "message", "fields", "request_id" } }`

Pour une erreur métier, lever `ApiException`. Les autres exceptions donnent une réponse 500 générique ;
`request_id` permet de retrouver le détail dans les logs.

## Accès et sécurité

- **Session** : jeton d'accès de 15 minutes gardé en mémoire par l'interface, et refresh token de 30 jours dans un cookie
  `HttpOnly`, à usage unique. Réutiliser un ancien refresh token ferme la session.
- **Protéger une route** : `['filter' => 'auth']` exige une connexion, `['filter' => 'auth:users.view']` exige aussi la permission.
  Les droits sont relus en base à chaque requête : une suspension s'applique immédiatement.
- **Propriété des données** : la permission ne suffit pas. Le service vérifie aussi que la ressource appartient au client ou est assignée au partenaire.
- **Audit** : `AuditService::record()` pour toute action sensible, dans la même transaction. Jamais de mot de passe, jeton ou code.
- **Dates** : stockées en UTC ; `Config\Database::connect()` fixe le fuseau de chaque connexion MySQL.
- **Derrière un proxy** : renseigner `app.proxyIPs`, sinon la limitation de débit voit une seule adresse IP.

## Migrations

`php spark migrate` agit toujours sur la base `database.default` du fichier `.env`, **même avec `-g tests`** : cette option change
seulement l'étiquette dans l'historique. Pour essayer une migration, utiliser un autre `.env` pointant vers une base jetable, et
sauvegarder la vraie base avant de l'appliquer.
