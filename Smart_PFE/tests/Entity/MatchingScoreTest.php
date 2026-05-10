<?php

namespace App\Tests\Entity;

use App\Entity\Candidature;
use App\Entity\MatchingScore;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour l'entité MatchingScore
 * 
 * @covers \App\Entity\MatchingScore
 */
class MatchingScoreTest extends TestCase
{
    private MatchingScore $matchingScore;

    protected function setUp(): void
    {
        $this->matchingScore = new MatchingScore();
    }

    /**
     * Test de la création avec valeurs par défaut
     */
    public function testConstructorSetsDefaultValues(): void
    {
        $this->assertNull($this->matchingScore->getId());
        $this->assertInstanceOf(\DateTime::class, $this->matchingScore->getCalculatedAt());
    }

    /**
     * Test du score principal
     */
    public function testScoreGetterAndSetter(): void
    {
        $score = 85.5;
        
        $result = $this->matchingScore->setScore($score);
        
        $this->assertSame($this->matchingScore, $result);
        $this->assertEquals($score, $this->matchingScore->getScore());
    }

    /**
     * Test du score des compétences
     */
    public function testSkillsScoreGetterAndSetter(): void
    {
        $skillsScore = 90.0;
        
        $result = $this->matchingScore->setSkillsScore($skillsScore);
        
        $this->assertSame($this->matchingScore, $result);
        $this->assertEquals($skillsScore, $this->matchingScore->getSkillsScore());
    }

    /**
     * Test du score de description
     */
    public function testDescriptionScoreGetterAndSetter(): void
    {
        $descriptionScore = 75.5;
        
        $result = $this->matchingScore->setDescriptionScore($descriptionScore);
        
        $this->assertSame($this->matchingScore, $result);
        $this->assertEquals($descriptionScore, $this->matchingScore->getDescriptionScore());
    }

    /**
     * Test du score des mots-clés
     */
    public function testKeywordsScoreGetterAndSetter(): void
    {
        $keywordsScore = 80.0;
        
        $result = $this->matchingScore->setKeywordsScore($keywordsScore);
        
        $this->assertSame($this->matchingScore, $result);
        $this->assertEquals($keywordsScore, $this->matchingScore->getKeywordsScore());
    }

    /**
     * Test des compétences correspondantes
     */
    public function testMatchedSkillsGetterAndSetter(): void
    {
        $matchedSkills = ['PHP', 'Symfony', 'MySQL', 'Docker'];
        
        $result = $this->matchingScore->setMatchedSkills($matchedSkills);
        
        $this->assertSame($this->matchingScore, $result);
        $this->assertEquals($matchedSkills, $this->matchingScore->getMatchedSkills());
    }

    /**
     * Test du comptage des compétences correspondantes
     */
    public function testGetMatchedSkillsCount(): void
    {
        $matchedSkills = ['PHP', 'Symfony', 'MySQL'];
        
        $this->matchingScore->setMatchedSkills($matchedSkills);
        
        $this->assertEquals(3, $this->matchingScore->getMatchedSkillsCount());
    }

    /**
     * Test du comptage avec aucune compétence
     */
    public function testGetMatchedSkillsCountWithNull(): void
    {
        $this->matchingScore->setMatchedSkills(null);
        
        $this->assertEquals(0, $this->matchingScore->getMatchedSkillsCount());
    }

    /**
     * Test des compétences manquantes
     */
    public function testMissingSkillsGetterAndSetter(): void
    {
        $missingSkills = ['Kubernetes', 'AWS'];
        
        $result = $this->matchingScore->setMissingSkills($missingSkills);
        
        $this->assertSame($this->matchingScore, $result);
        $this->assertEquals($missingSkills, $this->matchingScore->getMissingSkills());
    }

    /**
     * Test du comptage des compétences manquantes
     */
    public function testGetMissingSkillsCount(): void
    {
        $missingSkills = ['Kubernetes', 'AWS', 'Terraform'];
        
        $this->matchingScore->setMissingSkills($missingSkills);
        
        $this->assertEquals(3, $this->matchingScore->getMissingSkillsCount());
    }

    /**
     * Test des recommandations
     */
    public function testRecommendationsGetterAndSetter(): void
    {
        $recommendations = 'Excellent match. Consider learning Kubernetes for better fit.';
        
        $result = $this->matchingScore->setRecommendations($recommendations);
        
        $this->assertSame($this->matchingScore, $result);
        $this->assertEquals($recommendations, $this->matchingScore->getRecommendations());
    }

    /**
     * Test du niveau de correspondance
     */
    public function testMatchLevelGetterAndSetter(): void
    {
        $matchLevel = 'excellent';
        
        $result = $this->matchingScore->setMatchLevel($matchLevel);
        
        $this->assertSame($this->matchingScore, $result);
        $this->assertEquals($matchLevel, $this->matchingScore->getMatchLevel());
    }

    /**
     * Test des labels de niveau de correspondance
     */
    public function testGetMatchLevelLabel(): void
    {
        $levels = [
            'excellent' => 'Excellent Match',
            'good' => 'Good Match',
            'fair' => 'Fair Match',
            'low' => 'Low Match',
            'unknown' => 'Unknown',
        ];

        foreach ($levels as $level => $expectedLabel) {
            $this->matchingScore->setMatchLevel($level);
            $this->assertEquals($expectedLabel, $this->matchingScore->getMatchLevelLabel());
        }
    }

    /**
     * Test des couleurs de niveau de correspondance
     */
    public function testGetMatchLevelColor(): void
    {
        $colors = [
            'excellent' => '#28a745',
            'good' => '#ffc107',
            'fair' => '#fd7e14',
            'low' => '#dc3545',
            'unknown' => '#6c757d',
        ];

        foreach ($colors as $level => $expectedColor) {
            $this->matchingScore->setMatchLevel($level);
            $this->assertEquals($expectedColor, $this->matchingScore->getMatchLevelColor());
        }
    }

    /**
     * Test des icônes de niveau de correspondance
     */
    public function testGetMatchLevelIcon(): void
    {
        $icons = [
            'excellent' => '🟢',
            'good' => '🟡',
            'fair' => '🟠',
            'low' => '🔴',
            'unknown' => '⚪',
        ];

        foreach ($icons as $level => $expectedIcon) {
            $this->matchingScore->setMatchLevel($level);
            $this->assertEquals($expectedIcon, $this->matchingScore->getMatchLevelIcon());
        }
    }

    /**
     * Test de la candidature associée
     */
    public function testCandidatureGetterAndSetter(): void
    {
        $candidature = $this->createMock(Candidature::class);
        
        $result = $this->matchingScore->setCandidature($candidature);
        
        $this->assertSame($this->matchingScore, $result);
        $this->assertSame($candidature, $this->matchingScore->getCandidature());
    }

    /**
     * Test de la date de calcul
     */
    public function testCalculatedAtGetterAndSetter(): void
    {
        $calculatedAt = new \DateTime('2024-01-15 14:30:00');
        
        $result = $this->matchingScore->setCalculatedAt($calculatedAt);
        
        $this->assertSame($this->matchingScore, $result);
        $this->assertEquals($calculatedAt, $this->matchingScore->getCalculatedAt());
    }

    /**
     * Test d'un matching score complet
     */
    public function testCompleteMatchingScore(): void
    {
        $candidature = $this->createMock(Candidature::class);
        
        $this->matchingScore
            ->setCandidature($candidature)
            ->setScore(85.5)
            ->setSkillsScore(90.0)
            ->setDescriptionScore(80.0)
            ->setKeywordsScore(75.0)
            ->setMatchedSkills(['PHP', 'Symfony', 'MySQL'])
            ->setMissingSkills(['Kubernetes'])
            ->setRecommendations('Good match overall')
            ->setMatchLevel('excellent');
        
        $this->assertSame($candidature, $this->matchingScore->getCandidature());
        $this->assertEquals(85.5, $this->matchingScore->getScore());
        $this->assertEquals(90.0, $this->matchingScore->getSkillsScore());
        $this->assertEquals(80.0, $this->matchingScore->getDescriptionScore());
        $this->assertEquals(75.0, $this->matchingScore->getKeywordsScore());
        $this->assertEquals(['PHP', 'Symfony', 'MySQL'], $this->matchingScore->getMatchedSkills());
        $this->assertEquals(['Kubernetes'], $this->matchingScore->getMissingSkills());
        $this->assertEquals('Good match overall', $this->matchingScore->getRecommendations());
        $this->assertEquals('excellent', $this->matchingScore->getMatchLevel());
    }

    /**
     * Test avec des scores à 0
     */
    public function testZeroScores(): void
    {
        $this->matchingScore
            ->setScore(0.0)
            ->setSkillsScore(0.0)
            ->setDescriptionScore(0.0)
            ->setKeywordsScore(0.0);
        
        $this->assertEquals(0.0, $this->matchingScore->getScore());
        $this->assertEquals(0.0, $this->matchingScore->getSkillsScore());
        $this->assertEquals(0.0, $this->matchingScore->getDescriptionScore());
        $this->assertEquals(0.0, $this->matchingScore->getKeywordsScore());
    }

    /**
     * Test avec des scores à 100
     */
    public function testPerfectScores(): void
    {
        $this->matchingScore
            ->setScore(100.0)
            ->setSkillsScore(100.0)
            ->setDescriptionScore(100.0)
            ->setKeywordsScore(100.0);
        
        $this->assertEquals(100.0, $this->matchingScore->getScore());
        $this->assertEquals(100.0, $this->matchingScore->getSkillsScore());
        $this->assertEquals(100.0, $this->matchingScore->getDescriptionScore());
        $this->assertEquals(100.0, $this->matchingScore->getKeywordsScore());
    }

    /**
     * Test avec des valeurs décimales précises
     */
    public function testDecimalPrecision(): void
    {
        $this->matchingScore
            ->setScore(85.67)
            ->setSkillsScore(92.34)
            ->setDescriptionScore(78.91)
            ->setKeywordsScore(81.23);
        
        $this->assertEquals(85.67, $this->matchingScore->getScore());
        $this->assertEquals(92.34, $this->matchingScore->getSkillsScore());
        $this->assertEquals(78.91, $this->matchingScore->getDescriptionScore());
        $this->assertEquals(81.23, $this->matchingScore->getKeywordsScore());
    }

    /**
     * Test avec des tableaux vides
     */
    public function testEmptyArrays(): void
    {
        $this->matchingScore
            ->setMatchedSkills([])
            ->setMissingSkills([]);
        
        $this->assertEquals([], $this->matchingScore->getMatchedSkills());
        $this->assertEquals([], $this->matchingScore->getMissingSkills());
        $this->assertEquals(0, $this->matchingScore->getMatchedSkillsCount());
        $this->assertEquals(0, $this->matchingScore->getMissingSkillsCount());
    }

    /**
     * Test avec beaucoup de compétences
     */
    public function testManySkills(): void
    {
        $manySkills = [
            'PHP', 'Symfony', 'JavaScript', 'React', 'MySQL', 
            'Docker', 'Git', 'Linux', 'Nginx', 'Redis'
        ];
        
        $this->matchingScore->setMatchedSkills($manySkills);
        
        $this->assertEquals(10, $this->matchingScore->getMatchedSkillsCount());
        $this->assertContains('PHP', $this->matchingScore->getMatchedSkills());
        $this->assertContains('Redis', $this->matchingScore->getMatchedSkills());
    }

    /**
     * Test de la création automatique de calculatedAt
     */
    public function testCalculatedAtIsSetAutomatically(): void
    {
        $score = new MatchingScore();
        
        $this->assertInstanceOf(\DateTimeInterface::class, $score->getCalculatedAt());
        $this->assertEqualsWithDelta(
            time(),
            $score->getCalculatedAt()->getTimestamp(),
            2,
            'CalculatedAt should be set to current time'
        );
    }
}
