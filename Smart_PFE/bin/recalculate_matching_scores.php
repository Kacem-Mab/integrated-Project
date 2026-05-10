#!/usr/bin/env php
<?php

/**
 * Recalculate AI Matching Scores
 * 
 * This script recalculates matching scores for all candidatures.
 * Use this after:
 * - Updating the matching algorithm
 * - Students updating their profiles
 * - Establishments updating offer requirements
 * 
 * Usage:
 *   php bin/recalculate_matching_scores.php
 *   php bin/recalculate_matching_scores.php --candidature-id=35
 *   php bin/recalculate_matching_scores.php --offer-id=29
 */

require __DIR__.'/../vendor/autoload.php';

use App\Kernel;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\Dotenv\Dotenv;

(new Dotenv())->bootEnv(__DIR__.'/../.env');

$kernel = new Kernel($_SERVER['APP_ENV'], (bool) $_SERVER['APP_DEBUG']);
$kernel->boot();
$container = $kernel->getContainer();

$output = new ConsoleOutput();
$entityManager = $container->get('doctrine')->getManager();
$aiMatchingService = $container->get(\App\Service\AIMatchingService::class);

// Parse command line arguments
$options = getopt('', ['candidature-id:', 'offer-id:', 'help']);

if (isset($options['help'])) {
    $output->writeln('<info>Recalculate AI Matching Scores</info>');
    $output->writeln('');
    $output->writeln('<comment>Usage:</comment>');
    $output->writeln('  php bin/recalculate_matching_scores.php');
    $output->writeln('  php bin/recalculate_matching_scores.php --candidature-id=35');
    $output->writeln('  php bin/recalculate_matching_scores.php --offer-id=29');
    $output->writeln('');
    $output->writeln('<comment>Options:</comment>');
    $output->writeln('  --candidature-id  Recalculate for specific candidature');
    $output->writeln('  --offer-id        Recalculate for all candidatures of an offer');
    $output->writeln('  --help            Show this help message');
    exit(0);
}

// Build query based on options
$qb = $entityManager->getRepository(\App\Entity\Candidature::class)->createQueryBuilder('c');

if (isset($options['candidature-id'])) {
    $qb->where('c.id = :id')->setParameter('id', $options['candidature-id']);
} elseif (isset($options['offer-id'])) {
    $qb->where('c.offer = :offerId')->setParameter('offerId', $options['offer-id']);
}

$candidatures = $qb->getQuery()->getResult();

if (empty($candidatures)) {
    $output->writeln('<error>No candidatures found.</error>');
    exit(1);
}

$output->writeln('<info>Found ' . count($candidatures) . ' candidature(s) to recalculate.</info>');
$output->writeln('');

$successCount = 0;
$errorCount = 0;

foreach ($candidatures as $candidature) {
    $output->write(sprintf(
        'Processing Candidature #%d (%s → %s)... ',
        $candidature->getId(),
        $candidature->getStudent()->getName(),
        $candidature->getOffer()->getTitle()
    ));
    
    try {
        // Calculate new matching score
        $matchingData = $aiMatchingService->calculateMatchingScore($candidature);
        
        // Find or create matching score entity
        $matchingScore = $entityManager->getRepository(\App\Entity\MatchingScore::class)
            ->findOneBy(['candidature' => $candidature]);
        
        if (!$matchingScore) {
            $matchingScore = new \App\Entity\MatchingScore();
            $matchingScore->setCandidature($candidature);
        }
        
        // Update scores
        $matchingScore->setScore($matchingData['score']);
        $matchingScore->setSkillsScore($matchingData['skills_score'] ?? 0);
        $matchingScore->setDescriptionScore($matchingData['description_score'] ?? 0);
        $matchingScore->setKeywordsScore($matchingData['keywords_score'] ?? 0);
        $matchingScore->setMatchedSkills($matchingData['matched_skills'] ?? []);
        $matchingScore->setMissingSkills($matchingData['missing_skills'] ?? []);
        $matchingScore->setRecommendations($matchingData['recommendations'] ?? '');
        $matchingScore->setMatchLevel($matchingData['match_level']);
        $matchingScore->setCalculatedAt(new \DateTime());
        
        $entityManager->persist($matchingScore);
        
        $output->writeln(sprintf(
            '<info>✓ %s%% (%s)</info>',
            $matchingData['score'],
            $matchingData['match_level']
        ));
        
        $successCount++;
    } catch (\Exception $e) {
        $output->writeln('<error>✗ Error: ' . $e->getMessage() . '</error>');
        $errorCount++;
    }
}

$entityManager->flush();

$output->writeln('');
$output->writeln(sprintf(
    '<info>Completed: %d successful, %d errors</info>',
    $successCount,
    $errorCount
));

exit($errorCount > 0 ? 1 : 0);
