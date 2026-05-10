# 🎥 Solution Simple - Lien de Visioconférence Manuel

## ✅ Solution Gratuite et Simple

Au lieu d'utiliser l'API Google Meet (payante), on permet à l'utilisateur de **saisir manuellement** le lien de visioconférence.

### Avantages

- ✅ **100% Gratuit** - Aucune API payante
- ✅ **Flexible** - Fonctionne avec Google Meet, Zoom, Teams, Jitsi, Discord, etc.
- ✅ **Simple** - Pas de configuration complexe
- ✅ **Rapide** - Implémentation en 5 minutes

---

## 🔧 Modifications à Faire

### 1. Modifier le Template de Création

**Fichier:** `templates/meeting/create.html.twig`

Ajouter un champ pour le lien de visioconférence (après le champ Location):

```twig
<!-- Meeting Link (pour les réunions ONLINE) -->
<div class="form-group" id="meeting-link-group" style="display: none;">
    <label for="meeting_link">
        🎥 Meeting Link (Optional)
        <small class="text-muted">Google Meet, Zoom, Teams, Jitsi, etc.</small>
    </label>
    <input type="url" 
           class="form-control" 
           id="meeting_link" 
           name="meeting_link"
           placeholder="https://meet.google.com/abc-defg-hij"
           {% if errors.meetingLink is defined %}class="form-control is-invalid"{% endif %}>
    {% if errors.meetingLink is defined %}
        <div class="invalid-feedback">{{ errors.meetingLink }}</div>
    {% endif %}
    <small class="form-text text-muted">
        Exemples:
        <ul style="margin-top: 5px; padding-left: 20px;">
            <li>Google Meet: https://meet.google.com/xxx-xxxx-xxx</li>
            <li>Zoom: https://zoom.us/j/123456789</li>
            <li>Teams: https://teams.microsoft.com/l/meetup-join/...</li>
            <li>Jitsi: https://meet.jit.si/YourRoomName</li>
        </ul>
    </small>
</div>

<script>
// Afficher/masquer le champ meeting_link selon le type
document.getElementById('meeting_type').addEventListener('change', function() {
    const meetingLinkGroup = document.getElementById('meeting-link-group');
    if (this.value === 'online') {
        meetingLinkGroup.style.display = 'block';
    } else {
        meetingLinkGroup.style.display = 'none';
        document.getElementById('meeting_link').value = '';
    }
});

// Vérifier au chargement de la page
if (document.getElementById('meeting_type').value === 'online') {
    document.getElementById('meeting-link-group').style.display = 'block';
}
</script>
```

### 2. Modifier le Controller

**Fichier:** `src/Controller/MeetingController.php`

Dans la méthode `create()`, ajouter:

```php
// Récupérer le meeting link
$meetingLink = $request->request->get('meeting_link');

// Validation du meeting link (optionnel, uniquement pour ONLINE)
if ($meetingType ==