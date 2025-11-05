# Teknup AI Mastering - WordPress Plugin

> Plugin WordPress complet pour un service SaaS de mastering audio professionnel destiné aux producteurs de musique électronique, intégré avec Dolby.io Media Enhancement API.

## 🎯 Description

Teknup AI Mastering est un plugin WordPress qui permet aux utilisateurs d'uploader leurs morceaux et de recevoir un mastering de qualité studio en moins d'une minute, grâce à l'intelligence artificielle de Dolby.io. Le plugin s'intègre parfaitement avec WooCommerce Subscriptions pour gérer les abonnements et les quotas mensuels.

## ✨ Fonctionnalités

### Pour les Utilisateurs

- **Upload facile** : Interface drag & drop pour uploader des fichiers audio (WAV, MP3, FLAC, AIFF jusqu'à 500 MB)
- **Mastering rapide** : Traitement en moins d'une minute avec Dolby.io
- **Réglages avancés** : Contrôle de l'intensité, sélection du genre, LUFS cible personnalisable
- **Comparaison A/B** : Player audio intégré pour comparer l'original et le master
- **Dashboard complet** : Vue d'ensemble des statistiques et de l'utilisation
- **Historique** : Accès à tous les masters précédents avec téléchargement
- **Design moderne** : Interface Teknup avec glass morphism et animations fluides

### Pour les Administrateurs

- **Dashboard** : Vue d'ensemble des métriques business et statistiques
- **Gestion des jobs** : Suivi de tous les jobs avec filtres et détails
- **Configuration** : Interface intuitive pour configurer Dolby.io et les paramètres
- **Logs** : Système de logging détaillé pour le debugging
- **Monitoring** : Statistiques de performance et taux de succès

## 📋 Prérequis

- WordPress 5.8 ou supérieur
- PHP 8.0 ou supérieur
- WooCommerce 5.0 ou supérieur
- WooCommerce Subscriptions
- Compte Dolby.io avec API key
- Hébergement avec support des fichiers volumineux (500+ MB)

## 🚀 Installation

1. **Téléchargez le plugin**
   ```bash
   cd /path/to/wordpress/wp-content/plugins/
   git clone [repository-url] teknup-ai-mastering
   ```

2. **Activez le plugin**
   - Allez dans WordPress Admin > Plugins
   - Trouvez "Teknup AI Mastering"
   - Cliquez sur "Activer"

3. **Configuration initiale**
   - Allez dans Teknup Mastering > Settings
   - Entrez votre clé API Dolby.io
   - Configurez les paramètres selon vos besoins
   - Cliquez sur "Test Connection" pour vérifier

4. **Créez les produits d'abonnement**
   - Créez des produits WooCommerce Subscriptions pour chaque plan
   - Ajoutez le champ personnalisé `_teknup_plan_slug` avec les valeurs : `free-trial`, `starter`, `pro`, ou `label`

## ⚙️ Configuration

### Dolby.io API

1. Créez un compte sur [Dolby.io](https://dolby.io)
2. Accédez à la console et créez une application
3. Copiez votre API Key
4. Collez-la dans Teknup Mastering > Settings

### Plans d'Abonnement

Le plugin supporte quatre plans :

| Plan | Slug | Limite Mensuelle | Prix |
|------|------|------------------|------|
| Free Trial | `free-trial` | 3 | Gratuit |
| Starter | `starter` | 20 | $19/mois |
| Pro | `pro` | Illimité | $39/mois |
| Label | `label` | Illimité + API | Sur mesure |

Pour chaque produit WooCommerce Subscriptions, ajoutez le custom field :
- **Name:** `_teknup_plan_slug`
- **Value:** Un des slugs ci-dessus

### Paramètres Avancés

| Paramètre | Description | Défaut |
|-----------|-------------|--------|
| Maximum File Size | Taille maximum des fichiers en MB | 500 |
| Default Intensity | Intensité par défaut du mastering | medium |
| Default LUFS | Cible LUFS par défaut | -14.0 |
| Cleanup Days | Jours avant suppression automatique | 30 |
| Debug Mode | Active le logging détaillé | Désactivé |

## 📁 Structure du Plugin

```
teknup-ai-mastering/
├── teknup-ai-mastering.php       # Fichier principal
├── uninstall.php                 # Script de désinstallation
├── README.md                     # Documentation
├── includes/                     # Classes PHP
│   ├── class-teknup-mastering.php
│   ├── class-activator.php
│   ├── class-deactivator.php
│   ├── class-file-manager.php
│   ├── class-job-manager.php
│   ├── class-dolby-api.php
│   ├── class-subscription-manager.php
│   ├── class-email-manager.php
│   └── class-rest-api.php
├── admin/                        # Interface admin
│   ├── class-admin.php
│   ├── css/
│   │   └── admin.css
│   ├── js/
│   │   └── admin.js
│   └── partials/
│       ├── dashboard.php
│       ├── jobs.php
│       ├── settings.php
│       └── logs.php
├── public/                       # Interface publique
│   ├── class-frontend.php
│   ├── css/
│   │   └── public.css
│   ├── js/
│   │   └── app.js
│   └── partials/
│       ├── upload.php
│       ├── dashboard.php
│       └── history.php
└── templates/
    └── emails/                   # Templates d'emails
```

## 🔌 API REST

Le plugin expose plusieurs endpoints REST :

### Endpoints Utilisateur (authentification requise)

- `GET /wp-json/teknup-mastering/v1/usage` - Obtenir l'utilisation et les limites
- `POST /wp-json/teknup-mastering/v1/upload` - Uploader un fichier
- `POST /wp-json/teknup-mastering/v1/job` - Créer un job de mastering
- `GET /wp-json/teknup-mastering/v1/job/{id}` - Obtenir le statut d'un job
- `GET /wp-json/teknup-mastering/v1/jobs` - Liste des jobs de l'utilisateur
- `DELETE /wp-json/teknup-mastering/v1/job/{id}` - Supprimer un job

### Endpoints Publics (tokens requis)

- `GET /wp-json/teknup-mastering/v1/download/{token}` - Télécharger un fichier masterisé
- `GET /wp-json/teknup-mastering/v1/file/{token}` - Servir un fichier pour Dolby
- `POST /wp-json/teknup-mastering/v1/webhook` - Webhook Dolby.io

## 🎨 Design System Teknup

Le plugin utilise le design system Teknup avec :

- **Couleurs principales** : Rouge foncé (#8B0000), rouge clair (#DC143C), rouge bordeaux (#6B1321)
- **Effets** : Glass morphism sur les cards
- **Animations** : Transitions fluides et douces
- **Typographie** : Titres en majuscules avec fort letter-spacing

## 🔐 Sécurité

Le plugin implémente plusieurs mesures de sécurité :

- **Validation stricte** des fichiers uploadés (mime type et extension)
- **Protection des fichiers** via .htaccess
- **URLs temporaires** avec tokens et expiration
- **Authentification** WordPress pour tous les endpoints privés
- **Sanitization** de toutes les entrées utilisateur
- **Prepared statements** pour toutes les requêtes SQL
- **Nonces** pour toutes les requêtes AJAX
- **Capabilities** WordPress pour les permissions admin

## 📧 Notifications Email

Le plugin envoie automatiquement des emails pour :

- **Job complété** : avec lien de téléchargement
- **Job échoué** : avec message d'erreur et support
- **Limite atteinte** : invitation à upgrader
- **Bienvenue** : guide de démarrage pour nouveaux utilisateurs
- **Renouvellement** : confirmation de renouvellement d'abonnement

## ⚡ Tâches Cron

Le plugin enregistre trois tâches cron automatiques :

| Tâche | Fréquence | Description |
|-------|-----------|-------------|
| check_pending_jobs | 5 minutes | Vérifie les jobs en attente trop longtemps |
| cleanup_old_files | Quotidien | Supprime les fichiers de plus de 30 jours |
| cleanup_old_jobs | Quotidien | Supprime les jobs de plus de 30 jours |

## 🔧 Troubleshooting

### Le mastering ne démarre pas

1. Vérifiez la clé API Dolby.io dans Settings
2. Testez la connexion avec le bouton "Test Connection"
3. Activez le Debug Mode et consultez les logs
4. Vérifiez que l'utilisateur a un abonnement actif

### Les fichiers ne s'uploadent pas

1. Vérifiez la taille maximum dans Settings
2. Vérifiez les permissions du dossier `wp-content/uploads/teknup-mastering`
3. Vérifiez la configuration PHP : `upload_max_filesize` et `post_max_size`
4. Consultez les logs si Debug Mode est activé

### Les emails ne sont pas envoyés

1. Vérifiez la configuration SMTP de WordPress
2. Testez avec un plugin SMTP comme WP Mail SMTP
3. Vérifiez les logs pour voir si les emails sont déclenchés

### Les cron jobs ne s'exécutent pas

1. Vérifiez que les crons WordPress fonctionnent : `wp-cron.php`
2. Envisagez d'utiliser un vrai cron système au lieu de wp-cron
3. Vérifiez dans Tools > Site Health si les crons sont actifs

## 🔄 Workflow Typique

### Pour l'Utilisateur

1. L'utilisateur s'inscrit et choisit un plan d'abonnement
2. Il accède à Teknup Upload depuis son compte
3. Il uploade son fichier audio (drag & drop ou click)
4. Il configure les paramètres de mastering
5. Il clique sur "Start Mastering"
6. Le plugin crée un job et appelle Dolby.io
7. L'utilisateur voit le statut en temps réel (polling toutes les 2s)
8. Quand terminé, il reçoit un email et peut télécharger
9. Il accède à l'historique depuis Teknup History

### Pour l'Administrateur

1. Configuration initiale dans Settings
2. Monitoring via Dashboard
3. Gestion des jobs problématiques dans Jobs
4. Consultation des logs en cas de problème
5. Ajustement des paramètres selon les besoins

## 🛠️ Développement

### Hooks et Filters Disponibles

Le plugin expose plusieurs hooks pour personnalisation :

```php
// Modifier les limites d'un plan
add_filter( 'teknup_mastering_plan_limits', function( $limits, $plan_slug ) {
    // Votre code
    return $limits;
}, 10, 2 );

// Avant de créer un job
add_action( 'teknup_mastering_before_create_job', function( $job_data ) {
    // Votre code
} );

// Après complétion d'un job
add_action( 'teknup_mastering_job_completed', function( $job_id ) {
    // Votre code
} );

// Modifier les paramètres Dolby
add_filter( 'teknup_mastering_dolby_params', function( $params, $job_id ) {
    // Votre code
    return $params;
}, 10, 2 );
```

### Extending Classes

Toutes les classes utilisent des namespaces et peuvent être étendues :

```php
use Teknup_Mastering\Job_Manager;

class My_Custom_Job_Manager extends Job_Manager {
    // Votre code personnalisé
}
```

## 📊 Base de Données

### Table: `wp_teknup_mastering_jobs`

| Colonne | Type | Description |
|---------|------|-------------|
| id | bigint(20) | ID unique du job |
| user_id | bigint(20) | ID de l'utilisateur |
| dolby_job_id | varchar(255) | ID du job Dolby.io |
| original_filename | varchar(255) | Nom du fichier original |
| original_file_path | varchar(500) | Chemin du fichier original |
| mastered_file_path | varchar(500) | Chemin du fichier masterisé |
| status | varchar(50) | Statut actuel |
| intensity | varchar(50) | Intensité du mastering |
| genre | varchar(100) | Genre musical |
| target_lufs | decimal(5,2) | LUFS cible |
| file_size | bigint(20) | Taille du fichier |
| duration | decimal(10,2) | Durée en secondes |
| error_message | text | Message d'erreur |
| metadata | longtext | Métadonnées sérialisées |
| created_at | datetime | Date de création |
| uploaded_at | datetime | Date d'upload |
| processing_started_at | datetime | Début du traitement |
| completed_at | datetime | Date de complétion |
| downloaded_at | datetime | Date de téléchargement |

## 🤝 Support

Pour toute question ou problème :

1. Consultez d'abord ce README
2. Activez Debug Mode et consultez les logs
3. Vérifiez System Information dans Settings
4. Contactez le support Teknup

## 📝 Changelog

### Version 1.0.0
- Version initiale
- Intégration Dolby.io complète
- Support de 4 plans d'abonnement
- Dashboard utilisateur et admin
- Système de quotas et limites
- Emails automatiques
- Tâches cron de maintenance
- Design system Teknup complet

## 📄 Licence

Ce plugin est la propriété de Teknup. Tous droits réservés.

## 🎉 Crédits

- Développé pour Teknup
- Powered by Dolby.io Media Enhancement API
- Intégration WooCommerce Subscriptions
