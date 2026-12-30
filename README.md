# Affinités — le petit site de rencontres

Projet Symfony (L3 MIAGE). On choisit un profil, on découvre les autres et on leur envoie des cœurs. Deux profils qui se sont envoyé un cœur forment un match.

## Lancer le projet

Le projet tourne dans l'environnement Docker du TP (PHP 8.1, nginx, MySQL, phpMyAdmin). Ce dépôt doit être placé dans un dossier `projet_affinite_miage`, à côté du `docker-compose.yml` fourni.

1. Créer `.env.local` à la racine du projet, avec les identifiants du `docker-compose.yml` :

   ```
   DATABASE_URL="mysql://user:password@db:3306/symfony_db?charset=utf8mb4"
   ```

2. Démarrer les conteneurs et entrer dans le conteneur PHP :

   ```
   docker-compose up -d
   docker exec -it symfony_app bash
   cd projet_affinite_miage
   ```

3. Installer les dépendances, créer les tables et charger les profils :

   ```
   composer install
   php bin/console doctrine:migrations:migrate
   php bin/console app:charger-profils
   ```

4. Ouvrir http://localhost:8000/demo/connexion (phpMyAdmin : http://localhost:8081).

`app:charger-profils` crée 12 profils majeurs répartis sur Brest, Rennes et Quimper. On peut la relancer sans créer de doublon.

## Routes

| Nom | Méthode | Chemin |
|---|---|---|
| demo_connexion | GET | /demo/connexion |
| demo_choisir | POST | /demo/connexion/{id} |
| demo_deconnexion | POST | /demo/deconnexion |
| profil_index | GET | /profils |
| profil_show | GET | /profils/{id} |
| profil_nouveau | GET, POST | /profils/nouveau |
| profil_modifier | GET, POST | /profils/{id}/modifier |
| profil_decouvrir | GET | /decouvrir |
| coeur_envoyer | POST | /profils/{id}/coeur |
| coeur_mes_coeurs | GET | /mes-coeurs |
| coeur_retirer | POST | /coeurs/{id}/retirer |
| stats_index | GET | /statistiques |
| tuteur_index | GET | /tuteurs |
| tuteur_show | GET | /tuteurs/{id} |
| tuteur_nouveau | GET | /tuteur/nouveau |
| tuteur_enregistrer | POST | /tuteur/enregistrer |
| tuteur_search | GET | /search_tuteur |
| tuteur_verifier | POST | /verifier_tuteur |
| sujet_index | GET | /sujets |
| app_main | toutes | /main |
| bonjour | toutes | /bonjour/{nom} |
| app_calc | toutes | /calcul/{valeur} |

## Choix effectués

- La session ne contient que l'identifiant et le pseudo du profil. Le profil est relu en base à chaque requête, pour ne pas utiliser un profil modifié ou désactivé entre-temps.
- Un cœur est unique par couple émetteur/destinataire : le contrôleur affiche un message et une contrainte unique protège la base.
- Supprimer un profil supprime ses cœurs (`onDelete: CASCADE`).
- Toute action qui modifie la base ou la session passe par POST avec un jeton CSRF. Seul l'émetteur peut retirer un cœur (sinon erreur 403).
- Dans Découvrir, un âge vide ou non numérique est ignoré ; un âge hors de 18–99 affiche une erreur.

## Limites connues

- Il n'y a pas d'authentification : n'importe qui peut choisir ou modifier n'importe quel profil.
- La page d'accueil `/` n'existe pas, il faut passer par `/demo/connexion`.
- `profilCourant()` est recopiée dans deux contrôleurs, comme demandé ; un service éviterait cette répétition.
- Le pseudo affiché dans le menu n'est mis à jour qu'en choisissant de nouveau le profil.
- Les exercices facultatifs ne sont pas réalisés.
