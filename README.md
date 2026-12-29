# Chine Express RDC

Plateforme de sourcing et d'approvisionnement Chine → RDC. « Importez plus facilement de la Chine en RDC »

| Dossier | Contenu |
|---|---|
| [backend/](backend/README.md) | API REST, CodeIgniter 4.7, PHP 8.2 |
| [frontend/](frontend/README.md) | PWA, React 19, TypeScript, Vite, Tailwind 4 |
| [docs/](docs/architecture/README.md) | Architecture, base de données, API, maquettes, décisions métier |
| [infrastructure/](infrastructure/) | Docker (tests) et déploiement |

Les deux applications sont indépendantes et ne communiquent que par l'API REST.

## Démarrage

Prérequis : PHP 8.2 (`intl`, `mbstring`, `mysqli`, `bcmath`, `curl`, `fileinfo`, `gd`), Composer, Node 22.22 ou plus, et la base MySQL existante.

```bash
# Terminal 1 : API sur http://localhost:8080
cd backend
composer install
cp .env.example .env        # puis renseigner MySQL et auth.jwtSecret
php spark migrate           # après sauvegarde de la base
php spark schema:check      # compare la base au schéma de référence, lecture seule
php spark user:create-admin # premier super administrateur
php spark serve

# Terminal 2 : interface sur http://localhost:5173
cd frontend
npm install
npm run dev
```

La documentation Swagger est disponible sur http://localhost:8080/api/docs, hors production.
