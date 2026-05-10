# Sprint Backlog - Paragraphe Court (Étudiant)

## Présentation du Sprint Backlog

Pour ce premier sprint de notre projet Smart PFE, j'ai sélectionné 10 user stories du Product Backlog représentant 30 story points à réaliser en 10 jours. Mon objectif principal était de développer les fonctionnalités essentielles de gestion de projets, commentaires et documents, tout en intégrant des fonctionnalités avancées utilisant l'intelligence artificielle.

J'ai commencé par implémenter les CRUDS de base qui représentent 16 points : la gestion complète des projets avec création, modification, suppression et système de code d'invitation (6 points), la gestion des commentaires avec un système de réponses et de catégorisation (6 points), et la gestion des documents avec upload et téléchargement sécurisés (4 points). Ces fonctionnalités constituent le socle de l'application et permettent aux utilisateurs d'effectuer toutes les opérations fondamentales.

Ensuite, j'ai intégré des fonctionnalités avancées utilisant des APIs externes (6 points). La plus importante est l'intégration de l'API Google Gemini AI qui génère des suggestions intelligentes personnalisées pour améliorer les projets (3 points). J'ai également utilisé cette même API pour analyser automatiquement le sentiment des commentaires - positif, négatif ou neutre (2 points), et j'ai intégré l'API Akismet pour détecter et bloquer les commentaires spam (1 point). Pour optimiser les performances, j'ai mis en place un système de cache Symfony qui évite les appels API répétés.

Enfin, j'ai développé des fonctionnalités d'export et de visualisation (8 points) : export PDF avec Dompdf (2 points), export Excel/CSV en utilisant les fonctions PHP natives (2 points), une timeline animée qui affiche l'historique complet des actions sur un projet (2 points), et un système de commentaires vocaux utilisant la Web Speech API du navigateur qui permet de dicter en trois langues - anglais, français et arabe (2 points).

J'ai planifié mon sprint de manière progressive : les trois premiers jours pour les CRUDS essentiels, les jours 4-5 pour les APIs avancées, et les jours 6-9 pour les exports et la visualisation. Le dernier jour a été consacré aux tests finaux. Cette approche m'a permis de maintenir une vélocité constante de 3 story points par jour et de livrer toutes les fonctionnalités prévues. Toutes les technologies utilisées sont gratuites, ce qui garantit la viabilité du projet sans coûts d'infrastructure.

---

## Version Ultra-Courte (Pour présentation orale)

Mon Sprint Backlog contient 10 user stories totalisant 30 story points sur 10 jours. J'ai d'abord développé les CRUDS de base pour les projets, commentaires et documents (16 points). Ensuite, j'ai intégré des APIs avancées comme Google Gemini AI pour les suggestions intelligentes et l'analyse de sentiment (6 points). Enfin, j'ai ajouté des fonctionnalités d'export PDF/Excel, une timeline animée et des commentaires vocaux (8 points). J'ai maintenu une vélocité de 3 points par jour et livré 100% des fonctionnalités prévues, toutes gratuites et fonctionnelles.
