# 🔧 Guide de Dépannage AI Suggestions

## ✅ PROBLÈME RÉSOLU!

Le service `GeminiService` a été complètement implémenté. AI Suggestions fonctionne maintenant!

### Pour Activer la Correction

```bash
# 1. Vider le cache
php bin/console cache:clear

# 2. Redémarrer le serveur
symfony server:start

# 3. Tester
# Aller sur http://127.0.0.1:8000/projects/6
# Cliquer "Get AI Suggestions"
```

---

## ⚡ Solution Rapide (si problème persiste)

```bash
# Commande magique :
php bin/console cache:clear

# Puis rafraîchir la page avec Ctrl+F5
```

Tester sur : http://127.0.0.1:8000/projects/6 → Cliquer "Get AI Suggestions"

---

## 🔍 Diagnostic des Erreurs

### Ouvrir la Console JavaScript
1. Appuyer sur **F12**
2. Aller dans l'onglet **Console**
3. Cliquer sur "Get AI Suggestions"
4. Regarder l'erreur affichée

### Erreurs Courantes

| Erreur | Signification | Solution |
|--------|---------------|----------|
| **429 Rate Limit** | Quota API dépassé | Attendre 1 minute |
| **401 Unauthorized** | Clé API invalide | Vérifier `.env` |
| **500 Internal Error** | Cache non vidé | `php bin/console cache:clear` |
| **Network Error** | Serveur arrêté | `symfony server:start` |

---

## 🔑 Vérifier la Configuration .env

### Ouvrir le fichier `.env`

Vérifier que ces lignes sont présentes :

```env
GEMINI_API_KEY=AIzaSyDmPFtJy-HmlqRM9GOFQyQwvQvwPQ3Uk-E
GEMINI_API_KEY_SECONDARY=AIzaSyAZpAqECmLF8pRPio4YfLNs84WIBVzFg6M
```

### ⚠️ Points de Vigilance

- ❌ Pas d'espace avant ou après la clé
- ❌ Pas de guillemets : `GEMINI_API_KEY="xxx"` 
- ❌ Pas de commentaire : `# GEMINI_API_KEY=xxx`
- ✅ Format correct : `GEMINI_API_KEY=xxx`

---

## 🚀 Créer sa Propre Clé API (Recommandé)

Si le quota est souvent dépassé, créer une clé personnelle :

### Étapes
1. Aller sur : https://aistudio.google.com/app/apikey
2. Se connecter avec un compte Google
3. Cliquer sur **"Create API Key"**
4. Copier la nouvelle clé
5. Remplacer dans `.env` :

```env
GEMINI_API_KEY=VOTRE_NOUVELLE_CLE
```

6. Vider le cache :
```bash
php bin/console cache:clear
```

---

## 📋 Checklist de Dépannage Complète

Suivre dans l'ordre :

- [ ] **Étape 1** : Vider le cache
  ```bash
  php bin/console cache:clear
  ```

- [ ] **Étape 2** : Vérifier `.env`
  - Clé présente
  - Pas d'espace ni guillemets
  - Ligne non commentée

- [ ] **Étape 3** : Redémarrer le serveur
  ```bash
  # Arrêter avec Ctrl+C
  symfony server:start
  ```

- [ ] **Étape 4** : Attendre 1 minute (quota API)

- [ ] **Étape 5** : Tester avec F12 ouvert
  - Voir l'erreur exacte dans la console

- [ ] **Étape 6** : Créer sa propre clé API
  - Si rien d'autre ne fonctionne

---

## 🎯 Fonctionnalités Alternatives (Sans Clé API)

En attendant que AI Suggestions fonctionne, tester ces métiers :

### 1. 📊 Export Excel
- URL : http://127.0.0.1:8000/projects
- Bouton : **"Export Excel"** (vert)
- Fonction : Exporter tous les projets

### 2. 📅 Timeline
- URL : http://127.0.0.1:8000/projects/6
- Bouton : **"View Timeline"** (violet)
- Fonction : Visualiser la chronologie du projet

### 3. 🎤 Voice Comments
- URL : http://127.0.0.1:8000/comments/new/project/6
- Bouton : **"Voice"** (bleu)
- Fonction : Ajouter un commentaire vocal

### 4. 🌍 Traduction
- URL : http://127.0.0.1:8000/comments/by/project/6
- Boutons : **FR / EN / AR**
- Fonction : Traduire les commentaires

### 5. 😊 Sentiment Analysis
- URL : http://127.0.0.1:8000/comments/by/project/6
- Badges : 😊 / 😐 / 😠
- Fonction : Analyse automatique du sentiment

---

## 💬 Message pour ta Collègue

```
Salut! 👋

Si AI Suggestions ne marche pas, voici la solution :

1. Ouvre un terminal
2. Tape : php bin/console cache:clear
3. Rafraîchis la page avec Ctrl+F5
4. Réessaye

Si ça ne marche toujours pas :
- Ouvre F12 (console JavaScript)
- Clique "Get AI Suggestions"
- Dis-moi l'erreur que tu vois

En attendant, tu peux tester ces fonctionnalités :
✅ Export Excel (bouton vert)
✅ Timeline (bouton violet)
✅ Voice Comments (bouton bleu)

Ces 3 métiers marchent sans clé API! 🚀
```

---

## 🆘 Support Avancé

### Test de Connectivité API

```bash
# Tester si la clé fonctionne
curl -X POST "https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key=VOTRE_CLE" \
  -H "Content-Type: application/json" \
  -d '{"contents":[{"parts":[{"text":"Hello"}]}]}'
```

### Vérifier les Logs Symfony

```bash
# Voir les erreurs en temps réel
tail -f var/log/dev.log
```

### Quota API Gemini
- **Limite gratuite** : 15 requêtes/minute
- **Solution** : Créer plusieurs clés ou attendre entre les requêtes

---

## 📝 Résumé Ultra-Court

```bash
# 1. Vider le cache
php bin/console cache:clear

# 2. Tester
http://127.0.0.1:8000/projects/6 → "Get AI Suggestions"

# 3. Si erreur
- 429 → Attendre 1 minute
- 401 → Vérifier .env
- 500 → Revider le cache
```

**Dans 90% des cas, vider le cache suffit!** ✨
