# 🔧 Dépannage AI Suggestions pour ta Collègue

## Problème : AI Suggestions ne fonctionne pas

### ✅ Solution 1 : Vider le Cache (90% des cas)

```bash
# Elle doit exécuter :
php bin/console cache:clear

# Puis rafraîchir la page (Ctrl+F5)
```

---

### ✅ Solution 2 : Vérifier la Clé dans .env

Elle doit ouvrir son fichier `.env` et vérifier :

```env
# Doit avoir EXACTEMENT ces lignes :
GEMINI_API_KEY=AIzaSyDmPFtJy-HmlqRM9GOFQyQwvQvwPQ3Uk-E
GEMINI_API_KEY_SECONDARY=AIzaSyAZpAqECmLF8pRPio4YfLNs84WIBVzFg6M
```

**Vérifier** :
- ✅ Pas d'espace avant ou après la clé
- ✅ Pas de guillemets autour de la clé
- ✅ La ligne n'est pas commentée (pas de # devant)

---

### ✅ Solution 3 : Quota API Dépassé

Si vous utilisez tous la même clé, le quota peut être dépassé (15 requêtes/minute).

**Test** : Attendre 1 minute et réessayer.

**Solution permanente** : Elle crée sa propre clé :
1. Aller sur : https://aistudio.google.com/app/apikey
2. Se connecter avec son compte Google
3. Cliquer "Create API Key"
4. Copier la nouvelle clé
5. Remplacer dans son `.env` :
```env
GEMINI_API_KEY=SA_NOUVELLE_CLE
```

---

### ✅ Solution 4 : Redémarrer le Serveur

```bash
# Arrêter le serveur (Ctrl+C)
# Puis redémarrer :
symfony server:start
```

---

### ✅ Solution 5 : Vérifier l'Erreur Exacte

Demande-lui d'ouvrir la console JavaScript (F12) et de regarder l'erreur.

**Si elle voit** :
- `429 Rate Limit` → Quota dépassé, attendre 1 minute
- `401 Unauthorized` → Clé invalide, vérifier `.env`
- `500 Internal Error` → Cache pas vidé, faire `php bin/console cache:clear`

---

## 🧪 Test Rapide

Dis-lui de faire ce test :

```bash
# 1. Vider le cache
php bin/console cache:clear

# 2. Aller sur
http://127.0.0.1:8000/projects/6

# 3. Ouvrir la console (F12)

# 4. Cliquer "Get AI Suggestions"

# 5. Regarder la console :
# - Si ça marche : ✅ Suggestions affichées
# - Si erreur 429 : ⏰ Attendre 1 minute
# - Si erreur 401 : 🔑 Clé invalide
# - Si erreur 500 : 🗑️ Vider le cache
```

---

## 📊 Métiers qui Fonctionnent SANS Clé API

Si AI Suggestions ne marche pas, elle peut quand même tester :

### 1. Export Excel ✅
```
http://127.0.0.1:8000/projects
→ Bouton "Export Excel"
```

### 2. Timeline ✅
```
http://127.0.0.1:8000/projects/6
→ Bouton "View Timeline"
```

### 3. Voice Comments ✅
```
http://127.0.0.1:8000/comments/new/project/6
→ Bouton "Voice"
```

### 4. Traduction ✅
```
http://127.0.0.1:8000/comments/by/project/6
→ Boutons FR/EN/AR sur chaque commentaire
```

### 5. Sentiment Analysis ✅
```
http://127.0.0.1:8000/comments/by/project/6
→ Badges 😊/😐/😠 automatiques
```

---

## 🎯 Checklist de Dépannage

Demande-lui de faire dans l'ordre :

- [ ] 1. Vider le cache : `php bin/console cache:clear`
- [ ] 2. Vérifier `.env` : Clé présente et correcte
- [ ] 3. Redémarrer serveur : `symfony server:start`
- [ ] 4. Attendre 1 minute (quota)
- [ ] 5. Tester avec F12 ouvert (voir erreur exacte)
- [ ] 6. Si rien ne marche : Créer sa propre clé

---

## 💡 Solution Rapide si Urgence

Si elle doit tester MAINTENANT et que ça ne marche pas :

**Option 1** : Tester les autres métiers (Export, Timeline, Voice) qui ne nécessitent pas de clé

**Option 2** : Créer sa propre clé Gemini (5 min) :
- https://aistudio.google.com/app/apikey
- Créer clé
- Mettre dans `.env`
- Vider cache

---

## 📞 Message pour ta Collègue

```
Salut! Si AI Suggestions ne marche pas :

1. Fais : php bin/console cache:clear
2. Rafraîchis la page (Ctrl+F5)
3. Réessaye

Si ça marche toujours pas :
- Ouvre F12 (console)
- Clique "Get AI Suggestions"
- Dis-moi l'erreur que tu vois

En attendant, tu peux tester :
- Export Excel (bouton vert)
- Timeline (bouton violet)
- Voice Comments (bouton bleu)

Ces 3 métiers marchent sans clé API! 🚀
```

---

## ✅ Résumé Ultra-Court

```bash
# Commande magique :
php bin/console cache:clear

# Puis tester :
http://127.0.0.1:8000/projects/6
→ Cliquer "Get AI Suggestions"

# Si erreur 429 : Attendre 1 minute
# Si erreur 401 : Vérifier clé dans .env
# Si erreur 500 : Revider le cache
```

**Dans 90% des cas, vider le cache suffit!** 🎉
