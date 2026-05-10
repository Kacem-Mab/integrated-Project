<?php

require_once 'vendor/autoload.php';

use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mime\Email;

// Configuration Gmail
$dsn = 'gmail+smtp://Smart_pfe.ranime@gmail.com:rtcvwbppnbiqnywp@default';

try {
    $transport = Transport::fromDsn($dsn);
    $mailer = new Mailer($transport);

    $email = (new Email())
        ->from('Smart_pfe.ranime@gmail.com')
        ->to('ranimouihibi@gmail.com')
        ->subject('Test Email - Smart PFE')
        ->text('Ceci est un test d\'email direct depuis Smart PFE.')
        ->html('<p>Ceci est un <strong>test d\'email direct</strong> depuis Smart PFE.</p>');

    $mailer->send($email);
    echo "✅ Email envoyé avec succès!\n";
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}