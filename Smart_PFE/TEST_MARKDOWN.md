# 📝 Guide de Test - Markdown dans les Commentaires

## 🎯 Comment Tester le Markdown ?

### Étape 1: Aller sur un Projet
1. Connecte-toi à ton application
2. Va sur n'importe quel projet
3. Trouve la section "Commentaires"

### Étape 2: Créer un Commentaire avec Markdown

Dans le champ de commentaire, écris ceci:

```
# Titre Principal

## Sous-titre

**Texte en gras** et *texte en italique*

### Liste à puces:
- Point 1
- Point 2
- Point 3

### Liste numérotée:
1. Premier
2. Deuxième
3. Troisième

### Code inline:
Utilise `console.log()` pour débugger

### Bloc de code:
```javascript
function hello() {
    console.log("Hello World!");
}
```

### Liens:
[Visitez Google](https://google.com)

### Citation:
> Ceci est une citation importante

### Tableau:
| Colonne 1 | Colonne 2 |
|-----------|-----------|
| Valeur 1  | Valeur 2  |
| Valeur 3  | Valeur 4  |
```

### Étape 3: Soumettre le Commentaire
- Clique sur "Ajouter commentaire"
- Le commentaire sera affiché avec le formatage Markdown !

---

## ✅ Ce qui Devrait Fonctionner

Après avoir soumis le commentaire, tu devrais voir:
- ✅ Les titres en différentes tailles
- ✅ Le texte en **gras** et *italique*
- ✅ Les listes à puces et numérotées
- ✅ Le code avec coloration syntaxique
- ✅ Les liens cliquables
- ✅ Les citations avec style spécial
- ✅ Les tableaux formatés

---

## 🔍 Où Tester ?

Le Markdown fonctionne dans:
1. **Commentaires sur Projects** - `/projects/{id}`
2. **Commentaires sur Documents** - `/documents/{id}`
3. **Commentaires sur Tasks** - `/tasks/{id}`
4. **Réponses aux commentaires** - Bouton "Reply"

---

## 💡 Test Rapide (Copie-Colle)

Copie-colle ce texte dans un commentaire:

```
## Test Markdown ✅

**Important:** Ceci est un test

- Feature 1
- Feature 2

`Code: $variable = "test";`

> Citation de test
```

---

## 🎨 Exemples d'Utilisation Réelle

### Pour un Bug Report:
```
## 🐛 Bug trouvé

**Description:** Le bouton ne fonctionne pas

**Étapes:**
1. Aller sur la page
2. Cliquer sur le bouton
3. Erreur apparaît

**Code concerné:**
`src/Controller/ProjectController.php`
```

### Pour une Suggestion:
```
## 💡 Suggestion d'amélioration

**Proposition:** Ajouter un filtre de recherche

**Avantages:**
- Plus rapide
- Plus facile
- Meilleure UX
```

---

## ⚠️ Note Importante

Le Markdown est déjà activé dans tous les templates de commentaires:
- `templates/comment/show.html.twig`
- `templates/comment/index.html.twig`
- `templates/comment/by_element.html.twig`
- `templates/comment/reply.html.twig`

Pas besoin de configuration supplémentaire ! 🎉

---

## 🚀 Prêt à Tester ?

1. Va sur un projet
2. Ajoute un commentaire avec du Markdown
3. Vérifie que le formatage s'affiche correctement
4. Teste aussi les réponses aux commentaires

**C'est tout !** 😊
