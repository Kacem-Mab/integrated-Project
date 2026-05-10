# 📋 Guide pour Tester les Métiers AI

## Pour ta collègue qui a fait `git pull`

### ⚠️ Problème
Les métiers AI (Gemini Suggestions, OCR, Document Analysis) ne fonctionnent pas car elle n'a pas les clés API.

### ✅ Solution Rapide (2 min)

#### 1. Ouvrir le fichier `.env`
```bash
# Dans son projet, ouvrir le fichier .env
```

#### 2. Ajouter ces lignes (si elles n'existent pas)
```env
###> Gemini AI Configuration ###
GEMINI_API_KEY=AIzaSyDmPFtJy-HmlqRM9GOFQyQwvQvwPQ3Uk-E
GEMINI_API_KEY_SECONDARY=AIzaSyAZpAqECmLF8pRPio4YfLNs84WIBVzFg6M
###< Gemini AI Configuration ###
```

#### 3. Vider le cache
```bash
php bin/console cache:clear
```

#### 4. Tester
```bash
# Aller sur un projet
http://127.0.0.1:8000/projects/6

# Cliquer "Get AI Suggestions"
# ✅ Devrait fonctionner maintenant
```

---

## 🎯 Métiers à Tester

### 1. Export Excel ✅ (Pas besoin de clé API)
```
http://127.0.0.1:8000/projects
→ Cliquer "Export Excel"
→ Fichier CSV téléchargé
```

### 2. Timeline ✅ (Pas besoin de clé API)
```
http://127.0.0.1:8000/projects/6
→ Cliquer "View Timeline"
→ Modal avec historique
```

### 3. Voice Comments ✅ (Pas besoin de clé API)
```
http://127.0.0.1:8000/comments/new/project/6
→ Cliquer "Voice"
→ Parler → Texte apparaît
```

### 4. AI Suggestions ⚠️ (Besoin clé Gemini)
```
http://127.0.0.1:8000/projects/6
→ Cliquer "Get AI Suggestions"
→ 5 suggestions affichées
```

### 5. OCR Documents ⚠️ (Besoin clé Gemini)
```
http://127.0.0.1:8000/documents
→ Cliquer "AI Extraction (OCR)" sur un document
→ Texte extrait affiché
```

### 6. Document Analysis ⚠️ (Besoin clé Gemini)
```
http://127.0.0.1:8000/documents
→ Cliquer "AI Relevance Analysis" sur un document
→ Résumé + pertinence affichés
```

---

## 📝 Note Importante

**Le fichier `.env` n'est PAS dans Git** (il est dans `.gitignore`).

Donc chaque personne doit avoir son propre `.env` avec les clés API.

**Options** :
1. ✅ **Partager les clés** (comme ci-dessus) - Simple et rapide
2. ❌ **Créer ses propres clés** - Plus long (15 min)

---

## 🔑 Si elle veut créer ses propres clés Gemini

1. Aller sur : https://aistudio.google.com/app/apikey
2. Se connecter avec un compte Google
3. Cliquer "Create API Key"
4. Copier la clé
5. Mettre dans `.env` :
```env
GEMINI_API_KEY=SA_NOUVELLE_CLE_ICI
```

---

## ✅ Checklist pour ta Collègue

- [ ] Fichier `.env` ouvert
- [ ] Clés Gemini ajoutées
- [ ] Cache vidé (`php bin/console cache:clear`)
- [ ] Base de données à jour (`php bin/console doctrine:schema:update --force`)
- [ ] Serveur redémarré
- [ ] Tests effectués

---

## 🚀 Résumé Ultra-Court

```bash
# 1. Ouvrir .env
# 2. Ajouter :
GEMINI_API_KEY=AIzaSyDmPFtJy-HmlqRM9GOFQyQwvQvwPQ3Uk-E
GEMINI_API_KEY_SECONDARY=AIzaSyAZpAqECmLF8pRPio4YfLNs84WIBVzFg6M

# 3. Vider cache
php bin/console cache:clear

# 4. Tester
http://127.0.0.1:8000/projects/6
```

**C'est tout!** 🎉
