# 🧪 GUIDE DE TEST RAPIDE - FONCTIONNALITÉS AI

## ⚡ TESTS À FAIRE MAINTENANT (5 minutes)

### 1️⃣ Démarrer le serveur
```bash
symfony serve
# OU
php -S 127.0.0.1:8000 -t public
```

### 2️⃣ Test des suggestions AI Gemini

**URL**: `http://127.0.0.1:8000/projects/12`

**Actions**:
1. Ouvrir un projet existant
2. Chercher le bouton "Get AI Suggestions" ou "AI Suggestions"
3. Cliquer dessus
4. **RÉSULTAT ATTENDU**: 
   - 5 suggestions apparaissent
   - Format: **[Category]**: suggestion text
   - Catégories: Architecture, Security, Performance, UX/UI, Testing, Documentation, etc.

**Si ça ne marche pas**:
- Vérifier que `GEMINI_API_KEY` est configuré dans `.env`
- Vérifier les logs: `tail -f var/log/dev.log`
- Si "Rate Limit", attendre 1 minute et réessayer

### 3️⃣ Test de l'analyse de documents

**URL**: `http://127.0.0.1:8000/projects/12/documents`

**Actions**:
1. Uploader un document (PDF, image, ou texte)
2. Attendre l'analyse automatique
3. **RÉSULTAT ATTENDU**:
   - Résumé du document en 2 phrases
   - Vérification de pertinence: [YES/NO/PARTIAL]
   - Explication de la pertinence

**Formats supportés**:
- Images: JPEG, PNG, GIF, WebP
- Documents: PDF, TXT

### 4️⃣ Test du filtrage de contenu

**URL**: `http://127.0.0.1:8000/projects/12/comments/new`

**Test 1 - Bad Words**:
1. Créer un commentaire avec: "This is shit and fuck"
2. **RÉSULTAT ATTENDU**: "This is s*** and f***"

**Test 2 - Gibberish**:
1. Créer un commentaire avec: "aaaaaaaaaa"
2. **RÉSULTAT ATTENDU**: Détecté comme gibberish, peut être rejeté

**Test 3 - Spam**:
1. Créer un commentaire avec: "Click here to win free money"
2. **RÉSULTAT ATTENDU**: Détecté comme spam

### 5️⃣ Test du score de qualité

**Dans le code**:
```php
$contentFilter = $this->container->get(ContentFilterService::class);
$score = $contentFilter->getQualityScore("Votre texte ici");
// Score de 0 à 100
```

**Scores attendus**:
- Texte normal et long: 100-120
- Texte court mais propre: 80-100
- Texte avec spam: 50-70
- Gibberish: 0-50

## 🔍 VÉRIFICATIONS RAPIDES

### Vérifier que les services sont chargés
```bash
php bin/console debug:container GeminiService
php bin/console debug:container ContentFilterService
php bin/console debug:container AkismetService
```

### Vérifier qu'il n'y a pas d'erreurs
```bash
php bin/console cache:clear
# Doit afficher: [OK] Cache cleared
```

### Vérifier les diagnostics
```bash
# Aucune erreur ne doit apparaître
php bin/console lint:container
```

## 📊 CHECKLIST VALIDATION

- [ ] Serveur démarre sans erreur
- [ ] Suggestions AI fonctionnent sur un projet
- [ ] Analyse de documents fonctionne (upload + résumé)
- [ ] Bad words sont censurés dans les commentaires
- [ ] Gibberish est détecté
- [ ] Spam est détecté
- [ ] Aucune erreur dans les logs

## 🚨 EN CAS DE PROBLÈME

### Erreur "Gemini API key not configured"
```bash
# Vérifier le fichier .env
cat .env | grep GEMINI

# Doit contenir:
GEMINI_API_KEY=votre_cle_ici
GEMINI_API_KEY_SECONDARY=votre_cle_secondaire_ici
```

### Erreur "Rate Limit Exceeded"
- **Solution**: Attendre 1 minute
- **Ou**: Créer une nouvelle clé API sur https://aistudio.google.com/app/apikey
- **Ou**: Le système bascule automatiquement vers la clé secondaire

### Erreur "Class not found"
```bash
composer dump-autoload
php bin/console cache:clear
```

### Erreur "Invalid service definition"
```bash
# Vérifier que les paramètres correspondent
php bin/console debug:container --parameters | grep gemini
php bin/console debug:container --parameters | grep akismet
```

## 🎯 POUR LA VALIDATION DE DEMAIN

**Prépare ces démonstrations**:

1. **Démo AI Suggestions** (30 secondes)
   - Ouvrir un projet
   - Cliquer sur "Get AI Suggestions"
   - Montrer les 5 suggestions générées

2. **Démo Analyse de Documents** (1 minute)
   - Uploader un PDF ou une image
   - Montrer le résumé automatique
   - Montrer la vérification de pertinence

3. **Démo Filtrage de Contenu** (30 secondes)
   - Créer un commentaire avec un bad word
   - Montrer que c'est censuré automatiquement

**Phrases à dire**:
- "Le système utilise Google Gemini AI pour générer des suggestions intelligentes"
- "L'OCR extrait automatiquement le texte des documents uploadés"
- "Le filtrage de contenu protège contre le spam et les contenus inappropriés"
- "Le système a un failover automatique en cas de rate limit"

## ✅ TOUT EST PRÊT!

Si tous les tests passent, tu es prêt pour la validation! 🎉
