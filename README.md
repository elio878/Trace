# TRACE | Enquêtes du quotidien

**Auteur : Elio Naoufal**

TRACE est un jeu web de déduction : examiner des indices, choisir une hypothèse et sélectionner les preuves qui la soutiennent. Un score est calculé côté serveur.

## Fonctionnalités
- Inscription, connexion et déconnexion
- Catalogue d'enquêtes publiées
- Lecture des indices, sélection d'une hypothèse et de preuves
- Résultat détaillé et historique personnel
- Création, modification, publication et suppression de ses enquêtes (rôle créateur)
- Gestion des indices et hypothèses des enquêtes (CRUD)

## Installation locale (XAMPP / PHP 8.1+ / MySQL)
1. Copier le dossier TRACE dans `C:/xampp/htdocs/TRACE`.
2. Démarrer Apache et MySQL dans XAMPP.
3. Dans phpMyAdmin, exécuter `sql/schema.sql`, puis `sql/seed.sql`.
4. Copier `.env.example` vers `.env` et adapter les paramètres MySQL. Ne jamais committer `.env`.
5. Ouvrir `http://localhost/TRACE/`.
6. Créer un compte. Choisir le rôle **Créateur** pour éditer ses propres enquêtes, ou **Joueur** pour résoudre les enquêtes.

## API REST
Routes sous `api/index.php` (voir `api/README.md`). Les réponses sont en JSON; erreurs de validation par champ, 401 si non connecté, 403 si non autorisé.

## Démonstration
Créer un compte créateur, publier une enquête, ouvrir une session joueur, résoudre l'enquête et voir le score et l'historique.

## Note sur le point de départ
Le concept est inspiré de l'expérience acquise sur Kwizmoon dans un autre cours, mais cette implémentation TRACE (mécanique de preuves, routes, interface et modèle SQL) est développée pour ce projet. Vérifier et compléter cette déclaration avec votre historique réel avant remise.
