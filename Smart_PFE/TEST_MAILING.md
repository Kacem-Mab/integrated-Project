# 📧 TEST DU SYSTÈME DE MAILING

## ✅ CORRECTION APPLIQUÉE

**Problème**: Le format de `MAILER_DSN` était incorrect
```env
# ❌ AVANT (incorrect):
MAILER_DSN=gmail://knanimalek18:ebdojcvlcpkcuucf@default

# ✅ APRÈS (correct):
MAILER_DSN=gmail+smtp://knanimalek18@gmail.com:ebdojcvlcpkcuucf@default
```

**Différences**:
1. Ajout de `+smtp` après `gmail`
2. Ajout de `@gmail.com` après le nom d'utilisateur

## 🧪 COMMENT TESTER

### Test 1: Créer un nouveau projet
1. **Aller sur**: `http://127.0.0.1:8000/projects/new`
2. **Remplir le formulaire**:
   - Title: "Test Email Project"
   - Description: "Testing email notifications"
   - Type: PFE
   - Supervisor: Choisir un superviseur avec un email valide
3. **Soumettre** le formulaire
4. **Vérifier**:
   - ✅ Le projet est créé
   - ✅ Un email est envoyé au superviseur
   - ✅ Un email est envoyé à l'étudiant (owner)

### Test 2: Changer le statut d'un projet
1. **Aller sur**: `http://127.0.0.1:8000/projects/12/edit`
2. **Changer le statut**: Par exemple de "In Progress" à "Completed"
3. **Sauvegarder**
4. **Vérifier**:
   - ✅ Un email est envoyé à l'étudiant (owner) avec l'ancien et le nouveau statut

## 📬 EMAILS ENVOYÉS

### Email 1: Nouveau projet créé (au superviseur)
**Sujet**: `New Project Created: [Titre du projet]`
**Contenu**:
- Nom du superviseur
- Titre du projet
- Type de projet
- Statut
- Nom de l'étudiant
- Date de création
- Bouton "View Project"

### Email 2: Nouveau projet créé (à l'étudiant)
**Sujet**: `Your Project Has Been Created: [Titre du projet]`
**Contenu**:
- Nom de l'étudiant
- Titre du projet
- Type de projet
- Statut
- Nom du superviseur
- Bouton "View Your Project"

### Email 3: Statut du projet changé
**Sujet**: `Project Status Updated: [Titre du projet]`
**Contenu**:
- Nom de l'étudiant
- Titre du projet
- Ancien statut (en rouge)
- Nouveau statut (en vert)
- Bouton "View Project"

## 🔍 VÉRIFIER LES LOGS

Si les emails ne sont pas envoyés, vérifier les logs:

```bash
# Voir les logs en temps réel
tail -f var/log/dev.log

# Chercher les erreurs d'email
grep -i "email" var/log/dev.log
grep -i "mailer" var/log/dev.log
```

## ⚠️ PROBLÈMES POSSIBLES

### Problème 1: "Authentication failed"
**Cause**: Le mot de passe d'application Gmail est incorrect ou expiré
**Solution**:
1. Aller sur: https://myaccount.google.com/apppasswords
2. Générer un nouveau mot de passe d'application
3. Remplacer `ebdojcvlcpkcuucf` dans `.env` par le nouveau mot de passe
4. Vider le cache: `php bin/console cache:clear`

### Problème 2: "Connection timeout"
**Cause**: Le port SMTP est bloqué par le firewall
**Solution**:
- Vérifier que le port 587 (SMTP) est ouvert
- Essayer avec le port 465 (SSL):
  ```env
  MAILER_DSN=gmail+smtp://knanimalek18@gmail.com:ebdojcvlcpkcuucf@default?encryption=ssl&auth_mode=login&port=465
  ```

### Problème 3: "Email sending failed" dans les logs
**Cause**: Erreur dans le code EmailService
**Solution**:
- Vérifier que le projet a un owner et un supervisor avec des emails valides
- Vérifier les logs: `tail -f var/log/dev.log`

### Problème 4: Les emails ne sont pas reçus
**Cause**: Les emails sont dans le dossier spam
**Solution**:
- Vérifier le dossier spam de Gmail
- Marquer les emails comme "Non spam"

## 🔧 CONFIGURATION ACTUELLE

```env
# Ton email (ne pas toucher les autres pour tes collègues)
MAILER_DSN=gmail+smtp://knanimalek18@gmail.com:ebdojcvlcpkcuucf@default

# Email de l'expéditeur (dans EmailService.php)
FROM: knanimalek18@gmail.com
```

## 📝 OÙ LES EMAILS SONT ENVOYÉS

### Lors de la création d'un projet:
1. **Au superviseur**: `$project->getSupervisor()->getEmail()`
2. **À l'étudiant**: `$project->getOwner()->getEmail()`

### Lors du changement de statut:
1. **À l'étudiant**: `$project->getOwner()->getEmail()`

## ✅ CHECKLIST DE VÉRIFICATION

- [ ] Le format de `MAILER_DSN` est correct (`gmail+smtp://...`)
- [ ] Le cache a été vidé (`php bin/console cache:clear`)
- [ ] Le serveur est redémarré
- [ ] Le projet a un owner avec un email valide
- [ ] Le projet a un supervisor avec un email valide
- [ ] Les logs ne montrent pas d'erreur
- [ ] Les emails sont reçus (vérifier spam aussi)

## 🎯 TEST RAPIDE (30 secondes)

```bash
# 1. Vider le cache
php bin/console cache:clear

# 2. Créer un projet de test via l'interface web
# Aller sur: http://127.0.0.1:8000/projects/new

# 3. Vérifier les logs
tail -f var/log/dev.log | grep -i email
```

## 📧 EMAILS DE TEST

Pour tester rapidement, utilise ces emails:
- **Superviseur**: Un email valide d'un superviseur dans ta base de données
- **Étudiant**: Ton email `knanimalek18@gmail.com`

Comme ça tu recevras les emails directement! 🎉

---

**Note**: Si ça ne marche toujours pas après ces corrections, vérifie que:
1. La 2FA est activée sur ton compte Gmail
2. Le mot de passe d'application est valide
3. Gmail n'a pas bloqué l'accès (vérifier les alertes de sécurité Gmail)
