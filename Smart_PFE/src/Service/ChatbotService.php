<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\ProjectOfferRepository;
use App\Repository\CandidatureRepository;

class ChatbotService
{
    private array $faqDatabase;

    public function __construct(
        private ProjectOfferRepository $offerRepository,
        private CandidatureRepository $candidatureRepository,
    ) {
        $this->initializeFAQ();
    }

    private function initializeFAQ(): void
    {
        $this->faqDatabase = [
            // Questions sur les offres
            'comment créer une offre' => [
                'keywords' => ['créer', 'ajouter', 'nouvelle', 'offre', 'publier'],
                'response' => "Pour créer une offre:\n1. Allez dans 'Offers & Applications'\n2. Cliquez sur '+ New Offer'\n3. Remplissez le titre, description, compétences requises\n4. Définissez la durée et le type de PFE\n5. Cliquez sur 'Create Offer'\n\nVotre offre sera visible aux étudiants immédiatement! 🎯",
                'role' => 'establishment'
            ],
            'comment postuler' => [
                'keywords' => ['postuler', 'candidater', 'appliquer', 'application'],
                'response' => "Pour postuler à une offre:\n1. Parcourez les offres disponibles\n2. Cliquez sur une offre qui vous intéresse\n3. Lisez attentivement les détails\n4. Cliquez sur 'Apply Now'\n5. Téléchargez votre CV\n6. Rédigez une lettre de motivation\n7. Ajoutez votre portfolio (optionnel)\n8. Soumettez votre candidature\n\nBonne chance! 🍀",
                'role' => 'student'
            ],
            'score ai matching' => [
                'keywords' => ['score', 'ai', 'matching', 'pourcentage', 'algorithme'],
                'response' => "Le score AI Matching analyse:\n\n✓ Vos compétences vs compétences requises\n✓ Votre expérience pertinente\n✓ Votre formation académique\n✓ Mots-clés dans votre profil\n\nScore > 70% = Excellent match\nScore 50-70% = Bon match\nScore < 50% = Match partiel\n\nAméliorez votre profil pour augmenter votre score! 📈",
                'role' => 'student'
            ],
            'statut candidature' => [
                'keywords' => ['statut', 'état', 'candidature', 'application', 'réponse'],
                'response' => "Les statuts possibles:\n\n🟡 Pending: En attente d'évaluation\n🟢 Accepted: Félicitations! Vous êtes accepté\n🔴 Rejected: Candidature refusée\n📅 Interview: Entretien programmé\n\nVous recevrez un email à chaque changement de statut.",
                'role' => 'student'
            ],
            'évaluer candidatures' => [
                'keywords' => ['évaluer', 'examiner', 'candidatures', 'review', 'décision'],
                'response' => "Pour évaluer une candidature:\n\n1. Consultez le score AI matching\n2. Lisez la lettre de motivation\n3. Téléchargez et examinez le CV\n4. Utilisez le comparateur pour comparer 2-3 candidats\n5. Ajoutez des notes privées\n6. Prenez votre décision (Accept/Reject)\n7. Programmez un entretien si nécessaire\n\nUtilisez les notes pour collaborer avec votre équipe! 📝",
                'role' => 'establishment'
            ],
            'comparateur' => [
                'keywords' => ['comparateur', 'comparer', 'comparison'],
                'response' => "Le comparateur vous permet de:\n\n✓ Sélectionner 2-3 candidatures\n✓ Voir côte à côte les profils\n✓ Comparer les scores AI\n✓ Analyser les compétences (matched/missing)\n✓ Comparer les expériences\n\nPour l'utiliser:\n1. Cochez les candidatures à comparer\n2. Cliquez sur 'Compare Selected'\n3. Analysez la vue comparative\n\nIdéal pour prendre une décision éclairée! 🔍",
                'role' => 'establishment'
            ],
            'notes commentaires' => [
                'keywords' => ['notes', 'commentaires', 'évaluation', 'rating'],
                'response' => "Le système de notes permet:\n\n✓ Ajouter des commentaires privés\n✓ Noter de 1 à 5 étoiles\n✓ Collaborer avec votre équipe\n✓ Historique des évaluations\n\nLes notes sont privées et visibles uniquement par votre établissement. Minimum 10 caractères requis. 📋",
                'role' => 'establishment'
            ],
            'améliorer profil' => [
                'keywords' => ['améliorer', 'profil', 'optimiser', 'compétences'],
                'response' => "Pour améliorer votre profil:\n\n✓ Complétez toutes les sections\n✓ Ajoutez vos compétences techniques\n✓ Détaillez vos expériences\n✓ Mentionnez vos formations\n✓ Ajoutez un portfolio/GitHub\n✓ Rédigez une bio claire\n✓ Téléchargez un CV à jour\n\nUn profil complet = meilleur score AI! 🚀",
                'role' => 'student'
            ],
            'lettre motivation' => [
                'keywords' => ['lettre', 'motivation', 'cover letter', 'rédiger'],
                'response' => "Conseils pour votre lettre de motivation:\n\n✓ Personnalisez pour chaque offre\n✓ Expliquez pourquoi cette offre vous intéresse\n✓ Mettez en avant vos compétences pertinentes\n✓ Montrez votre motivation\n✓ Soyez concis et professionnel\n✓ Relisez pour éviter les fautes\n\nLa lettre de motivation fait la différence! ✍️",
                'role' => 'student'
            ],
            'délai réponse' => [
                'keywords' => ['délai', 'combien de temps', 'attendre', 'réponse'],
                'response' => "Délais typiques:\n\n📅 Évaluation initiale: 3-7 jours\n📅 Décision finale: 1-2 semaines\n📅 Entretien: selon disponibilités\n\nVous recevrez un email à chaque étape. Soyez patient, les établissements reçoivent beaucoup de candidatures! ⏰",
                'role' => 'student'
            ],
        ];
    }

    public function getResponse(string $message, ?User $user = null, ?string $context = null): string
    {
        $message = strtolower(trim($message));
        
        // Commandes spéciales
        if ($message === 'aide' || $message === 'help') {
            return $this->getHelpMessage($user);
        }

        if (str_contains($message, 'mes candidatures') || str_contains($message, 'my applications')) {
            return $this->getMyCandidaturesInfo($user);
        }

        if (str_contains($message, 'offres disponibles') || str_contains($message, 'available offers')) {
            return $this->getAvailableOffersInfo($user);
        }

        // Recherche dans la FAQ
        $bestMatch = $this->findBestMatch($message, $user);
        
        if ($bestMatch) {
            return $bestMatch;
        }

        // Réponse par défaut
        return $this->getDefaultResponse($user);
    }

    private function findBestMatch(string $message, ?User $user): ?string
    {
        $userRole = $user ? (in_array('ROLE_ESTABLISHMENT', $user->getRoles()) ? 'establishment' : 'student') : null;
        
        $bestScore = 0;
        $bestResponse = null;

        foreach ($this->faqDatabase as $faq) {
            // Vérifier le rôle si spécifié
            if (isset($faq['role']) && $userRole && $faq['role'] !== $userRole) {
                continue;
            }

            $score = 0;
            foreach ($faq['keywords'] as $keyword) {
                if (str_contains($message, $keyword)) {
                    $score++;
                }
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestResponse = $faq['response'];
            }
        }

        return $bestScore >= 2 ? $bestResponse : null;
    }

    private function getHelpMessage(?User $user): string
    {
        $isEstablishment = $user && in_array('ROLE_ESTABLISHMENT', $user->getRoles());

        if ($isEstablishment) {
            return "🤖 Je peux vous aider avec:\n\n" .
                   "• Comment créer une offre\n" .
                   "• Comment évaluer les candidatures\n" .
                   "• Utiliser le comparateur\n" .
                   "• Système de notes et commentaires\n" .
                   "• Mes offres (statistiques)\n\n" .
                   "Posez-moi une question! 💬";
        }

        return "🤖 Je peux vous aider avec:\n\n" .
               "• Comment postuler à une offre\n" .
               "• Comprendre le score AI matching\n" .
               "• Statut de vos candidatures\n" .
               "• Améliorer votre profil\n" .
               "• Rédiger une lettre de motivation\n" .
               "• Offres disponibles\n\n" .
               "Posez-moi une question! 💬";
    }

    private function getMyCandidaturesInfo(?User $user): string
    {
        if (!$user) {
            return "Vous devez être connecté pour voir vos candidatures. 🔐";
        }

        if (in_array('ROLE_ESTABLISHMENT', $user->getRoles())) {
            $offers = $this->offerRepository->findBy(['establishment' => $user->getEstablishment()]);
            $totalCandidatures = 0;
            foreach ($offers as $offer) {
                $totalCandidatures += count($offer->getCandidatures());
            }
            
            return "📊 Vos statistiques:\n\n" .
                   "• Offres publiées: " . count($offers) . "\n" .
                   "• Candidatures reçues: " . $totalCandidatures . "\n\n" .
                   "Consultez 'Offers & Applications' pour plus de détails!";
        }

        $candidatures = $this->candidatureRepository->findBy(['student' => $user]);
        $pending = 0;
        $accepted = 0;
        $rejected = 0;

        foreach ($candidatures as $c) {
            match($c->getStatus()->value) {
                'pending' => $pending++,
                'accepted' => $accepted++,
                'rejected' => $rejected++,
                default => null
            };
        }

        return "📊 Vos candidatures:\n\n" .
               "🟡 En attente: " . $pending . "\n" .
               "🟢 Acceptées: " . $accepted . "\n" .
               "🔴 Refusées: " . $rejected . "\n\n" .
               "Total: " . count($candidatures) . " candidatures";
    }

    private function getAvailableOffersInfo(?User $user): string
    {
        $offers = $this->offerRepository->findBy(['status' => 'open'], ['createdAt' => 'DESC'], 5);
        
        if (empty($offers)) {
            return "Aucune offre disponible pour le moment. Revenez bientôt! 🔄";
        }

        $response = "🎯 Dernières offres disponibles:\n\n";
        foreach ($offers as $offer) {
            $response .= "• " . $offer->getTitle() . "\n";
            $response .= "  " . $offer->getEstablishment()->getName() . "\n\n";
        }
        $response .= "Consultez la page 'Offers' pour postuler!";

        return $response;
    }

    private function getDefaultResponse(?User $user): string
    {
        return "Je ne suis pas sûr de comprendre votre question. 🤔\n\n" .
               "Tapez 'aide' pour voir ce que je peux faire, ou reformulez votre question.\n\n" .
               "Exemples:\n" .
               "• Comment postuler?\n" .
               "• Mes candidatures\n" .
               "• Score AI matching\n" .
               "• Créer une offre";
    }

    public function getSuggestions(?User $user): array
    {
        $isEstablishment = $user && in_array('ROLE_ESTABLISHMENT', $user->getRoles());

        if ($isEstablishment) {
            return [
                'Comment créer une offre?',
                'Comment évaluer les candidatures?',
                'Utiliser le comparateur',
                'Mes offres',
            ];
        }

        return [
            'Comment postuler?',
            'Mes candidatures',
            'Score AI matching',
            'Améliorer mon profil',
        ];
    }
}
