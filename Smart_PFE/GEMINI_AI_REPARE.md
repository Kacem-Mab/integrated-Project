# ✅ Gemini AI - RÉPARÉ ET FONCTIONNEL

## 🎯 Problème Résolu

**Problème** : Les fonctionnalités AI (Suggestions + OCR) ne fonctionnaient plus
**Cause** : Quota API Gemini dépassé (20 requêtes/jour utilisées)
**Solution** : Nouvelle clé API créée dans un nouveau projet Google

---

## 🔑 Configuration Actuelle

### Clé Primaire (NOUVELLE - Quota frais)
```
GEMINI_API_KEY=AIzaSyDmPFtJy-HmlqRM9GOFQyQwvQvwPQ3Uk-E
```
- ✅ Testée et fonctionnelle
- ✅ Quota disponible : 20 requêtes/jour
- ✅ Nouveau projet Google Cloud

### Clé Secondaire (Backup)
```
GEMINI_API_KEY_SECONDARY=AIzaSyAZpAqECmLF8pRPio4YfLNs84WIBVzFg6M
```
- Utilisée automatiquement si la primaire atteint son quota

---

## 🤖 Fonctionnalités AI Disponibles

### 1. AI Suggestions pour Projets
**Où** : Page détail d'un projet (`/projects/{id}`)
**Bouton** : "🤖 Refresh AI Suggestions"
**Fonction** : Génère 5 suggestions d'amélioration basées sur le titre et la description du projet

### 2. OCR - Extraction de Texte
**Où** : Page des documents (`/documents`)
**Bouton** : "🔍 AI Extraction (OCR/Text)"
**Fonction** : Extrait le texte des images, PDFs et fichiers texte
**Formats supportés** : JPG, PNG, GIF, WEBP, PDF, TXT

### 3. Analyse de Pertinence
**Où** : Page des documents (`/documents`)
**Bouton** : "✨ AI Relevance Analysis"
**Fonction** : Analyse si le document est pertinent pour le projet et génère un résumé

---

## 📊 Limites et Quotas

### Quota Gratuit
- **20 requêtes/jour** par clé API
- **2 clés configurées** = 40 requêtes/jour au total
- Le système bascule automatiquement sur la clé secondaire si la primaire est épuisée

### Que se passe-t-il si le quota est dépassé ?
- Les suggestions AI affichent un message "AI is busy"
- Le système utilise des suggestions génériques (fallback)
- Le quota se réinitialise automatiquement chaque jour

---

## 🧪 Comment Tester

### Test 1 : AI Suggestions
1. Va sur http://127.0.0.1:8000/projects
2. Clique sur un projet
3. Clique sur "🤖 Refresh AI Suggestions"
4. Tu devrais voir 5 suggestions apparaître

### Test 2 : OCR
1. Va sur http://127.0.0.1:8000/documents
2. Upload une image ou un PDF
3. Clique sur "🔍 AI Extraction (OCR/Text)"
4. Le texte extrait s'affiche dans une popup

### Test 3 : Analyse de Document
1. Sur la page des documents
2. Clique sur "✨ AI Relevance Analysis"
3. Tu verras un résumé + analyse de pertinence

---

## 🔧 Maintenance

### Si le quota est dépassé à nouveau
1. Va sur https://aistudio.google.com/app/apikey
2. Clique "Create API key"
3. Choisis "+ Create project" (nouveau projet)
4. Copie la nouvelle clé
5. Remplace dans `.env` : `GEMINI_API_KEY=nouvelle_cle`
6. Vide le cache : `php bin/console cache:clear`

### Vérifier l'utilisation du quota
- Va sur https://ai.google.dev/gemini-api/docs/rate-limits
- Connecte-toi avec ton compte Google
- Tu verras l'utilisation en temps réel

---

## ✅ Statut Final

- ✅ Nouvelle clé API configurée
- ✅ Cache Symfony vidé
- ✅ API testée et fonctionnelle
- ✅ Système de fallback en place
- ✅ 2 clés configurées (primaire + secondaire)

**Les fonctionnalités AI sont maintenant 100% opérationnelles !** 🎉
