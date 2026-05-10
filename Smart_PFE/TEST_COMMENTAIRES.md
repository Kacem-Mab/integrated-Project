# 🧪 GUIDE DE TEST - Système de Commentaires

## ✅ CORRECTIONS APPLIQUÉES

### Problème résolu
L'erreur "Impossible to access an attribute ("name") on a null variable" a été corrigée dans:
- `templates/comment/show.html.twig` - Ajout de vérifications pour l'auteur null
- `src/Controller/CommentController.php` - Chargement de l'auteur dans la méthode `show()`

### Améliorations apportées
1. ✅ Template `show.html.twig` mis à jour avec les nouveaux champs (subject, type, target, importance, reference)
2. ✅ Badges colorés ajoutés pour afficher les métadonnées
3. ✅ Section de référence ajoutée pour afficher les liens
4. ✅ Gestion des auteurs null (affiche "Unknown User" si l'auteur n'existe pas)
5. ✅ Cache Symfony vidé

## 🧪 ÉTAPES DE TEST

### 1. Vider le cache du navigateur
```
Appuyez sur Ctrl + Shift + R (Windows)
OU
Ouvrez le mode navigation privée
```

### 2. Tester l'affichage d'un commentaire
```
URL: http://127.0.0.1:8000/comments/2
```

**Ce que vous devez voir**:
- Avatar de l'auteur avec initiale
- Nom de l'auteur (ou "Unknown User" si null)
- Date de création
- Badge avec le sujet (subject)
- Badge avec le type (🔧 Correction, 💡 Suggestion, ✅ Validation, ❓ Question)
- Badge avec la cible (💻 Code, 🎨 Design, 🗄️ Database, 📝 Other)
- Badge avec l'importance (🔴 Urgent, 🟡 Medium, 🟢 Low)
- Contenu du commentaire
- Section "Reference" avec lien (si présent)
- Boutons d'action (Back to List, Projects, Edit, Delete)

### 3. Tester l'ajout d'un commentaire
```
URL: http://127.0.0.1:8000/comments/new/project/10
```

**Remplir le formulaire**:
- Subject: "Test de commentaire"
- Comment: "Ceci est un test des nouveaux champs"
- Comment Type: Choisir "Suggestion"
- Target: Choisir "Code"
- Importance: Choisir "Medium"
- Reference: "https://example.com" (optionnel)

**Cliquer sur "Add Comment"**

### 4. Vérifier l'affichage du nouveau commentaire
Après l'ajout, vous serez redirigé vers la page de détail du commentaire.

**Vérifier que**:
- Tous les champs sont affichés correctement
- Les badges ont les bonnes couleurs
- Le lien de référence est cliquable
- Vous pouvez éditer et supprimer le commentaire

### 5. Tester l'édition d'un commentaire
```
Cliquer sur le bouton "Edit" sur la page de détail
```

**Modifier les champs**:
- Changer le type de "Suggestion" à "Correction"
- Changer l'importance de "Medium" à "Urgent"
- Cliquer sur "Save Changes"

**Vérifier que**:
- Les modifications sont sauvegardées
- Les badges sont mis à jour avec les nouvelles couleurs
- Vous êtes redirigé vers la page de détail

### 6. Tester l'affichage sur la page projet
```
URL: http://127.0.0.1:8000/projects/10
```

**Vérifier que**:
- La section "💬 Project Comments" est visible en bas de la page
- Les commentaires affichent tous les nouveaux champs
- Les badges sont colorés correctement
- Le bouton "Add Comment" fonctionne
- Les boutons Edit/Delete sont visibles pour vos commentaires

### 7. Tester la liste des commentaires
```
URL: http://127.0.0.1:8000/comment/by/project/10
```

**Vérifier que**:
- Tous les commentaires du projet sont listés
- Chaque commentaire affiche:
  - Avatar et nom de l'auteur
  - Date
  - Badges (Type, Target, Importance)
  - Sujet (Subject)
  - Contenu
  - Lien de référence (si présent)
- Les boutons d'action fonctionnent

## 🎨 COULEURS DES BADGES

### Types de commentaires
- 🔧 **Correction** - Rouge (#dc3545)
- 💡 **Suggestion** - Jaune (#ffc107)
- ✅ **Validation** - Vert (#28a745)
- ❓ **Question** - Bleu (#17a2b8)

### Importance
- 🔴 **Urgent** - Rouge (#dc3545)
- 🟡 **Medium** - Jaune (#ffc107)
- 🟢 **Low** - Vert (#28a745)

### Target
- 💻 **Code** - Orange clair
- 🎨 **Design** - Orange clair
- 🗄️ **Database** - Orange clair
- 📝 **Other** - Orange clair

## ❌ SI VOUS RENCONTREZ UN PROBLÈME

### Problème: L'erreur persiste
**Solution**: 
1. Videz le cache Symfony: `php bin/console cache:clear`
2. Videz le cache du navigateur: `Ctrl + Shift + R`
3. Redémarrez le serveur Symfony

### Problème: Les badges ne s'affichent pas
**Solution**: 
1. Vérifiez que le commentaire a bien les nouveaux champs remplis
2. Videz le cache du navigateur
3. Vérifiez dans phpMyAdmin que les colonnes existent

### Problème: "Unknown User" s'affiche
**Solution**: 
- C'est normal si l'auteur du commentaire a été supprimé
- Pour les nouveaux commentaires, l'auteur devrait s'afficher correctement

### Problème: Erreur 403 lors de l'édition
**Solution**: 
- Vous ne pouvez éditer que vos propres commentaires
- Connectez-vous avec le compte qui a créé le commentaire
- Ou connectez-vous en tant qu'admin

## 📝 CHECKLIST DE VÉRIFICATION

- [ ] Cache Symfony vidé
- [ ] Cache navigateur vidé
- [ ] Page de détail d'un commentaire fonctionne
- [ ] Ajout d'un nouveau commentaire fonctionne
- [ ] Tous les champs sont affichés
- [ ] Les badges ont les bonnes couleurs
- [ ] Édition d'un commentaire fonctionne
- [ ] Suppression d'un commentaire fonctionne
- [ ] Affichage sur la page projet fonctionne
- [ ] Liste des commentaires fonctionne

## 🎯 URLS DE TEST

1. **Détail d'un commentaire**: http://127.0.0.1:8000/comments/2
2. **Ajouter un commentaire**: http://127.0.0.1:8000/comments/new/project/10
3. **Liste des commentaires**: http://127.0.0.1:8000/comment/by/project/10
4. **Page projet**: http://127.0.0.1:8000/projects/10
5. **Éditer un commentaire**: http://127.0.0.1:8000/comments/2/edit

## ✅ TOUT EST PRÊT!

Le système de commentaires est maintenant complètement fonctionnel avec tous les nouveaux champs. Testez les URLs ci-dessus et vérifiez que tout fonctionne correctement.

Si vous rencontrez un problème, suivez les étapes de dépannage ci-dessus. 🚀
