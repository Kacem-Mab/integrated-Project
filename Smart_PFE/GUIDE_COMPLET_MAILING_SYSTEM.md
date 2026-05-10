# 📧 Guide Complet du Système de Mailing - Smart PFE

## Table des Matières
1. [Installation et Configuration](#1-installation-et-configuration)
2. [Configuration Gmail](#2-configuration-gmail)
3. [Service EmailNotificationService](#3-service-emailnotificationservice)
4. [Templates d'Emails](#4-templates-demails)
5. [Intégration dans les Controllers](#5-intégration-dans-les-controllers)
6. [Types d'Emails Implémentés](#6-types-demails-implémentés)
7. [Tests et Débogage](#7-tests-et-débogage)

---

## 1. Installation et Configuration

### Étape 1.1: Installation du Mailer Symfony

```bash
composer require symfony/mailer
composer require symfony/google-mailer
```

**Packages installés:**
- `symfony/mailer` - Composant principal pour l'envoi d'emails
- `symfony/google-mailer` - Transport Gmail pour Symfony Mailer

### Étape 1.2: Configuration dans `.env`

Ajout des variables d'environnement dans le fichier `.env`:

```env
###> symfony/mailer ###
MAILER_DSN=gmail+smtp://ranimouihibi@gmail.com:app_password@default
###< symfony/mailer ###

# Email Configuration
MAILER_FROM_EMAIL=ranimouihibi@gmail.com
MAILER_FROM_NAME="Smart PFE Platform"
```

**Explication:**
- `MAILER_DSN` - Data Source Name pour la connexion Gmail
- Format: `gmail+smtp://email:app_password@default`
- `MAILER_FROM_EMAIL` - Email expéditeur par défaut
- `MAILER_FROM_NAME` - Nom affiché comme expéditeur

### Étape 1.3: Configuration dans `config/packages/mailer.yaml`

```yaml
framework:
    mailer:
        dsn: '%env(MAILER_DSN)%'
        envelope:
            sender: '%env(MAILER_FROM_EMAIL)%'
```

---

## 2. Configuration Gmail

### Étape 2.1: Activer la Validation en 2 Étapes

1. Aller sur https://myaccount.google.com/security
2. Activer "Validation en 2 étapes"
3. Suivre les instructions de Google

### Étape 2.2: Générer un Mot de Passe d'Application

1. Aller sur https://myaccount.google.com/apppasswords
2. Sélectionner "Autre (nom personnalisé)"
3. Entrer "Smart PFE Symfony"
4. Copier le mot de passe généré (16 caractères)
5. Remplacer `app_password` dans le `.env` par ce mot de passe

**Format du mot de passe:**
```
abcd efgh ijkl mnop
```

**Dans le .env (sans espaces):**
```env
MAILER_DSN=gmail+smtp://ranimouihibi@gmail.com:abcdefghijklmnop@default
```

---

## 3. Service EmailNotificationService

### Étape 3.1: Création du Service

**Fichier:** `src/Service/EmailNotificationService.php`

```php
<?php

namespace App\Service;

use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Psr\Log\LoggerInterface;

class EmailNotificationService
{
    public function __construct(
        private MailerInterface $mailer,
        private LoggerInterface $logger,
        private string $fromEmail,
        private string $fromName
    ) {
    }

    /**
     * Envoie un email avec template Twig
     */
    public function sendTemplatedEmail(
        string $to,
        string $subject,
        string $template,
        array $context = []
    ): bool {
        try {
            $email = (new TemplatedEmail())
                ->from($this->fromEmail)
                ->to($to)
                ->subject($subject)
                ->htmlTemplate($template)
                ->context($context);

            $this->mailer->send($email);
            
            $this->logger->info('Email sent successfully', [
                'to' => $to,
                'subject' => $subject
            ]);

            return true;
        } catch (\Exception $e) {
            $this->logger->error('Failed to send email', [
                'to' => $to,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
}
```

### Étape 3.2: Configuration du Service dans `config/services.yaml`

```yaml
services:
    App\Service\EmailNotificationService:
        public: true
        arguments:
            $fromEmail: '%env(MAILER_FROM_EMAIL)%'
            $fromName: '%env(MAILER_FROM_NAME)%'
```

---

## 4. Templates d'Emails

### Étape 4.1: Template de Base

**Fichier:** `templates/emails/base.html.twig`

```twig
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background: linear-gradient(135deg, #a12c2f 0%, #f5a425 100%);
            color: white;
            padding: 30px;
            text-align: center;
            border-radius: 10px 10px 0 0;
        }
        .content {
            background: #f9f9f9;
            padding: 30px;
            border-radius: 0 0 10px 10px;
        }
        .button {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(135deg, #a12c2f, #f5a425);
            color: white;
            text-decoration: none;
            border-radius: 25px;
            margin: 20px 0;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            color: #999;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🎓 Smart PFE</h1>
        <p>{{ email_title|default('Notification') }}</p>
    </div>
    
    <div class="content">
        {% block content %}{% endblock %}
    </div>
    
    <div class="footer">
        <p>© 2026 Smart PFE Platform. All rights reserved.</p>
        <p>This is an automated email, please do not reply.</p>
    </div>
</body>
</html>
```

### Étape 4.2: Template Meeting Invitation

**Fichier:** `templates/emails/meeting_invitation.html.twig`

```twig
{% extends 'emails/base.html.twig' %}

{% set email_title = 'Meeting Invitation' %}

{% block content %}
    <h2>📅 You're Invited to a Meeting</h2>
    
    <p>Hello <strong>{{ recipient_name }}</strong>,</p>
    
    <p>You have been invited to a meeting for the project <strong>{{ project_name }}</strong>.</p>
    
    <div style="background: white; padding: 20px; border-radius: 10px; margin: 20px 0;">
        <h3 style="color: #a12c2f; margin-top: 0;">Meeting Details</h3>
        
        <p><strong>📋 Type:</strong> {{ meeting_type }}</p>
        <p><strong>📅 Date:</strong> {{ meeting_date|date('d/m/Y') }}</p>
        <p><strong>🕐 Time:</strong> {{ meeting_date|date('H:i') }}</p>
        <p><strong>⏱️ Duration:</strong> {{ duration }} minutes</p>
        <p><strong>📍 Location:</strong> {{ location }}</p>
        
        {% if description %}
        <p><strong>📝 Description:</strong></p>
        <p>{{ description }}</p>
        {% endif %}
        
        {% if online_link %}
        <p><strong>🔗 Online Link:</strong></p>
        <a href="{{ online_link }}" class="button">Join Online Meeting</a>
        {% endif %}
    </div>
    
    <p>Please make sure to attend on time.</p>
    
    <a href="{{ meeting_url }}" class="button">View Meeting Details</a>
{% endblock %}
```

### Étape 4.3: Template Meeting Update

**Fichier:** `templates/emails/meeting_update.html.twig`

```twig
{% extends 'emails/base.html.twig' %}

{% set email_title = 'Meeting Updated' %}

{% block content %}
    <h2>🔄 Meeting Has Been Updated</h2>
    
    <p>Hello <strong>{{ recipient_name }}</strong>,</p>
    
    <p>The meeting for project <strong>{{ project_name }}</strong> has been updated.</p>
    
    <div style="background: #fff3cd; padding: 15px; border-left: 4px solid #f5a425; margin: 20px 0;">
        <strong>⚠️ Important:</strong> Please check the new meeting details below.
    </div>
    
    <div style="background: white; padding: 20px; border-radius: 10px; margin: 20px 0;">
        <h3 style="color: #a12c2f; margin-top: 0;">Updated Meeting Details</h3>
        
        <p><strong>📋 Type:</strong> {{ meeting_type }}</p>
        <p><strong>📅 Date:</strong> {{ meeting_date|date('d/m/Y') }}</p>
        <p><strong>🕐 Time:</strong> {{ meeting_date|date('H:i') }}</p>
        <p><strong>⏱️ Duration:</strong> {{ duration }} minutes</p>
        <p><strong>📍 Location:</strong> {{ location }}</p>
        
        {% if description %}
        <p><strong>📝 Description:</strong></p>
        <p>{{ description }}</p>
        {% endif %}
    </div>
    
    <a href="{{ meeting_url }}" class="button">View Updated Meeting</a>
{% endblock %}
```

### Étape 4.4: Template Meeting Cancellation

**Fichier:** `templates/emails/meeting_cancellation.html.twig`

```twig
{% extends 'emails/base.html.twig' %}

{% set email_title = 'Meeting Cancelled' %}

{% block content %}
    <h2>❌ Meeting Has Been Cancelled</h2>
    
    <p>Hello <strong>{{ recipient_name }}</strong>,</p>
    
    <div style="background: #f8d7da; padding: 15px; border-left: 4px solid #a12c2f; margin: 20px 0;">
        <strong>⚠️ Cancellation Notice:</strong> The following meeting has been cancelled.
    </div>
    
    <div style="background: white; padding: 20px; border-radius: 10px; margin: 20px 0;">
        <h3 style="color: #a12c2f; margin-top: 0;">Cancelled Meeting Details</h3>
        
        <p><strong>📋 Project:</strong> {{ project_name }}</p>
        <p><strong>📋 Type:</strong> {{ meeting_type }}</p>
        <p><strong>📅 Was scheduled for:</strong> {{ meeting_date|date('d/m/Y H:i') }}</p>
        <p><strong>📍 Location:</strong> {{ location }}</p>
    </div>
    
    {% if reason %}
    <div style="background: #f9f9f9; padding: 15px; border-radius: 5px; margin: 20px 0;">
        <p><strong>Reason:</strong></p>
        <p>{{ reason }}</p>
    </div>
    {% endif %}
    
    <p>You will be notified if a new meeting is scheduled.</p>
{% endblock %}
```

---

## 5. Intégration dans les Controllers

### Étape 5.1: Injection du Service dans MeetingController

**Fichier:** `src/Controller/MeetingController.php`

```php
use App\Service\EmailNotificationService;

class MeetingController extends AbstractController
{
    public function __construct(
        private EmailNotificationService $emailService
    ) {
    }
    
    #[Route('/meetings/new', name: 'meeting_create', methods: ['POST'])]
    public function create(Request $request): Response
    {
        // ... création du meeting ...
        
        // Envoyer les invitations par email
        $this->sendMeetingInvitations($meeting);
        
        return $this->redirectToRoute('meeting_show', ['id' => $meeting->getId()]);
    }
    
    private function sendMeetingInvitations(Meeting $meeting): void
    {
        $project = $meeting->getProject();
        $members = $project->getMembers();
        
        foreach ($members as $member) {
            $user = $member->getUser();
            
            $this->emailService->sendTemplatedEmail(
                $user->getEmail(),
                'Meeting Invitation - ' . $project->getTitle(),
                'emails/meeting_invitation.html.twig',
                [
                    'recipient_name' => $user->getFullName(),
                    'project_name' => $project->getTitle(),
                    'meeting_type' => $meeting->getMeetingType()->value,
                    'meeting_date' => $meeting->getScheduledDate(),
                    'duration' => $meeting->getDuration(),
                    'location' => $meeting->getLocation(),
                    'description' => $meeting->getDescription(),
                    'online_link' => $meeting->getOnlineLink(),
                    'meeting_url' => $this->generateUrl('meeting_show', 
                        ['id' => $meeting->getId()], 
                        UrlGeneratorInterface::ABSOLUTE_URL
                    )
                ]
            );
        }
    }
}
```

---

## 6. Types d'Emails Implémentés

### 6.1: Emails de Meetings

| Type | Template | Déclencheur |
|------|----------|-------------|
| **Invitation** | `meeting_invitation.html.twig` | Création d'un meeting |
| **Mise à jour** | `meeting_update.html.twig` | Modification d'un meeting |
| **Annulation** | `meeting_cancellation.html.twig` | Suppression d'un meeting |

### 6.2: Emails de Candidatures

| Type | Template | Déclencheur |
|------|----------|-------------|
| **Confirmation** | `candidature/confirmation.html.twig` | Soumission candidature |
| **Changement statut** | `candidature/status_change.html.twig` | Acceptation/Refus |

### 6.3: Emails d'Offres

| Type | Template | Déclencheur |
|------|----------|-------------|
| **Nouvelle offre** | `student/new_offer.html.twig` | Publication offre |
| **Nouvelle candidature** | `establishment/new_application.html.twig` | Candidature reçue |

---

## 7. Tests et Débogage

### Étape 7.1: Test Manuel

Créer un fichier `test_email_system.bat`:

```batch
@echo off
echo Testing Email System...
php bin/console debug:container EmailNotificationService
php bin/console cache:clear
echo Done!
pause
```

### Étape 7.2: Vérifier les Logs

Les logs d'emails sont dans `var/log/dev.log`:

```
[2026-02-22 15:30:45] app.INFO: Email sent successfully {"to":"student@example.com","subject":"Meeting Invitation"}
```

### Étape 7.3: Commandes de Débogage

```bash
# Vérifier la configuration du mailer
php bin/console debug:config framework mailer

# Tester l'envoi d'un email
php bin/console mailer:test ranimouihibi@gmail.com

# Voir les services disponibles
php bin/console debug:container mailer
```

---

## 8. Résumé des Fichiers Créés/Modifiés

### Configuration
- ✅ `.env` - Variables d'environnement
- ✅ `config/packages/mailer.yaml` - Configuration Mailer
- ✅ `config/services.yaml` - Service EmailNotificationService

### Services
- ✅ `src/Service/EmailNotificationService.php` - Service principal

### Templates
- ✅ `templates/emails/base.html.twig` - Template de base
- ✅ `templates/emails/meeting_invitation.html.twig`
- ✅ `templates/emails/meeting_update.html.twig`
- ✅ `templates/emails/meeting_cancellation.html.twig`
- ✅ `templates/emails/candidature/confirmation.html.twig`
- ✅ `templates/emails/candidature/status_change.html.twig`
- ✅ `templates/emails/student/new_offer.html.twig`
- ✅ `templates/emails/establishment/new_application.html.twig`

### Controllers
- ✅ `src/Controller/MeetingController.php` - Intégration emails meetings
- ✅ `src/Controller/CandidatureController.php` - Intégration emails candidatures
- ✅ `src/Controller/ProjectOfferController.php` - Intégration emails offres

---

## 9. Sécurité et Bonnes Pratiques

### 9.1: Ne JAMAIS Commiter les Mots de Passe

```gitignore
.env
.env.local
.env.*.local
```

### 9.2: Utiliser des Variables d'Environnement

```env
# ✅ BON
MAILER_DSN=gmail+smtp://email:password@default

# ❌ MAUVAIS (hardcodé dans le code)
$mailer->send('email', 'hardcoded_password');
```

### 9.3: Gestion des Erreurs

```php
try {
    $this->emailService->sendTemplatedEmail(...);
} catch (\Exception $e) {
    $this->logger->error('Email failed', ['error' => $e->getMessage()]);
    // Ne pas bloquer l'application si l'email échoue
}
```

---

## 10. Dépannage

### Problème: "Failed to authenticate on SMTP server"

**Solution:**
1. Vérifier que la validation en 2 étapes est activée
2. Générer un nouveau mot de passe d'application
3. Vérifier qu'il n'y a pas d'espaces dans le mot de passe

### Problème: "Connection could not be established"

**Solution:**
1. Vérifier la connexion Internet
2. Vérifier que Gmail n'est pas bloqué par un firewall
3. Essayer avec un autre compte Gmail

### Problème: Emails non reçus

**Solution:**
1. Vérifier le dossier spam
2. Vérifier les logs: `var/log/dev.log`
3. Tester avec `php bin/console mailer:test`

---

## Conclusion

Le système de mailing est maintenant complètement fonctionnel avec:
- ✅ Configuration Gmail sécurisée
- ✅ Service EmailNotificationService réutilisable
- ✅ Templates HTML professionnels
- ✅ Intégration dans tous les controllers
- ✅ Gestion des erreurs et logs
- ✅ 8 types d'emails différents

**Auteur:** Smart PFE Team  
**Date:** Février 2026
