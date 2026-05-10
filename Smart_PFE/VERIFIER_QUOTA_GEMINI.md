# 🔍 COMMENT VÉRIFIER TON QUOTA GEMINI API

## 📊 MÉTHODE 1: Via Google AI Studio (RECOMMANDÉ)

### Étape 1: Va sur Google AI Studio
```
https://aistudio.google.com/app/apikey
```

### Étape 2: Connecte-toi
- Utilise le même compte Google que pour ta clé API

### Étape 3: Regarde tes clés API
Tu verras:
```
API Keys
├─ AIzaSyDmPFtJy-HmlqRM9GOFQyQwvQvwPQ3Uk-E
│  └─ Usage: XX requests today
│
└─ AIzaSyAZpAqECmLF8pRPio4YfLNs84WIBVzFg6M
   └─ Usage: XX requests today
```

### Étape 4: Clique sur une clé
Tu verras les détails:
- Nombre de requêtes aujourd'hui
- Nombre de requêtes ce mois
- Limite quotidienne
- Limite mensuelle

---

## 📊 MÉTHODE 2: Via Google Cloud Console

### Étape 1: Va sur Google Cloud Console
```
https://console.cloud.google.com/apis/api/generativelanguage.googleapis.com/quotas
```

### Étape 2: Connecte-toi
- Même compte Google

### Étape 3: Regarde les quotas
Tu verras:
```
Quotas & System Limits
├─ Requests per minute: 60
├─ Requests per day: 1,500
└─ Tokens per minute: 32,000
```

---

## 📊 MÉTHODE 3: Test Direct (SIMPLE)

### Crée un fichier de test:

```bash
# Crée le fichier
touch test_gemini_quota.php
```

Contenu du fichier `test_gemini_quota.php`:

```php
<?php

// Ta clé API
$apiKey = 'AIzaSyDmPFtJy-HmlqRM9GOFQyQwvQvwPQ3Uk-E';

// URL de l'API
$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key={$apiKey}";

// Données de test
$data = [
    'contents' => [
        ['parts' => [['text' => 'Hello']]]
    ]
];

// Appel API
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: {$httpCode}\n";

if ($httpCode === 200) {
    echo "✅ API fonctionne! Tu as encore du quota!\n";
} elseif ($httpCode === 429) {
    echo "❌ Quota dépassé! Attends demain.\n";
    echo "Réponse: {$response}\n";
} else {
    echo "⚠️ Erreur: {$httpCode}\n";
    echo "Réponse: {$response}\n";
}
```

### Lance le test:

```bash
php test_gemini_quota.php
```

**Résultat:**
- `200` = ✅ Tu as encore du quota
- `429` = ❌ Quota dépassé
- Autre = ⚠️ Problème avec la clé

---

## 📊 LIMITES GRATUITES GEMINI

### Quota gratuit (par jour):

```
Gemini Pro (gratuit):
├─ 60 requêtes par minute
├─ 1,500 requêtes par jour
└─ 32,000 tokens par minute
```

### Quota gratuit (par mois):

```
Pas de limite mensuelle stricte
Mais limité à 1,500 requêtes/jour
```

---

## 🔍 VÉRIFIER DANS TON CODE

### Regarde les logs Symfony:

```bash
# Voir les logs
tail -f var/log/dev.log

# Cherche les erreurs 429
grep "429" var/log/dev.log
```

### Ajoute un compteur dans ton code:

Dans `ProjectController.php`, ajoute:

```php
private function callGeminiApi(string $prompt): string
{
    // Log avant l'appel
    error_log("Gemini API call at " . date('Y-m-d H:i:s'));
    
    try {
        // Ton code existant...
        $response = $this->httpClient->request('POST', $url, ['json' => $data]);
        
        // Log succès
        error_log("Gemini API success");
        
        return $result;
    } catch (\Exception $e) {
        // Log erreur
        error_log("Gemini API error: " . $e->getMessage());
        
        if (str_contains($e->getMessage(), '429')) {
            error_log("⚠️ QUOTA DÉPASSÉ!");
        }
        
        throw $e;
    }
}
```

Puis regarde les logs:

```bash
grep "Gemini API" var/log/dev.log | wc -l
# Nombre d'appels aujourd'hui
```

---

## 📊 TABLEAU DES CODES D'ERREUR

| Code | Signification | Solution |
|------|---------------|----------|
| 200 | ✅ Succès | Continue normalement |
| 400 | ❌ Mauvaise requête | Vérifie ton code |
| 401 | ❌ Clé invalide | Vérifie ta clé API |
| 403 | ❌ Accès refusé | Active l'API |
| 429 | ❌ Quota dépassé | Attends ou change de clé |
| 500 | ❌ Erreur serveur | Réessaye plus tard |

---

## 🎯 CONSEILS POUR ÉCONOMISER LE QUOTA

### 1. Utilise le cache

```php
use Symfony\Contracts\Cache\CacheInterface;

public function aiSuggestions(Project $project, CacheInterface $cache): JsonResponse
{
    $cacheKey = 'ai_suggestions_project_' . $project->getId();
    
    // Cache pour 24 heures
    $suggestions = $cache->get($cacheKey, function() use ($project) {
        return $this->callGeminiApi($project);
    }, 86400); // 24h
    
    return $this->json(['success' => true, 'suggestions' => $suggestions]);
}
```

### 2. Limite les appels

```php
// Vérifie la dernière utilisation
$lastCall = $cache->get('last_gemini_call_' . $userId, function() {
    return 0;
});

$now = time();
if ($now - $lastCall < 60) {
    return $this->json(['error' => 'Attends 1 minute entre chaque appel'], 429);
}

$cache->set('last_gemini_call_' . $userId, $now);
```

### 3. Utilise les 2 clés en alternance

```php
private function getApiKey(): string
{
    $keys = [
        'AIzaSyDmPFtJy-HmlqRM9GOFQyQwvQvwPQ3Uk-E',
        'AIzaSyAZpAqECmLF8pRPio4YfLNs84WIBVzFg6M'
    ];
    
    // Alterne entre les clés
    $index = date('H') % 2; // Change toutes les heures
    return $keys[$index];
}
```

---

## 🔍 VÉRIFICATION RAPIDE MAINTENANT

### Option 1: Via navigateur

1. Va sur: https://aistudio.google.com/app/apikey
2. Connecte-toi
3. Regarde l'usage de tes clés

### Option 2: Via terminal

```bash
# Test rapide
curl -X POST \
  "https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key=AIzaSyDmPFtJy-HmlqRM9GOFQyQwvQvwPQ3Uk-E" \
  -H "Content-Type: application/json" \
  -d '{"contents":[{"parts":[{"text":"test"}]}]}'

# Si tu vois du JSON → ✅ Ça marche
# Si tu vois "429" → ❌ Quota dépassé
```

---

## 📊 RÉSUMÉ

### Pour vérifier ton quota:

1. **Le plus simple**: Va sur https://aistudio.google.com/app/apikey
2. **Le plus précis**: Va sur Google Cloud Console
3. **Le plus rapide**: Lance le script PHP de test

### Limites à retenir:

- 60 requêtes/minute
- 1,500 requêtes/jour
- Si dépassé → Attends 24h ou utilise l'autre clé

**Tu veux que je crée le script de test pour toi?** 😊
