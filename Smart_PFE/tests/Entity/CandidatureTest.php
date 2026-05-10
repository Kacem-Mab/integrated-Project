<?php

namespace App\Tests\Entity;

use App\Entity\Candidature;
use App\Entity\CandidatureNote;
use App\Entity\MatchingScore;
use App\Entity\ProjectOffer;
use App\Entity\User;
use App\Enum\CandidatureStatus;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour l'entité Candidature
 * 
 * @covers \App\Entity\Candidature
 */
class CandidatureTest extends TestCase
{
    private Candidature $candidature;

    protected function setUp(): void
    {
        $this->candidature = new Candidature();
    }

    /**
     * Test de la création d'une candidature avec valeurs par défaut
     */
    public function testConstructorSetsDefaultValues(): void
    {
        $this->assertNull($this->candidature->getId());
        $this->assertInstanceOf(\DateTime::class, $this->candidature->getCreatedAt());
        $this->assertInstanceOf(\DateTime::class, $this->candidature->getUpdatedAt());
        $this->assertEquals(CandidatureStatus::PENDING, $this->candidature->getStatus());
        $this->assertCount(0, $this->candidature->getNotes());
    }

    /**
     * Test des getters et setters pour l'offre
     */
    public function testOfferGetterAndSetter(): void
    {
        $offer = $this->createMock(ProjectOffer::class);
        
        $result = $this->candidature->setOffer($offer);
        
        $this->assertSame($this->candidature, $result);
        $this->assertSame($offer, $this->candidature->getOffer());
    }

    /**
     * Test des getters et setters pour l'étudiant
     */
    public function testStudentGetterAndSetter(): void
    {
        $student = $this->createMock(User::class);
        
        $result = $this->candidature->setStudent($student);
        
        $this->assertSame($this->candidature, $result);
        $this->assertSame($student, $this->candidature->getStudent());
    }

    /**
     * Test de la lettre de motivation
     */
    public function testMotivationLetterGetterAndSetter(): void
    {
        $motivationLetter = 'Je suis très motivé pour ce projet car...';
        
        $result = $this->candidature->setMotivationLetter($motivationLetter);
        
        $this->assertSame($this->candidature, $result);
        $this->assertEquals($motivationLetter, $this->candidature->getMotivationLetter());
    }

    /**
     * Test du chemin du CV
     */
    public function testCvPathGetterAndSetter(): void
    {
        $cvPath = 'uploads/cv/john-doe-cv.pdf';
        
        $result = $this->candidature->setCvPath($cvPath);
        
        $this->assertSame($this->candidature, $result);
        $this->assertEquals($cvPath, $this->candidature->getCvPath());
    }

    /**
     * Test du statut de la candidature
     */
    public function testStatusGetterAndSetter(): void
    {
        $status = CandidatureStatus::ACCEPTED;
        
        $result = $this->candidature->setStatus($status);
        
        $this->assertSame($this->candidature, $result);
        $this->assertEquals($status, $this->candidature->getStatus());
    }

    /**
     * Test de tous les statuts possibles
     */
    public function testAllCandidatureStatuses(): void
    {
        $statuses = [
            CandidatureStatus::PENDING,
            CandidatureStatus::ACCEPTED,
            CandidatureStatus::REJECTED,
            CandidatureStatus::WITHDRAWN,
        ];

        foreach ($statuses as $status) {
            $this->candidature->setStatus($status);
            $this->assertEquals($status, $this->candidature->getStatus());
        }
    }

    /**
     * Test du feedback
     */
    public function testFeedbackGetterAndSetter(): void
    {
        $feedback = 'Excellent profil, compétences correspondantes';
        
        $result = $this->candidature->setFeedback($feedback);
        
        $this->assertSame($this->candidature, $result);
        $this->assertEquals($feedback, $this->candidature->getFeedback());
    }

    /**
     * Test de l'URL du portfolio
     */
    public function testPortfolioUrlGetterAndSetter(): void
    {
        $portfolioUrl = 'https://github.com/johndoe';
        
        $result = $this->candidature->setPortfolioUrl($portfolioUrl);
        
        $this->assertSame($this->candidature, $result);
        $this->assertEquals($portfolioUrl, $this->candidature->getPortfolioUrl());
    }

    /**
     * Test de la date d'entretien
     */
    public function testInterviewDateGetterAndSetter(): void
    {
        $interviewDate = new \DateTime('2024-03-15 10:00:00');
        
        $result = $this->candidature->setInterviewDate($interviewDate);
        
        $this->assertSame($this->candidature, $result);
        $this->assertEquals($interviewDate, $this->candidature->getInterviewDate());
    }

    /**
     * Test de la date de création
     */
    public function testCreatedAtGetterAndSetter(): void
    {
        $createdAt = new \DateTime('2024-01-15 14:30:00');
        
        $result = $this->candidature->setCreatedAt($createdAt);
        
        $this->assertSame($this->candidature, $result);
        $this->assertEquals($createdAt, $this->candidature->getCreatedAt());
    }

    /**
     * Test de la date de mise à jour
     */
    public function testUpdatedAtGetterAndSetter(): void
    {
        $updatedAt = new \DateTime('2024-01-20 16:45:00');
        
        $result = $this->candidature->setUpdatedAt($updatedAt);
        
        $this->assertSame($this->candidature, $result);
        $this->assertEquals($updatedAt, $this->candidature->getUpdatedAt());
    }

    /**
     * Test du callback PreUpdate qui met à jour updatedAt
     */
    public function testSetUpdatedAtValueCallback(): void
    {
        $oldUpdatedAt = $this->candidature->getUpdatedAt();
        
        // Simuler un délai
        sleep(1);
        
        $this->candidature->setUpdatedAtValue();
        
        $this->assertGreaterThan($oldUpdatedAt, $this->candidature->getUpdatedAt());
    }

    /**
     * Test du matching score (relation OneToOne)
     */
    public function testMatchingScoreGetterAndSetter(): void
    {
        $matchingScore = $this->createMock(MatchingScore::class);
        $matchingScore->method('getCandidature')->willReturn(null);
        
        $result = $this->candidature->setMatchingScore($matchingScore);
        
        $this->assertSame($this->candidature, $result);
        $this->assertSame($matchingScore, $this->candidature->getMatchingScore());
    }

    /**
     * Test de l'ajout d'une note
     */
    public function testAddNote(): void
    {
        $note = $this->createMock(CandidatureNote::class);
        $note->expects($this->once())
            ->method('setCandidature')
            ->with($this->candidature);
        
        $result = $this->candidature->addNote($note);
        
        $this->assertSame($this->candidature, $result);
        $this->assertCount(1, $this->candidature->getNotes());
        $this->assertTrue($this->candidature->getNotes()->contains($note));
    }

    /**
     * Test de l'ajout d'une note déjà existante (ne doit pas dupliquer)
     */
    public function testAddNoteDoesNotDuplicate(): void
    {
        $note = $this->createMock(CandidatureNote::class);
        
        $this->candidature->addNote($note);
        $this->candidature->addNote($note);
        
        $this->assertCount(1, $this->candidature->getNotes());
    }

    /**
     * Test de la suppression d'une note
     */
    public function testRemoveNote(): void
    {
        $note = $this->createMock(CandidatureNote::class);
        $note->method('getCandidature')->willReturn($this->candidature);
        
        $this->candidature->addNote($note);
        $this->assertCount(1, $this->candidature->getNotes());
        
        $result = $this->candidature->removeNote($note);
        
        $this->assertSame($this->candidature, $result);
        $this->assertCount(0, $this->candidature->getNotes());
    }

    /**
     * Test de la suppression d'une note qui n'existe pas
     */
    public function testRemoveNonExistentNote(): void
    {
        $note = $this->createMock(CandidatureNote::class);
        
        $result = $this->candidature->removeNote($note);
        
        $this->assertSame($this->candidature, $result);
        $this->assertCount(0, $this->candidature->getNotes());
    }

    /**
     * Test de la collection de notes
     */
    public function testGetNotes(): void
    {
        $note1 = $this->createMock(CandidatureNote::class);
        $note2 = $this->createMock(CandidatureNote::class);
        
        $this->candidature->addNote($note1);
        $this->candidature->addNote($note2);
        
        $notes = $this->candidature->getNotes();
        
        $this->assertCount(2, $notes);
        $this->assertTrue($notes->contains($note1));
        $this->assertTrue($notes->contains($note2));
    }

    /**
     * Test d'une candidature complète avec toutes les données
     */
    public function testCompleteCandidature(): void
    {
        $offer = $this->createMock(ProjectOffer::class);
        $student = $this->createMock(User::class);
        $matchingScore = $this->createMock(MatchingScore::class);
        $matchingScore->method('getCandidature')->willReturn(null);
        
        $this->candidature
            ->setOffer($offer)
            ->setStudent($student)
            ->setMotivationLetter('Lettre de motivation complète')
            ->setCvPath('uploads/cv/test.pdf')
            ->setPortfolioUrl('https://portfolio.com')
            ->setStatus(CandidatureStatus::ACCEPTED)
            ->setInterviewDate(new \DateTime('2024-03-20'))
            ->setFeedback('Bon profil')
            ->setMatchingScore($matchingScore);
        
        $this->assertSame($offer, $this->candidature->getOffer());
        $this->assertSame($student, $this->candidature->getStudent());
        $this->assertEquals('Lettre de motivation complète', $this->candidature->getMotivationLetter());
        $this->assertEquals('uploads/cv/test.pdf', $this->candidature->getCvPath());
        $this->assertEquals('https://portfolio.com', $this->candidature->getPortfolioUrl());
        $this->assertEquals(CandidatureStatus::ACCEPTED, $this->candidature->getStatus());
        $this->assertInstanceOf(\DateTimeInterface::class, $this->candidature->getInterviewDate());
        $this->assertEquals('Bon profil', $this->candidature->getFeedback());
        $this->assertSame($matchingScore, $this->candidature->getMatchingScore());
    }

    /**
     * Test avec des valeurs nulles
     */
    public function testNullableFields(): void
    {
        $this->candidature
            ->setMotivationLetter(null)
            ->setCvPath(null)
            ->setPortfolioUrl(null)
            ->setFeedback(null)
            ->setInterviewDate(null)
            ->setMatchingScore(null);
        
        $this->assertNull($this->candidature->getMotivationLetter());
        $this->assertNull($this->candidature->getCvPath());
        $this->assertNull($this->candidature->getPortfolioUrl());
        $this->assertNull($this->candidature->getFeedback());
        $this->assertNull($this->candidature->getInterviewDate());
        $this->assertNull($this->candidature->getMatchingScore());
    }
}
