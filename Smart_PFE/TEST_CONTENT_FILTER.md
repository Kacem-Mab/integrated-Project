# 🧪 TESTS DU CONTENT FILTER

## ✅ CAS QUI DOIVENT PASSER (Acceptés)

### Test 1: Mots courts normaux
- **Subject**: `test`
- **Comment**: `test`
- **Résultat attendu**: ✅ ACCEPTÉ (pas de notification "Junk detected")

### Test 2: Phrases courtes
- **Subject**: `Bug fix`
- **Comment**: `Fixed the login issue`
- **Résultat attendu**: ✅ ACCEPTÉ

### Test 3: Texte normal
- **Subject**: `test terminee de la 2eme tache`
- **Comment**: `test`
- **Résultat attendu**: ✅ ACCEPTÉ

### Test 4: Texte long
- **Subject**: `Rapport de progression`
- **Comment**: `Voici mon rapport détaillé sur l'avancement du projet`
- **Résultat attendu**: ✅ ACCEPTÉ

## ❌ CAS QUI DOIVENT ÊTRE REJETÉS (Gibberish)

### Test 5: Vraiment vide
- **Subject**: ` ` (espace)
- **Comment**: ` ` (espace)
- **Résultat attendu**: ❌ REJETÉ "Junk detected"

### Test 6: Caractères répétés
- **Subject**: `aaaaaaaaaa`
- **Comment**: `111111111`
- **Résultat attendu**: ❌ REJETÉ "Junk detected"

### Test 7: Pattern répétitif
- **Subject**: `asdasdasdasd`
- **Comment**: `123123123123`
- **Résultat attendu**: ❌ REJETÉ "Junk detected"

### Test 8: Keyboard spam
- **Subject**: `qwertyuiop`
- **Comment**: `asdfghjkl`
- **Résultat attendu**: ❌ REJETÉ "Junk detected"

### Test 9: Trop de symboles
- **Subject**: `!!!!!!!!!`
- **Comment**: `;;;;;;;`
- **Résultat attendu**: ❌ REJETÉ "Junk detected"

## 🔤 TEST DES BAD WORDS (Censure)

### Test 10: Bad words simples
- **Subject**: `This is shit`
- **Comment**: `fuck this bug`
- **Résultat attendu**: ✅ ACCEPTÉ mais censuré → `This is s***` et `f*** this bug`

### Test 11: Bad words multiples
- **Subject**: `damn this stupid code`
- **Comment**: `I hate this crap`
- **Résultat attendu**: ✅ ACCEPTÉ mais censuré → `d*** this s***** code` et `I h*** this c***`

## 🚫 TEST DU SPAM

### Test 12: Mots de spam
- **Subject**: `Click here to win`
- **Comment**: `Free money for you`
- **Résultat attendu**: ⚠️ Détecté comme spam (selon configuration)

### Test 13: Contenu normal avec mot "spam"
- **Subject**: `Report spam issue`
- **Comment**: `We need to fix the spam filter`
- **Résultat attendu**: ⚠️ Peut être détecté (mot "spam" dans INAPPROPRIATE_WORDS)

## 📊 RÈGLES ACTUELLES

### isGibberish() - Détection de charabia
```php
// ❌ REJETÉ si:
- Contenu vide (< 1 caractère)
- Moins de 2 mots ET moins de 3 caractères (ex: "a", "ab")
- Caractères répétés 6+ fois (ex: "aaaaaa")
- Pattern répété 4+ fois (ex: "asdasdasd")
- Ratio voyelles/consonnes anormal (< 10% ou > 70%)
- Plus de 50% de caractères spéciaux
- Pattern de clavier (qwerty, asdfgh, etc.) dans texte court

// ✅ ACCEPTÉ si:
- 3+ caractères (ex: "test", "bug", "fix")
- 2+ mots (ex: "test ok", "bug fix")
- Texte normal avec sens
```

### filterBadWords() - Censure
```php
// Liste des bad words:
'damn', 'hell', 'crap', 'stupid', 'idiot', 'fool',
'hate', 'kill', 'die', 'suck', 'shit', 'fuck',
'ass', 'bitch', 'bastard', 'dick', 'pussy'

// Censure: garde la 1ère lettre + astérisques
"shit" → "s***"
"fuck" → "f***"
```

### containsSpam() - Détection de spam
```php
// Mots de spam:
'viagra', 'cialis', 'casino', 'lottery', 'winner', 'prize',
'click here', 'buy now', 'limited offer', 'act now',
'free money', 'make money fast', 'work from home'
```

### containsInappropriateContent() - Contenu inapproprié
```php
// Mots inappropriés:
'spam', 'scam', 'hack', 'phishing'
```

## 🎯 COMMENT TESTER

1. **Aller sur**: `http://127.0.0.1:8000/comments/new`
2. **Remplir le formulaire** avec les cas de test ci-dessus
3. **Soumettre** et vérifier le résultat
4. **Vérifier**:
   - ✅ Pas de notification rouge = ACCEPTÉ
   - ❌ Notification "Junk detected" = REJETÉ
   - 🔤 Mots censurés = Bad words filtrés

## 🔧 AJUSTEMENTS POSSIBLES

Si tu veux être **MOINS STRICT**:
```php
// Dans isGibberish(), changer:
if (count($words) < 2 && strlen($content) < 3) {
// En:
if (strlen($content) < 1) { // Accepte tout sauf vide
```

Si tu veux être **PLUS STRICT**:
```php
// Dans isGibberish(), changer:
if (count($words) < 2 && strlen($content) < 3) {
// En:
if (count($words) < 2 && strlen($content) < 20) { // Rejette mots courts
```

## ✅ RÉSULTAT ACTUEL

Avec les modifications appliquées:
- ✅ "test" est maintenant ACCEPTÉ (4 caractères)
- ✅ "Bug fix" est ACCEPTÉ (2 mots)
- ✅ Textes courts normaux sont ACCEPTÉS
- ❌ Vraiment gibberish est toujours REJETÉ
- 🔤 Bad words sont toujours CENSURÉS

**Le filtre est maintenant moins strict et plus pratique! 🎉**
