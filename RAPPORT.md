\# Rapport de Projet - Plateforme Éducative



\## Introduction

Ce projet vise à créer une plateforme web dynamique permettant l'interaction entre professeurs et étudiants. L'objectif était de mettre en pratique les compétences acquises en développement web (PHP/MySQL) et en sécurité.



\## Architecture Technique

\* \*\*Base de Données :\*\* Utilisation d'une base relationnelle MySQL pour stocker les utilisateurs, les cours et les inscriptions.

\* \*\*Sécurité :\*\*

&nbsp;   \* Utilisation de requêtes préparées (PDO/MySQLi) pour contrer les injections SQL.

&nbsp;   \* Hachage des mots de passe (password\_hash) pour la sécurité des comptes.

&nbsp;   \* Validation des entrées formulaires côté serveur.



\## Difficultés Rencontrées et Solutions

\* \*\*Gestion des sessions :\*\* Assurer que les pages "privées" ne sont pas accessibles sans connexion. Résolu par l'ajout d'une vérification `session\_start()` en haut de chaque fichier critique.

\* \*\*Upload de fichiers :\*\* Gestion des permissions et des types de fichiers autorisés pour les ressources de cours.



\## Conclusion

Le projet est fonctionnel et respecte les standards de développement web sécurisé de base. Il peut être étendu avec des fonctionnalités comme la messagerie en temps réel ou les notifications.

