# 📧 Configuration Email - Guide Rapide

## 🎯 3 Options pour Tester les Emails

### ✅ Option 1: MailHog (RECOMMANDÉ - 5 minutes)

**Avantages:**
- Très simple ✅
- Pas besoin de compte Gmail ✅
- Interface web pour voir les emails ✅
- Parfait pour développement ✅

**Installation:**
1. Télécharge MailHog: https://github.com/mailhog/MailHog/releases/latest
2. Télécharge `MailHog_windows_amd64.exe`
3. Renomme en `MailHog.exe`
4. Double-clique pour lancer

**Configuration dans .env:**
```env
MAILER_DSN=smtp://localhost:1025
```

**Utilisation:**
1. Lance `MailHog.exe`
2. Ouvre http://localhost:8025 dans ton navigateur
3. Crée un projet dans ton app
4. Vérifie les emails dans MailHog !

---

### Option 2: Gmail (15 minutes)

**Avantages:**
- Emails réels envoyés ✅
- Gratuit ✅

**Inconvénients:**
- Configuration plus complexe ⚠️
- Nécessite App Password ⚠️

**Configuration:**

1. **Activer 2FA sur Gmail:**
   - Va sur https://myaccount.google.com/security
   - Active "2-Step Verification"

2. **Créer App Password:**
   - Va sur https://myaccount.google.com/apppasswords
   - Sélectionne "Mail" et "Windows Computer"
   - Copie le mot de passe (16 caractères)

3. **Configurer .env:**
```env
MAILER_DSN=gmail+smtp://ton-email@gmail.com:xxxx-xxxx-xxxx-xxxx@default
```
(Remplace les x par ton App Password)

---

### Option 3: Mailtrap (Alternative gratuite)

**Avantages:**
- Interface web professionnelle ✅
- Gratuit ✅
- Pas besoin de Gmail ✅

**Configuration:**

1. Crée un compte sur https://mailtrap.io (gratuit)
2. Va dans "Email Testing" > "Inboxes"
3. Copie les credentials SMTP
4. Configure .env:

```env
MAILER_DSN=smtp://username:password@smtp.mailtrap.io:2525
```

---

## 🚀 SOLUTION RAPIDE (Recommandée)

**Pour tester MAINTENANT sans configuration:**

Change temporairement dans `.env`:
```env
MAILER_DSN=smtp://localhost:1025
```

Puis lance MailHog:
```bash
# Télécharge et lance MailHog.exe
# Ouvre http://localhost:8025
```

---

## 🔍 Vérifier que ça Marche

### Test 1: Vérifier la configuration
```bash
php bin/console debug:config framework mailer
```

### Test 2: Créer un projet
1. Connecte-toi à ton app
2. Crée un nouveau projet
3. Vérifie:
   - **MailHog:** http://localhost:8025
   - **Gmail:** Ta boîte de réception
   - **Mailtrap:** Dashboard Mailtrap

### Test 3: Vérifier les logs
Si aucun email n'apparaît, vérifie:
```bash
# Logs Symfony
tail -f var/log/dev.log
```

---

## ⚠️ Problèmes Courants

### Problème 1: "Connection refused"
**Solution:** Lance MailHog.exe d'abord

### Problème 2: "Authentication failed" (Gmail)
**Solution:** 
- Vérifie que 2FA est activé
- Utilise App Password, pas ton mot de passe Gmail
- Pas d'espaces dans le mot de passe

### Problème 3: Emails pas reçus
**Solution:**
- Vérifie les spams
- Vérifie que MAILER_DSN n'est pas `null://null`
- Redémarre le serveur Symfony

---

## 💡 MA RECOMMANDATION

**Pour développement:**
```env
MAILER_DSN=smtp://localhost:1025
```
+ Lance MailHog.exe

**Pour production:**
```env
MAILER_DSN=gmail+smtp://...
```
Ou utilise un service professionnel (SendGrid, Mailgun)

---

## 🎯 PROCHAINE ÉTAPE

1. Choisis une option (je recommande MailHog)
2. Configure .env
3. Redémarre le serveur Symfony
4. Teste en créant un projet
5. Vérifie les emails !

**Quelle option veux-tu utiliser ?**
