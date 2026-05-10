# 🎥 Système de Liens de Visioconférence - Explication Complète

## 🎯 Objectif

Générer automatiquement un lien de visioconférence quand on crée un meeting en ligne.

---

## 📋 Système Utilisé

### ✅ Jitsi Meet (GRATUIT - Utilisé actuellement)

**Fichier :** `src/Service/JitsiMeetingService.php`

**Pourquoi Jitsi ?**
- ✅ 100% GRATUIT
- ✅ Pas de clé API
- ✅ Pas de configuration
- ✅ Illimité
- ✅ Open source
- ✅ Sécurisé (chiffrement end-to-end)

---

## 🗑️ Fichiers supprimés

### ❌ Google Meet (système alternatif supprimé)
- `src/Service/OnlineMeetingService.php` (supprimé)
- `CONFIGURATION_SERVICES_GOOGLE_MEET.yaml` (supprimé)
- Paramètres Google Calendar dans `config/services.yaml` (supprimés)

**Raison :** Google Meet nécessite Google Workspace (payant) et une configuration OAuth complexe. Jitsi est gratuit et fonctionne parfaitement.

---

## 🔧 Comment ça fonctionne - Étape par étape

### ÉTAPE 1 : Création du Meeting

**Fichier :** `src/Controller/MeetingController.php`

```php
public function create(
    Request $request, 
    EntityManagerInterface $em, 
    ProjectRepository $projectRepository,
    MeetingNotificationService $notificationService,
    JitsiMeetingService $jitsiMeetingService  // ← Injection du service
): Response
{
    if ($request->isMethod('POST')) {
        // ... validation du formulaire ...
        
        // Créer le meeting
        $meeting = new Meeting();
        $meeting->setProject($project);
        $meeting->setMeetingType($meetingType);
        $meeting->setScheduledDate($dateObj);
        $meeting->setDuration($durationInt);
        $meeting->setLocation($location);
        $meeting->setStatus(MeetingStatus::PENDING);
        
        $em->persist($meeting);
        $em->flush();
        
        // ✅ GÉNÉRATION AUTOMATIQUE DU LIEN JITSI
        if ($meeting->isOnline()) {
            try {
                $meetLink = $jitsiMeetingService->generateMeetLink($meeting);
                $meeting->setMeetingLink($meetLink);
                $em->flush();
                
                $this->addFlash('success', '🎥 Meeting created with Jitsi Meet link!');
            } catch (\Exception $e) {
                $this->addFlash('warning', 'Meeting created but video link generation failed');
            }
        }
        
        return $this->redirectToRoute('meeting_show', ['id' => $meeting->getId()]);
    }
}
```

---

### ÉTAPE 2 : Génération du Lien Jitsi

**Fichier :** `src/Service/JitsiMeetingService.php`

```php
public function generateMeetLink(Meeting $meeting): string
{
    // 1️⃣ Récupérer le titre du projet
    $projectTitle = $meeting->getProject()?->getTitle() ?? 'Meeting';
    // Exemple: "Gestion des Stages PFE"
    
    // 2️⃣ Nettoyer le titre (sanitize)
    $projectTitle = $this->sanitizeRoomName($projectTitle);
    // Résultat: "gestion-des-stages-pfe"
    
    // 3️⃣ Récupérer l'ID du meeting
    $meetingId = $meeting->getId();
    // Exemple: 42
    
    // 4️⃣ Générer une chaîne aléatoire (8 caractères)
    $randomString = bin2hex(random_bytes(4));
    // Exemple: "a3f7b2c9"
    
    // 5️⃣ Créer le nom de la salle
    $roomName = sprintf('%s-%d-%s', $projectTitle, $meetingId, $randomString);
    // Résultat: "gestion-des-stages-pfe-42-a3f7b2c9"
    
    // 6️⃣ Générer le lien Jitsi Meet
    $meetLink = 'https://meet.jit.si/' . $roomName;
    // Résultat final: "https://meet.jit.si/gestion-des-stages-pfe-42-a3f7b2c9"
    
    return $meetLink;
}
```

**Fonction de nettoyage :**

```php
private function sanitizeRoomName(string $name): string
{
    // 1. Convertir en minuscules
    $name = strtolower($name);
    // "Gestion des Stages PFE" → "gestion des stages pfe"
    
    // 2. Remplacer espaces et caractères spéciaux par des tirets
    $name = preg_replace('/[^a-z0-9]+/', '-', $name);
    // "gestion des stages pfe" → "gestion-des-stages-pfe"
    
    // 3. Supprimer les tirets en début et fin
    $name = trim($name, '-');
    
    // 4. Limiter à 30 caractères
    $name = substr($name, 0, 30);
    
    // 5. Valeur par défaut si vide
    return $name ?: 'meeting';
}
```

---

### ÉTAPE 3 : Affichage dans le Template

**Fichier :** `templates/meeting/show.html.twig`

```twig
<!-- Vérifier si le meeting est en ligne ET a un lien -->
{% if meeting.isOnline() and meeting.hasOnlineLink() %}

<div class="online-meeting-card">
    <div class="card-header">
        <h4>🎥 Online Meeting</h4>
        <p>Join via Jitsi Meet (Free & Secure)</p>
    </div>
    
    <div class="card-actions">
        <!-- Bouton pour rejoindre -->
        <a href="{{ meeting.meetingLink }}" 
           target="_blank" 
           class="btn-join">
            🎥 Join Meeting
        </a>
        
        <!-- Bouton pour copier le lien -->
        <button onclick="copyMeetLink()" class="btn-copy">
            📋 Copy Link
        </button>
    </div>
    
    <!-- Afficher le lien -->
    <div class="meeting-link">
        <code>{{ meeting.meetingLink }}</code>
    </div>
</div>

<script>
function copyMeetLink() {
    const meetLink = '{{ meeting.meetingLink|e('js') }}';
    navigator.clipboard.writeText(meetLink).then(() => {
        alert('Link copied to clipboard!');
    });
}
</script>

{% endif %}
```

---

### ÉTAPE 4 : Envoi par Email

**Fichier :** `templates/emails/meeting_invitation.html.twig`

```twig
{% if meeting.isOnline() and meeting.hasOnlineLink() %}
<div class="online-meeting-section">
    <h3>🎥 Join Online</h3>
    <p>This meeting will be held online via Jitsi Meet.</p>
    
    <a href="{{ meeting.meetingLink }}" 
       class="btn-join-online">
        Join Meeting
    </a>
    
    <p class="meeting-link">
        Or copy this link: <br>
        <code>{{ meeting.meetingLink }}</code>
    </p>
</div>
{% endif %}
```

---

## 🔄 Flux Complet

```
1. Utilisateur crée un meeting
   ↓
2. Sélectionne "Online Meeting"
   ↓
3. Remplit le formulaire (date, durée, participants)
   ↓
4. Soumet le formulaire
   ↓
5. MeetingController::create()
   - Crée l'entité Meeting
   - Sauvegarde en base de données
   ↓
6. Vérifie si meeting.isOnline() == true
   ↓
7. JitsiMeetingService::generateMeetLink()
   - Récupère le titre du projet
   - Nettoie le titre
   - Ajoute l'ID du meeting
   - Ajoute une chaîne aléatoire
   - Génère le lien Jitsi
   ↓
8. Sauvegarde le lien dans meeting.meetingLink
   ↓
9. Envoie les emails d'invitation avec le lien
   ↓
10. Affiche le meeting avec le bouton "Join Meeting"
```

---

## 📊 Exemple Concret

### Input (Création du meeting)
```
Project: "Gestion des Stages PFE"
Meeting Type: Online
Date: 2026-03-15 10:00
Duration: 60 minutes
```

### Processing (Génération du lien)
```php
// 1. Titre du projet
$projectTitle = "Gestion des Stages PFE";

// 2. Nettoyage
$projectTitle = "gestion-des-stages-pfe";

// 3. ID du meeting
$meetingId = 42;

// 4. Chaîne aléatoire
$randomString = "a3f7b2c9";

// 5. Nom de la salle
$roomName = "gestion-des-stages-pfe-42-a3f7b2c9";

// 6. Lien final
$meetLink = "https://meet.jit.si/gestion-des-stages-pfe-42-a3f7b2c9";
```

### Output (Résultat)
```
Meeting créé avec succès !
Lien Jitsi Meet: https://meet.jit.si/gestion-des-stages-pfe-42-a3f7b2c9

Email envoyé aux participants avec le lien
```

---

## 🎨 Interface Utilisateur

### Page du Meeting

```
┌─────────────────────────────────────────────┐
│  🎥 Online Meeting                          │
│  Join via Jitsi Meet (Free & Secure)       │
│                                             │
│  [🎥 Join Meeting]  [📋 Copy Link]         │
│                                             │
│  https://meet.jit.si/gestion-des-stages... │
└─────────────────────────────────────────────┘
```

### Email d'Invitation

```
┌─────────────────────────────────────────────┐
│  You're invited to a meeting!               │
│                                             │
│  📅 Date: March 15, 2026 at 10:00 AM       │
│  ⏱️ Duration: 60 minutes                    │
│                                             │
│  🎥 Join Online                             │
│  This meeting will be held online via       │
│  Jitsi Meet.                                │
│                                             │
│  [Join Meeting]                             │
│                                             │
│  Or copy this link:                         │
│  https://meet.jit.si/gestion-des-stages...  │
└─────────────────────────────────────────────┘
```

---

## 🔐 Sécurité

### Pourquoi le lien est unique et sécurisé ?

1. **Nom du projet** : Identifie le contexte
2. **ID du meeting** : Unique en base de données
3. **Chaîne aléatoire** : 8 caractères aléatoires (4 milliards de combinaisons)

**Résultat :** Impossible de deviner le lien !

**Exemple :**
```
https://meet.jit.si/gestion-des-stages-pfe-42-a3f7b2c9
                    └─────────┬─────────┘ └┬┘ └───┬───┘
                         Projet          ID   Aléatoire
```

---

## 💡 Pourquoi Jitsi et pas Google Meet ?

| Critère | Jitsi Meet | Google Meet |
|---------|------------|-------------|
| **Prix** | ✅ Gratuit | ❌ Payant (Google Workspace) |
| **Configuration** | ✅ Aucune | ❌ OAuth complexe |
| **Clé API** | ✅ Pas besoin | ❌ Nécessaire |
| **Limites** | ✅ Illimité | ⚠️ Quotas |
| **Installation** | ✅ Aucune | ❌ Google API Client |
| **Temps de setup** | ✅ 5 minutes | ❌ 2 heures |
| **Qualité** | ⭐⭐⭐⭐ | ⭐⭐⭐⭐⭐ |
| **Sécurité** | ✅ Chiffrement E2E | ✅ Chiffrement E2E |

**Verdict :** Jitsi est parfait pour un projet étudiant/startup ! 🎉

---

## 📁 Fichiers du Système

### Services (1 fichier)
1. ✅ `src/Service/JitsiMeetingService.php` (utilisé)

### Controller (1 fichier)
1. ✅ `src/Controller/JitsiLinkController.php` (API pour générer des liens)

### Configuration (1 fichier)
1. ✅ `config/services.yaml` (configuration JitsiMeetingService)

### Fichiers supprimés
- ❌ `src/Service/OnlineMeetingService.php` (Google Meet - supprimé)
- ❌ `CONFIGURATION_SERVICES_GOOGLE_MEET.yaml` (supprimé)

---

## 🚀 Utilisation

### Pour l'utilisateur

1. Créer un meeting
2. Cocher "Online Meeting"
3. Remplir le formulaire
4. Cliquer sur "Create"
5. ✅ Lien Jitsi généré automatiquement !

### Pour le développeur

```php
// Injecter le service
public function __construct(
    private JitsiMeetingService $jitsiMeetingService
) {}

// Générer un lien
if ($meeting->isOnline()) {
    $meetLink = $this->jitsiMeetingService->generateMeetLink($meeting);
    $meeting->setMeetingLink($meetLink);
    $em->flush();
}
```

---

**Date :** Février 2026  
**Auteur :** Smart PFE Team  
**Système utilisé :** Jitsi Meet (GRATUIT)
