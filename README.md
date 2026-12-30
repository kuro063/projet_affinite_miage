# Affinités

Petit site de rencontres fait avec Symfony (projet L3 MIAGE).

On choisit un profil, on regarde les autres profils et on leur envoie des cœurs.
Si deux profils se sont envoyé un cœur, c'est un match.

## Installation

Il faut mettre le projet dans un dossier `projet_affinite_miage`, à côté du `docker-compose.yml` du TP.

1. Créer un fichier `.env.local` avec la connexion à la base :

```
DATABASE_URL="mysql://user:password@db:3306/symfony_db?charset=utf8mb4"
```

2. Lancer Docker et entrer dans le conteneur :

```
docker-compose up -d
docker exec -it symfony_app bash
cd projet_affinite_miage
```

3. Installer le projet et remplir la base :

```
composer install
php bin/console doctrine:migrations:migrate
php bin/console app:charger-profils
```

4. Aller sur http://localhost:8000

## Routes

| Nom | Méthode | Chemin | Description |
|---|---|---|---|
| accueil | GET | / | Redirige vers le choix du profil |
| demo_connexion | GET | /demo/connexion | Choisir un profil |
| demo_choisir | POST | /demo/connexion/{id} | Utiliser un profil |
| demo_deconnexion | POST | /demo/deconnexion | Quitter son profil |
| profil_index | GET | /profils | Liste et recherche des profils |
| profil_show | GET | /profils/{id} | Voir un profil |
| profil_nouveau | GET, POST | /profils/nouveau | Créer un profil |
| profil_modifier | GET, POST | /profils/{id}/modifier | Modifier un profil |
| profil_decouvrir | GET | /decouvrir | Découvrir des profils (filtres ville et âge) |
| coeur_envoyer | POST | /profils/{id}/coeur | Envoyer un cœur |
| coeur_mes_coeurs | GET | /mes-coeurs | Matchs, cœurs envoyés et reçus |
| coeur_retirer | POST | /coeurs/{id}/retirer | Retirer un cœur |
| stats_index | GET | /statistiques | Statistiques |

Les routes des anciens TP existent encore. Pour tout voir : `php bin/console debug:router`.

## Choix effectués

- La session garde seulement l'identifiant et le pseudo du profil. Le profil est relu en base à chaque requête, pour avoir des données à jour.
- On ne peut envoyer qu'un seul cœur à la même personne (contrainte unique en base).
- Si un profil est supprimé de la base, ses cœurs sont supprimés aussi.
- Les actions sur les profils, les cœurs et la session sont en POST avec un jeton CSRF.
- Seul l'émetteur d'un cœur peut le retirer (sinon erreur 403).
- Un profil inactif n'est pas accessible (erreur 404).

## Ce qui ne fonctionne pas

- Il n'y a pas de mot de passe : tout le monde peut choisir ou modifier n'importe quel profil.
- On ne peut pas désactiver ou supprimer un profil depuis le site.
- L'inscription d'un tuteur (ancien TP) n'est pas enregistrée en base.
- Les exercices facultatifs ne sont pas faits.
