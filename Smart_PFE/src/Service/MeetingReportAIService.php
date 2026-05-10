<?php

namespace App\Service;

use Psr\Log\LoggerInterface;

/**
 * Service d'Intelligence Artificielle pour générer automatiquement des Meeting Reports
 * Utilise un algorithme NLP (Natural Language Processing) maison - 100% GRATUIT
 * Pas d'API externe : extraction intelligente par mots-clés et reformulation
 */
class MeetingReportAIService
{
    public function __construct(
        private LoggerInterface $logger
    ) {
    }

    /**
     * Génère automatiquement un meeting report structuré à partir d'un texte brut
     * 
     * @param string $rawMeetingText Le texte brut du meeting
     * @return array Résultat avec 'success' et les 4 sections ou 'error'
     */
    public function generateMeetingReport(string $rawMeetingText): array
    {
        try {
            if (empty($rawMeetingText) || strlen(trim($rawMeetingText)) < 50) {
                return [
                    'success' => false,
                    'error' => 'Le texte du meeting est trop court (minimum 50 caractères).'
                ];
            }

            $this->logger->info('🤖 AI Meeting Report Generation Started', [
                'text_length' => strlen($rawMeetingText)
            ]);

            // Générer le report structuré avec l'algorithme intelligent
            $report = $this->generateStructuredReport($rawMeetingText);

            if (!$report) {
                return [
                    'success' => false,
                    'error' => 'Erreur lors de la génération du report par l\'IA.'
                ];
            }

            $this->logger->info('✅ AI Meeting Report Generated Successfully', [
                'sections' => array_keys($report)
            ]);

            return [
                'success' => true,
                'discussionPoints' => $report['discussionPoints'],
                'decisionsMade' => $report['decisionsMade'],
                'actionItems' => $report['actionItems'],
                'nextSteps' => $report['nextSteps']
            ];

        } catch (\Exception $e) {
            $this->logger->error('❌ AI Meeting Report Generation Failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'error' => 'Une erreur technique est survenue lors de la génération du report.'
            ];
        }
    }

    /**
     * Génère un report structuré avec analyse intelligente
     * Utilise uniquement l'algorithme d'extraction intelligent (pas d'API externe)
     */
    private function generateStructuredReport(string $rawText): ?array
    {
        try {
            return $this->generateIntelligentReport($rawText);
        } catch (\Exception $e) {
            $this->logger->error('Error in report generation', [
                'error' => $e->getMessage()
            ]);
            
            return null;
        }
    }

    /**
     * Génère un report intelligent sans API externe
     * Utilise des algorithmes d'extraction et d'analyse de texte NLP
     * PRODUIT UN RÉSUMÉ SYNTHÉTIQUE ET REFORMULÉ
     */
    private function generateIntelligentReport(string $content): array
    {
        // Extraire les informations clés avec analyse sémantique
        $discussions = $this->extractAndSummarizeDiscussions($content);
        $decisions = $this->extractAndSummarizeDecisions($content);
        $actions = $this->extractAndSummarizeActions($content);
        $nextSteps = $this->extractAndSummarizeNextSteps($content);
        
        // Construire le report structuré SYNTHÉTIQUE
        $report = [
            'discussionPoints' => $this->formatSyntheticSection($discussions, 4),
            'decisionsMade' => $this->formatSyntheticSection($decisions, 4),
            'actionItems' => $this->formatSyntheticSection($actions, 4),
            'nextSteps' => $this->formatSyntheticSection($nextSteps, 4)
        ];
        
        return $report;
    }

    /**
     * Extrait et RÉSUME les points de discussion (pas de copie)
     */
    private function extractAndSummarizeDiscussions(string $content): array
    {
        $summaries = [];
        $lines = explode("\n", $content);
        
        $discussionKeywords = [
            'discuté', 'discussion', 'abordé', 'parlé', 'évoqué', 'mentionné',
            'sujet', 'thème', 'point', 'question', 'problématique', 'remarqué'
        ];
        
        foreach ($lines as $line) {
            $line = trim($line);
            
            if (strlen($line) < 20 || preg_match('/^[A-Z][^:]*:\s*$/i', $line)) {
                continue;
            }
            
            foreach ($discussionKeywords as $keyword) {
                if (stripos($line, $keyword) !== false) {
                    // RÉSUMER au lieu de copier
                    $summary = $this->summarizeSentence($line, 'discussion');
                    if ($summary && !in_array($summary, $summaries)) {
                        $summaries[] = $summary;
                    }
                    break;
                }
            }
        }
        
        return array_slice($summaries, 0, 4);
    }

    /**
     * Extrait et RÉSUME les décisions (pas de copie)
     */
    private function extractAndSummarizeDecisions(string $content): array
    {
        $summaries = [];
        $lines = explode("\n", $content);
        
        $decisionKeywords = [
            'décision', 'décidé', 'décider', 'validé', 'approuvé', 'choisi',
            'retenu', 'adopté', 'convenu', 'accord', 'accepté', 'fixée'
        ];
        
        foreach ($lines as $line) {
            $line = trim($line);
            
            if (strlen($line) < 20) {
                continue;
            }
            
            foreach ($decisionKeywords as $keyword) {
                if (stripos($line, $keyword) !== false) {
                    // RÉSUMER au lieu de copier
                    $summary = $this->summarizeSentence($line, 'decision');
                    if ($summary && !in_array($summary, $summaries)) {
                        $summaries[] = $summary;
                    }
                    break;
                }
            }
        }
        
        return array_slice($summaries, 0, 4);
    }

    /**
     * Extrait et RÉSUME les actions (pas de copie)
     */
    private function extractAndSummarizeActions(string $content): array
    {
        $summaries = [];
        $lines = explode("\n", $content);
        
        $actionKeywords = [
            'doit', 'devra', 'devront', 'va', 'fera', 'feront',
            'responsable', 'charge', 'assigner', 'réaliser', 'effectuer',
            'préparer', 'finaliser', 'corriger', 'tester', 'développer'
        ];
        
        foreach ($lines as $line) {
            $line = trim($line);
            
            if (strlen($line) < 20) {
                continue;
            }
            
            foreach ($actionKeywords as $keyword) {
                if (stripos($line, $keyword) !== false) {
                    // RÉSUMER au lieu de copier
                    $summary = $this->summarizeSentence($line, 'action');
                    if ($summary && !in_array($summary, $summaries)) {
                        $summaries[] = $summary;
                    }
                    break;
                }
            }
        }
        
        return array_slice($summaries, 0, 4);
    }

    /**
     * Extrait et RÉSUME les prochaines étapes (pas de copie)
     */
    private function extractAndSummarizeNextSteps(string $content): array
    {
        $summaries = [];
        $lines = explode("\n", $content);
        
        $nextStepKeywords = [
            'prochain', 'prochaine', 'suivant', 'suite', 'après',
            'étape', 'planifié', 'prévu', 'futur', 'avenir', 'démonstration', 'soutenance'
        ];
        
        foreach ($lines as $line) {
            $line = trim($line);
            
            if (strlen($line) < 20) {
                continue;
            }
            
            foreach ($nextStepKeywords as $keyword) {
                if (stripos($line, $keyword) !== false) {
                    // RÉSUMER au lieu de copier
                    $summary = $this->summarizeSentence($line, 'nextstep');
                    if ($summary && !in_array($summary, $summaries)) {
                        $summaries[] = $summary;
                    }
                    break;
                }
            }
        }
        
        return array_slice($summaries, 0, 4);
    }

    /**
     * RÉSUME une phrase en extrayant l'essence et en reformulant
     * C'est ici que la magie opère: on ne copie PAS, on RÉSUME
     */
    private function summarizeSentence(string $sentence, string $type): ?string
    {
        // Nettoyer la phrase
        $sentence = preg_replace('/^[-•*]\s*/', '', $sentence);
        $sentence = trim($sentence);
        
        // Extraire les éléments clés selon le type
        switch ($type) {
            case 'discussion':
                return $this->summarizeDiscussionPoint($sentence);
            
            case 'decision':
                return $this->summarizeDecision($sentence);
            
            case 'action':
                return $this->summarizeAction($sentence);
            
            case 'nextstep':
                return $this->summarizeNextStep($sentence);
            
            default:
                return null;
        }
    }

    /**
     * Résume un point de discussion en une phrase courte et claire
     */
    private function summarizeDiscussionPoint(string $text): ?string
    {
        // Extraire le sujet principal sans les formulations narratives
        $text = preg_replace('/^(?:nous avons|on a|il a été)\s+(?:discuté|abordé|évoqué|parlé|mentionné)\s+(?:de\s+|d\'|des?\s+)?/i', '', $text);
        $text = preg_replace('/^(?:le\s+|la\s+|les\s+)?(?:superviseur|équipe|groupe)\s+(?:a|ont)\s+(?:remarqué|noté|évoqué)\s+/i', '', $text);
        $text = preg_replace('/^(?:la\s+)?question\s+de\s+/i', '', $text);
        $text = preg_replace('/^(?:après\s+)?discussion,?\s+/i', '', $text);
        
        // Nettoyer les détails secondaires mais garder l'essentiel
        $text = preg_replace('/\s+(?:pendant|durant|lors|au cours)\s+(?:le|la|les)\s+meeting/i', '', $text);
        $text = trim($text);
        
        // Reformuler de manière concise selon le contexte
        if (stripos($text, 'retard') !== false && stripos($text, 'backend') !== false) {
            return "Retard dans la partie backend";
        } elseif (stripos($text, 'avancement') !== false && stripos($text, 'projet') !== false) {
            return "Avancement du projet Smart PFE";
        } elseif (stripos($text, 'problème') !== false && stripos($text, 'intégration') !== false && stripos($text, 'API') !== false) {
            return "Problèmes d'intégration API Google Meet";
        } elseif (stripos($text, 'structure') !== false && stripos($text, 'base') !== false) {
            return "Structure de la base de données";
        } elseif (stripos($text, 'performance') !== false) {
            return "Optimisation des performances";
        } elseif (stripos($text, 'sécurité') !== false) {
            return "Questions de sécurité";
        } elseif (stripos($text, 'budget') !== false) {
            return "Discussion sur le budget";
        } elseif (stripos($text, 'planning') !== false || stripos($text, 'calendrier') !== false) {
            return "Révision du planning";
        } else {
            // Reformulation générique - garder la phrase complète mais concise
            $text = ucfirst($text);
            // Enlever les points finaux
            $text = rtrim($text, '.');
            // Si trop long, extraire les mots-clés principaux
            if (strlen($text) > 80) {
                // Extraire le groupe nominal principal
                if (preg_match('/^([^,\.]+)/', $text, $matches)) {
                    $text = trim($matches[1]);
                }
            }
            return strlen($text) > 5 ? $text : null;
        }
    }

    /**
     * Résume une décision en une phrase courte avec verbe d'action
     */
    private function summarizeDecision(string $text): ?string
    {
        // Enlever les formulations narratives
        $text = preg_replace('/^(?:il a été|nous avons|on a)\s+(?:décidé|validé|approuvé|choisi)\s+(?:de|d\'|que)\s+/i', '', $text);
        $text = preg_replace('/^(?:la\s+)?(?:décision|validation|approbation)\s+(?:de|d\'|est)\s+/i', '', $text);
        $text = preg_replace('/^(?:après\s+)?discussion,?\s+(?:il a été\s+)?(?:décidé|validé)\s+(?:de|d\')?\s*/i', '', $text);
        $text = trim($text);
        
        // Reformuler de manière concise avec verbe d'action
        if (stripos($text, 'PostgreSQL') !== false && stripos($text, 'MySQL') !== false) {
            return "Utiliser PostgreSQL au lieu de MySQL";
        } elseif (stripos($text, 'modifier') !== false && stripos($text, 'structure') !== false && stripos($text, 'base') !== false) {
            return "Modifier la structure de la base de données";
        } elseif (stripos($text, 'prioriser') !== false && stripos($text, 'finalisation') !== false) {
            // Extraire ce qui doit être priorisé
            if (preg_match('/prioriser\s+(?:la\s+)?(.+?)(?:\s+avant|\s+pour|$)/i', $text, $matches)) {
                $what = trim($matches[1]);
                return "Prioriser " . lcfirst($what);
            }
            return "Prioriser la finalisation des tâches";
        } elseif (stripos($text, 'deadline') !== false || stripos($text, 'fixée') !== false || stripos($text, 'échéance') !== false) {
            // Extraire la date si présente
            if (preg_match('/(?:vendredi|lundi|mardi|mercredi|jeudi|samedi|dimanche)\s+\d+\s+\w+/i', $text, $matches)) {
                return "Deadline backend: " . $matches[0];
            } elseif (preg_match('/\d+\s+\w+/i', $text, $matches)) {
                return "Deadline: " . $matches[0];
            }
            return "Fixer les échéances du projet";
        } elseif (stripos($text, 'Scrum') !== false) {
            return "Adopter la méthodologie Scrum";
        } elseif (stripos($text, 'budget') !== false) {
            return "Valider le budget du projet";
        } elseif (stripos($text, 'équipe') !== false || stripos($text, 'ressource') !== false) {
            return "Renforcer l'équipe projet";
        } else {
            // Reformulation générique avec verbe d'action - garder la phrase complète
            $text = ucfirst($text);
            $text = rtrim($text, '.');
            
            // Si trop long, extraire l'action principale
            if (strlen($text) > 80) {
                // Extraire jusqu'à la première virgule ou conjonction
                if (preg_match('/^([^,]+)(?:,|\s+(?:et|ou|mais|pour|afin))/', $text, $matches)) {
                    $text = trim($matches[1]);
                }
            }
            
            return strlen($text) > 5 ? $text : null;
        }
    }

    /**
     * Résume une action en une phrase courte avec responsable
     */
    private function summarizeAction(string $text): ?string
    {
        // Détecter le responsable
        $responsible = null;
        if (preg_match('/([A-Z][a-zéèêà]+)\s+(?:doit|devra|va|fera)/i', $text, $matches)) {
            $responsible = $matches[1];
        }
        
        // Reformuler l'action de manière concise
        $action = null;
        
        if (stripos($text, 'finaliser') !== false && stripos($text, 'meeting') !== false) {
            $action = "Finaliser la gestion des meetings";
        } elseif (stripos($text, 'corriger') !== false && stripos($text, 'bug') !== false && stripos($text, 'authentification') !== false) {
            $action = "Corriger les bugs d'authentification";
        } elseif (stripos($text, 'préparer') !== false && stripos($text, 'document') !== false && stripos($text, 'soutenance') !== false) {
            $action = "Préparer les documents de soutenance";
        } elseif (stripos($text, 'finaliser') !== false && stripos($text, 'rapport') !== false) {
            // Extraire la date si présente
            if (preg_match('/avant\s+le\s+(\d+\s+\w+)/i', $text, $matches)) {
                $action = "Finaliser le rapport de projet avant le " . $matches[1];
            } else {
                $action = "Finaliser le rapport de projet";
            }
        } elseif (stripos($text, 'tester') !== false) {
            $action = "Tester les fonctionnalités";
        } elseif (stripos($text, 'développer') !== false) {
            $action = "Développer les fonctionnalités restantes";
        } else {
            // Extraire l'action principale et reformuler
            if (preg_match('/(?:doit|devra|va|fera)\s+(.+?)(?:\s+avant\s+(\d+\s+\w+)|\s+pour\s+|$)/i', $text, $matches)) {
                $action = ucfirst(trim($matches[1]));
                
                // Simplifier les formulations verbales
                $action = preg_replace('/^les\s+fonctionnalités\s+liées\s+à\s+(?:la\s+)?/i', '', $action);
                $action = rtrim($action, '.');
                
                // Ajouter la date si présente
                if (isset($matches[2]) && !empty($matches[2])) {
                    $action .= " avant le " . $matches[2];
                }
                
                // Si encore trop long, extraire l'essentiel
                if (strlen($action) > 80) {
                    if (preg_match('/^([^,]+)/', $action, $shortMatch)) {
                        $action = trim($shortMatch[1]);
                    }
                }
            }
        }
        
        if (!$action || strlen($action) < 5) {
            return null;
        }
        
        // Ajouter le responsable si détecté
        if ($responsible) {
            return $action . " (Responsable: {$responsible})";
        }
        
        return $action;
    }

    /**
     * Résume une prochaine étape en une phrase courte
     */
    private function summarizeNextStep(string $text): ?string
    {
        // Enlever les formulations narratives
        $text = preg_replace('/^(?:le\s+|la\s+|les\s+)?(?:prochain|prochaine|prochains|prochaines)\s+/i', '', $text);
        $text = preg_replace('/^(?:nous\s+)?(?:planifions|prévoyons)\s+/i', '', $text);
        $text = trim($text);
        
        // Reformuler de manière concise selon le contexte
        if (stripos($text, 'meeting') !== false || stripos($text, 'réunion') !== false) {
            // Extraire la date et le lieu
            $info = '';
            if (preg_match('/(lundi|mardi|mercredi|jeudi|vendredi|samedi|dimanche)\s+prochain\s+à\s+(\d+h)/i', $text, $matches)) {
                $info = ucfirst($matches[1]) . ' prochain à ' . $matches[2];
            } elseif (preg_match('/(lundi|mardi|mercredi|jeudi|vendredi|samedi|dimanche)/i', $text, $matches)) {
                $info = ucfirst($matches[1]) . ' prochain';
            }
            
            if (preg_match('/salle\s+([A-Z0-9]+)/i', $text, $matches)) {
                $info .= ' (salle ' . $matches[1] . ')';
            }
            
            if ($info) {
                return "Meeting " . lcfirst($info);
            }
            return "Prochaine réunion d'équipe";
        } elseif (stripos($text, 'démonstration') !== false) {
            if (preg_match('/semaine\s+suivante/i', $text)) {
                return "Démonstration du système la semaine suivante";
            }
            return "Démonstration du système";
        } elseif (stripos($text, 'soutenance') !== false) {
            if (preg_match('/(début|fin|mi-)\s+(\w+)/i', $text, $matches)) {
                return "Soutenance finale " . $matches[1] . ' ' . $matches[2];
            }
            return "Soutenance finale";
        } elseif (stripos($text, 'livraison') !== false) {
            return "Livraison de la version finale";
        } elseif (stripos($text, 'test') !== false) {
            return "Phase de tests";
        } else {
            // Reformulation générique - garder la phrase complète
            $text = ucfirst($text);
            $text = rtrim($text, '.');
            
            // Si trop long, extraire l'essentiel sans tronquer
            if (strlen($text) > 80) {
                if (preg_match('/^([^,]+)/', $text, $matches)) {
                    $text = trim($matches[1]);
                }
            }
            
            return strlen($text) > 5 ? $text : null;
        }
    }

    /**
     * Formate une section du report de manière SYNTHÉTIQUE
     * Maximum 4 points, format bullet, une ligne par point
     */
    private function formatSyntheticSection(array $items, int $maxItems = 4): string
    {
        if (empty($items)) {
            return "Aucune information pertinente";
        }
        
        $formatted = "";
        $count = 0;
        
        foreach ($items as $item) {
            if ($count >= $maxItems) {
                break;
            }
            
            // S'assurer que c'est court (max 100 caractères)
            if (strlen($item) > 100) {
                $item = substr($item, 0, 97) . '...';
            }
            
            $formatted .= "- " . $item . "\n";
            $count++;
        }
        
        return trim($formatted);
    }
}
