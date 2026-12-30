# Backend

API REST CodeIgniter 4. Voir les [règles d'architecture](../docs/architecture/README.md).

| Commande | Rôle |
|---|---|
| `php spark serve` | Démarre l'API sur le port 8080 |
| `composer test` | Lance les tests |
| `php spark schema:check` | Compare la base réelle au schéma de référence (lecture seule) |
| `php spark migrate` | Applique les migrations à la base du `.env` (sauvegarder avant) |
| `php spark user:create-admin` | Crée un super administrateur |
| `php spark tasks:run` | Rappelle puis fait expirer les devis, suit le taux du yuan et envoie les messages en attente (voir ci-dessous) |
| `php spark messaging:test <e-mail ou numéro>` | Vérifie les identifiants SMTP ou WhatsApp |
| `composer openapi` | Régénère `docs/api/openapi.json` |
| `php spark db:seed DemoCatalogSeeder` | Crée 12 produits fictifs (SKU `TEST-…`) pour essayer le site ; refusé en production |
| `php spark db:seed DemoCatalogCleaner` | Retire ces produits ; archive ceux qu'une demande ou une commande contient |
| `php spark routes` | Liste les routes et leurs filtres |

## Configuration

Tout passe par `.env`, jamais versionné. `CI_ENVIRONMENT` vaut `development`, `testing` ou `production`.
En production, Swagger est désactivé et le détail des erreurs reste dans `writable/logs`.
Le serveur web doit exposer uniquement `public/`.

Les fichiers envoyés peuvent atteindre 8 Mo. Dans `php.ini` : `upload_max_filesize = 8M` et `post_max_size = 10M` au minimum
(PHP limite souvent à 2 Mo par défaut).

## E-mails et WhatsApp

Tant que les identifiants sont vides, les codes sont écrits dans `writable/logs` au lieu d'être envoyés.

- **Essais en local, sans serveur SMTP** : installer [Mailpit](https://mailpit.axllent.org/docs/install/), puis lancer
  `mailpit --listen 127.0.0.1:8025 --smtp 127.0.0.1:1025`. Dans `.env` : `email.SMTPHost = 127.0.0.1`, `email.SMTPPort = 1025`,
  `email.SMTPCrypto` vide et `email.fromEmail = devis@chineexpress.test`. Tous les e-mails s'affichent sur http://localhost:8025,
  aucun ne part vers son vrai destinataire.
- **SMTP** : remplir `email.SMTPHost`, `email.SMTPUser` et `email.SMTPPass`. Port 587 avec `tls`, ou 465 avec `ssl`.
- **WhatsApp** (API Cloud de Meta) :
  1. Dans WhatsApp Manager, créer un modèle de catégorie « Authentication » nommé `code_verification`, en français, avec un bouton « Copier le code ».
  2. Une fois le modèle approuvé, remplir `whatsapp.accessToken` (jeton permanent) et `whatsapp.phoneNumberId`.
  3. Facultatif, pour les notifications : créer un modèle « Utility » à deux variables (titre, message) et mettre son nom dans `whatsapp.notificationTemplate`.

Vérifier ensuite avec `php spark messaging:test`.

### Nouvelle demande de devis

Quand un client soumet une demande, chaque membre actif de l'équipe qui a la permission `inquiries.update` et une adresse e-mail reçoit
le détail : produits, photos, variantes, prix indicatifs, message, client et livraison. Le client reçoit une confirmation avec le même
récapitulatif, si son compte a une adresse e-mail. L'envoi passe par `tasks:run` (voir ci-dessous).
Les boutons des e-mails utilisent `storefront.publicUrl` ; en développement, mettre `http://localhost:5173`.

### Devis envoyé

Quand l'équipe envoie un devis, le client reçoit un e-mail avec le détail, le bouton pour accepter et le devis en PDF joint.
L'e-mail part au prochain passage de `tasks:run`. Il est abandonné si le devis est retiré, ou déjà accepté ou refusé, avant ce passage.

### Rappel avant l'expiration d'un devis

Le client reçoit un seul rappel, dans les 24 heures avant l'expiration : dans son espace, par e-mail et par WhatsApp si le modèle est configuré.
Il part entre 8 h et 20 h, heure de Kinshasa, et jamais moins de 24 heures après l'envoi du devis : un devis valable un jour n'est donc pas rappelé.
Délai et heures : constantes de `QuoteService`.

### Paiement confirmé

Quand l'équipe confirme un paiement, le client reçoit un e-mail avec le montant, le reste à payer et le reçu en PDF joint.

Contenu : `InquiryEmailService`, `QuoteEmailService` et `PaymentEmailService`. Mise en page : `app/Views/emails/`. Pour un autre e-mail mis en forme, ajouter un cas à `EmailTemplate`.

## Devis, facture et reçu en PDF

`GET /me|admin/quotes/{id}/pdf`, `orders/{id}/pdf` (facture) et `payments/{id}/pdf` (reçu), avec les mêmes droits que la fiche. Le PDF est composé
à chaque téléchargement par `DocumentService` (dompdf), rien n'est enregistré sur le disque. Mise en page : `app/Views/pdf/document.php`.
Pas de PDF pour un devis en brouillon, une commande annulée ou un paiement non confirmé. Le dossier `writable/cache` doit être accessible en écriture.

## Tâches planifiées

Sur le serveur, une ligne de cron chaque minute :

```
* * * * * cd /chemin/vers/backend && php spark tasks:run >> /dev/null 2>&1
```

Sans elle, les notifications par e-mail et WhatsApp restent en attente. Les codes de vérification partent immédiatement.

Un message refusé est renvoyé après 5 minutes, 30 minutes, 2 heures puis 12 heures. Après 5 essais, il est abandonné (`failed`) et noté dans les journaux.

## Taux du yuan

Le taux du jour vient de [Exchange Rate API](https://www.exchangerate-api.com), ou de la Banque centrale européenne (Frankfurter) s'il ne répond pas : gratuits, sans clé.
Il est vérifié toutes les 6 heures par `tasks:run`, ou à défaut à la première demande de prix. Le serveur doit pouvoir joindre `open.er-api.com` et `api.frankfurter.dev`.
Il se désactive dans Administration → Marge et taux. Le taux du franc congolais reste saisi à la main.

## Tests d'intégration

Ils sont ignorés tant qu'aucune base de test n'est configurée :

```bash
docker compose -f ../infrastructure/docker/compose.test.yml up -d --wait
# décommenter les lignes database.tests.* dans .env
composer test
```

La base de test doit aussi être migrée : dans une copie du projet, faire pointer `database.default.*` vers elle, puis lancer
`php spark migrate`. L'option `-g tests` ne suffit pas, elle agit sur la base de travail.

Ne faites jamais pointer `database.tests.*` vers la base de travail.
