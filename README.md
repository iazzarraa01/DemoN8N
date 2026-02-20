# Symfony Keycloak Demo 🔐

Application de démonstration Symfony intégrant Keycloak pour l'authentification OAuth2/OIDC.

## 🎯 Fonctionnalités

- ✅ Authentification via Keycloak (OAuth2/OIDC)
- ✅ Single Sign-On (SSO)
- ✅ Gestion des rôles et permissions
- ✅ Protection des routes par rôle
- ✅ Récupération des attributs utilisateur
- ✅ Interface web moderne

## 📋 Prérequis

- Docker & Docker Compose
- PHP 8.2+ (si vous voulez exécuter en local)
- Composer (si vous voulez exécuter en local)

## 🚀 Installation rapide

### 1. Démarrer les services

```bash
cd symfony-keycloak-demo
docker-compose up -d
```

Cela va démarrer :
- **Keycloak** sur http://localhost:8080
- **Symfony** sur http://localhost:8000
- **PostgreSQL** sur localhost:5432

### 2. Configurer Keycloak

#### Accéder à l'interface admin de Keycloak

1. Ouvrez http://localhost:8080
2. Connectez-vous :
   - **Username** : `admin`
   - **Password** : `admin`

#### Créer le realm

1. Cliquez sur le menu déroulant en haut à gauche (où il y a écrit "master")
2. Cliquez sur "Create realm"
3. **Realm name** : `symfony-demo`
4. Cliquez sur "Create"

#### Créer le client OAuth2

1. Dans le realm `symfony-demo`, allez dans **Clients** → **Create client**
2. **Client ID** : `symfony-app`
3. Cliquez sur "Next"
4. **Client authentication** : `ON`
5. **Authorization** : `OFF`
6. **Authentication flow** :
   - ✅ Standard flow
   - ✅ Direct access grants
7. Cliquez sur "Next"
8. **Valid redirect URIs** : `http://localhost:8000/*`
9. **Web origins** : `http://localhost:8000`
10. Cliquez sur "Save"

#### Récupérer le client secret

1. Dans votre client `symfony-app`, allez dans l'onglet **Credentials**
2. Copiez le **Client secret**
3. Mettez-le à jour dans le fichier `.env` :
   ```
   OAUTH_KEYCLOAK_CLIENT_SECRET=votre-client-secret-ici
   ```

#### Créer un utilisateur de test

1. Allez dans **Users** → **Add user**
2. **Username** : `demo`
3. **Email** : `demo@example.com`
4. **First name** : `Demo`
5. **Last name** : `User`
6. Cliquez sur "Create"
7. Allez dans l'onglet **Credentials**
8. Cliquez sur "Set password"
9. **Password** : `demo123`
10. **Temporary** : `OFF`
11. Cliquez sur "Save"

#### Créer les rôles (optionnel pour tester l'admin)

1. Allez dans **Realm roles** → **Create role**
2. **Role name** : `admin`
3. Cliquez sur "Save"
4. Retournez dans **Users** → sélectionnez votre utilisateur
5. Allez dans **Role mapping** → **Assign role**
6. Sélectionnez le rôle `admin` et cliquez sur "Assign"

### 3. Installer les dépendances Symfony

```bash
docker-compose exec php composer install
```

### 4. Tester l'application

1. Ouvrez http://localhost:8000
2. Cliquez sur "Se connecter"
3. Utilisez les identifiants de test :
   - **Username** : `demo`
   - **Password** : `demo123`

## 📁 Structure du projet

```
symfony-keycloak-demo/
├── config/
│   ├── packages/
│   │   ├── framework.yaml          # Configuration Symfony
│   │   ├── security.yaml           # Configuration sécurité
│   │   ├── knpu_oauth2_client.yaml # Configuration OAuth2
│   │   └── twig.yaml               # Configuration Twig
│   ├── routes.yaml                 # Routes de l'application
│   └── services.yaml               # Services
├── src/
│   ├── Controller/
│   │   ├── DefaultController.php   # Routes principales
│   │   └── KeycloakController.php  # Gestion OAuth2
│   ├── Entity/
│   │   └── User.php                # Entité utilisateur
│   └── Security/
│       ├── KeycloakAuthenticator.php  # Authenticator OAuth2
│       └── KeycloakUserProvider.php   # Provider utilisateur
├── templates/
│   ├── base.html.twig              # Template de base
│   ├── home.html.twig              # Page d'accueil
│   ├── login.html.twig             # Page de connexion
│   ├── profile.html.twig           # Page profil
│   └── admin.html.twig             # Page admin
├── public/
│   └── index.php                   # Point d'entrée
├── .env                            # Variables d'environnement
├── composer.json                   # Dépendances PHP
└── docker-compose.yml              # Configuration Docker
```

## 🔧 Configuration

### Variables d'environnement (.env)

```env
# Keycloak Configuration
KEYCLOAK_URL=http://localhost:8080
KEYCLOAK_REALM=symfony-demo
KEYCLOAK_CLIENT_ID=symfony-app
KEYCLOAK_CLIENT_SECRET=votre-client-secret

# OAuth2
OAUTH_KEYCLOAK_SERVER_BASE_URL=http://localhost:8080
OAUTH_KEYCLOAK_REALM=symfony-demo
OAUTH_KEYCLOAK_CLIENT_ID=symfony-app
OAUTH_KEYCLOAK_CLIENT_SECRET=votre-client-secret
OAUTH_KEYCLOAK_REDIRECT_URI=http://localhost:8000/connect/keycloak/check
```

## 🛡️ Sécurité et Rôles

### Protection des routes

Dans `config/packages/security.yaml` :

```yaml
access_control:
    - { path: ^/login, roles: PUBLIC_ACCESS }
    - { path: ^/connect, roles: PUBLIC_ACCESS }
    - { path: ^/admin, roles: ROLE_ADMIN }
    - { path: ^/profile, roles: ROLE_USER }
```

### Utilisation dans les contrôleurs

```php
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
public function admin(): Response
{
    // Accessible uniquement aux admins
}
```

## 📚 Routes disponibles

| Route | Accès | Description |
|-------|-------|-------------|
| `/` | Public | Page d'accueil |
| `/login` | Public | Page de connexion |
| `/connect/keycloak` | Public | Redirection vers Keycloak |
| `/connect/keycloak/check` | Public | Callback OAuth2 |
| `/profile` | ROLE_USER | Profil utilisateur |
| `/admin` | ROLE_ADMIN | Panel admin |
| `/logout` | Authentifié | Déconnexion |

## 🧪 Tests

### Tester l'authentification

1. Accédez à http://localhost:8000
2. Cliquez sur "Se connecter"
3. Connectez-vous avec `demo` / `demo123`
4. Vous serez redirigé vers la page d'accueil, connecté

### Tester la protection par rôles

1. Essayez d'accéder à http://localhost:8000/admin
2. Sans le rôle `ROLE_ADMIN`, vous serez redirigé vers la page de connexion
3. Ajoutez le rôle `admin` à votre utilisateur dans Keycloak
4. Reconnectez-vous et réessayez

## 🐛 Dépannage

### Keycloak ne démarre pas

```bash
docker-compose down -v
docker-compose up -d
```

### Erreur "Invalid redirect_uri"

Vérifiez que `http://localhost:8000/*` est bien dans les "Valid redirect URIs" de votre client Keycloak.

### Erreur "Invalid client credentials"

Vérifiez que le `OAUTH_KEYCLOAK_CLIENT_SECRET` dans `.env` correspond au client secret dans Keycloak.

### Composer install échoue

```bash
docker-compose exec php sh
composer install --no-interaction
```

## 📖 Documentation complémentaire

- [Keycloak Documentation](https://www.keycloak.org/documentation)
- [Symfony Security](https://symfony.com/doc/current/security.html)
- [KnpU OAuth2 Client Bundle](https://github.com/knpuniversity/oauth2-client-bundle)
- [OAuth2 Keycloak Provider](https://github.com/stevenmaguire/oauth2-keycloak)

## 🎯 Prochaines étapes

Pour adapter cette démo à votre application LMS :

1. **Migration des utilisateurs** : Importer vos utilisateurs existants dans Keycloak
2. **Mapping des rôles** : Mapper vos rôles LMS avec les rôles Keycloak
3. **Personnalisation** : Adapter le thème Keycloak à votre charte graphique
4. **SSO multi-apps** : Connecter vos autres applications (TMS, LCMS)
5. **Production** : Configurer HTTPS, base de données externe, haute disponibilité

## 📝 Licence

MIT License - Libre d'utilisation pour vos projets.

---

**Créé par** : Assistant AI pour démonstration Keycloak + Symfony
**Date** : Janvier 2026
