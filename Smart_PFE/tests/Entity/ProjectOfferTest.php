<?php

namespace App\Tests\Entity;

use App\Entity\Candidature;
use App\Entity\Establishment;
use App\Entity\ProjectOffer;
use App\Entity\User;
use App\Enum\ProjectOfferStatus;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour l'entité ProjectOffer
 * 
 * @covers \App\Entity\ProjectOffer
 */
class ProjectOfferTest extends TestCase
{
    private ProjectOffer $projectOffer;

    protected function setUp(): void
    {
        $this->projectOffer = new ProjectOffer();
    }

    /**
     * Test de la création d'une offre avec valeurs par défaut
     */
    public function testConstructorSetsDefaultValues(): void
    {
        $this->assertNull($this->projectOffer->getId());
        $this->assertInstanceOf(\DateTime::class, $this->projectOffer->getCreatedAt());
        $this->assertEquals(ProjectOfferStatus::OPEN, $this->projectOffer->getStatus());
        $this->assertCount(0, $this->projectOffer->getCandidatures());
    }

    /**
     * Test des getters et setters pour l'établissement
     */
    public function testEstablishmentGetterAndSetter(): void
    {
        $establishment = $this->createMock(Establishment::class);
        
        $result = $this->projectOffer->setEstablishment($establishment);
        
        $this->assertSame($this->projectOffer, $result);
        $this->assertSame($establishment, $this->projectOffer->getEstablishment());
    }

    /**
     * Test du titre de l'offre
     */
    public function testTitleGetterAndSetter(): void
    {
        $title = 'Développement application mobile e-commerce';
        
        $result = $this->projectOffer->setTitle($title);
        
        $this->assertSame($this->projectOffer, $result);
        $this->assertEquals($title, $this->projectOffer->getTitle());
    }

    /**
     * Test de la description
     */
    public function testDescriptionGetterAndSetter(): void
    {
        $description = 'Création d\'une application mobile complète pour un site e-commerce...';
        
        $result = $this->projectOffer->setDescription($description);
        
        $this->assertSame($this->projectOffer, $result);
        $this->assertEquals($description, $this->projectOffer->getDescription());
    }

    /**
     * Test des objectifs
     */
    public function testObjectivesGetterAndSetter(): void
    {
        $objectives = 'Développer une app React Native avec backend Node.js';
        
        $result = $this->projectOffer->setObjectives($objectives);
        
        $this->assertSame($this->projectOffer, $result);
        $this->assertEquals($objectives, $this->projectOffer->getObjectives());
    }

    /**
     * Test des compétences requises
     */
    public function testRequiredSkillsGetterAndSetter(): void
    {
        $requiredSkills = 'PHP, Symfony, MySQL, Docker, Git';
        
        $result = $this->projectOffer->setRequiredSkills($requiredSkills);
        
        $this->assertSame($this->projectOffer, $result);
        $this->assertEquals($requiredSkills, $this->projectOffer->getRequiredSkills());
    }

    /**
     * Test du nombre maximum de candidats
     */
    public function testMaxCandidatesGetterAndSetter(): void
    {
        $maxCandidates = 5;
        
        $result = $this->projectOffer->setMaxCandidates($maxCandidates);
        
        $this->assertSame($this->projectOffer, $result);
        $this->assertEquals($maxCandidates, $this->projectOffer->getMaxCandidates());
    }

    /**
     * Test de la deadline
     */
    public function testDeadlineGetterAndSetter(): void
    {
        $deadline = new \DateTime('2024-12-31');
        
        $result = $this->projectOffer->setDeadline($deadline);
        
        $this->assertSame($this->projectOffer, $result);
        $this->assertEquals($deadline, $this->projectOffer->getDeadline());
    }

    /**
     * Test du statut de l'offre
     */
    public function testStatusGetterAndSetter(): void
    {
        $status = ProjectOfferStatus::CLOSED;
        
        $result = $this->projectOffer->setStatus($status);
        
        $this->assertSame($this->projectOffer, $result);
        $this->assertEquals($status, $this->projectOffer->getStatus());
    }

    /**
     * Test de tous les statuts possibles
     */
    public function testAllProjectOfferStatuses(): void
    {
        $statuses = [
            ProjectOfferStatus::DRAFT,
            ProjectOfferStatus::OPEN,
            ProjectOfferStatus::CLOSED,
            ProjectOfferStatus::ASSIGNED,
        ];

        foreach ($statuses as $status) {
            $this->projectOffer->setStatus($status);
            $this->assertEquals($status, $this->projectOffer->getStatus());
        }
    }

    /**
     * Test du superviseur assigné
     */
    public function testAssignedSupervisorGetterAndSetter(): void
    {
        $supervisor = $this->createMock(User::class);
        
        $result = $this->projectOffer->setAssignedSupervisor($supervisor);
        
        $this->assertSame($this->projectOffer, $result);
        $this->assertSame($supervisor, $this->projectOffer->getAssignedSupervisor());
    }

    /**
     * Test de la date de création
     */
    public function testCreatedAtGetterAndSetter(): void
    {
        $createdAt = new \DateTime('2024-01-01 10:00:00');
        
        $result = $this->projectOffer->setCreatedAt($createdAt);
        
        $this->assertSame($this->projectOffer, $result);
        $this->assertEquals($createdAt, $this->projectOffer->getCreatedAt());
    }

    /**
     * Test de la collection de candidatures
     */
    public function testGetCandidatures(): void
    {
        $candidatures = $this->projectOffer->getCandidatures();
        
        $this->assertCount(0, $candidatures);
        $this->assertInstanceOf(\Doctrine\Common\Collections\Collection::class, $candidatures);
    }

    /**
     * Test d'une offre complète avec toutes les données
     */
    public function testCompleteProjectOffer(): void
    {
        $establishment = $this->createMock(Establishment::class);
        $supervisor = $this->createMock(User::class);
        $deadline = new \DateTime('2024-12-31');
        
        $this->projectOffer
            ->setEstablishment($establishment)
            ->setTitle('Développement plateforme IoT')
            ->setDescription('Création d\'une plateforme complète pour gérer des objets connectés')
            ->setObjectives('Développer backend + frontend + mobile')
            ->setRequiredSkills('Python, Django, React, React Native, PostgreSQL')
            ->setMaxCandidates(3)
            ->setDeadline($deadline)
            ->setStatus(ProjectOfferStatus::OPEN)
            ->setAssignedSupervisor($supervisor);
        
        $this->assertSame($establishment, $this->projectOffer->getEstablishment());
        $this->assertEquals('Développement plateforme IoT', $this->projectOffer->getTitle());
        $this->assertEquals('Création d\'une plateforme complète pour gérer des objets connectés', $this->projectOffer->getDescription());
        $this->assertEquals('Développer backend + frontend + mobile', $this->projectOffer->getObjectives());
        $this->assertEquals('Python, Django, React, React Native, PostgreSQL', $this->projectOffer->getRequiredSkills());
        $this->assertEquals(3, $this->projectOffer->getMaxCandidates());
        $this->assertEquals($deadline, $this->projectOffer->getDeadline());
        $this->assertEquals(ProjectOfferStatus::OPEN, $this->projectOffer->getStatus());
        $this->assertSame($supervisor, $this->projectOffer->getAssignedSupervisor());
    }

    /**
     * Test avec des valeurs nulles
     */
    public function testNullableFields(): void
    {
        $this->projectOffer
            ->setDescription(null)
            ->setObjectives(null)
            ->setRequiredSkills(null)
            ->setDeadline(null)
            ->setAssignedSupervisor(null);
        
        $this->assertNull($this->projectOffer->getDescription());
        $this->assertNull($this->projectOffer->getObjectives());
        $this->assertNull($this->projectOffer->getRequiredSkills());
        $this->assertNull($this->projectOffer->getDeadline());
        $this->assertNull($this->projectOffer->getAssignedSupervisor());
    }

    /**
     * Test du nombre maximum de candidats avec valeur par défaut
     */
    public function testMaxCandidatesDefaultValue(): void
    {
        // La valeur par défaut est 10 (définie dans l'entité)
        $this->assertEquals(10, $this->projectOffer->getMaxCandidates());
    }

    /**
     * Test avec différentes valeurs de maxCandidates
     */
    public function testMaxCandidatesVariousValues(): void
    {
        $values = [1, 2, 5, 10, 20, 50];
        
        foreach ($values as $value) {
            $this->projectOffer->setMaxCandidates($value);
            $this->assertEquals($value, $this->projectOffer->getMaxCandidates());
        }
    }

    /**
     * Test de la deadline dans le futur
     */
    public function testDeadlineInFuture(): void
    {
        $futureDate = new \DateTime('+30 days');
        
        $this->projectOffer->setDeadline($futureDate);
        
        $this->assertGreaterThan(new \DateTime(), $this->projectOffer->getDeadline());
    }

    /**
     * Test de la deadline dans le passé
     */
    public function testDeadlineInPast(): void
    {
        $pastDate = new \DateTime('-30 days');
        
        $this->projectOffer->setDeadline($pastDate);
        
        $this->assertLessThan(new \DateTime(), $this->projectOffer->getDeadline());
    }

    /**
     * Test de la création automatique de la date
     */
    public function testCreatedAtIsSetAutomatically(): void
    {
        $offer = new ProjectOffer();
        
        $this->assertInstanceOf(\DateTimeInterface::class, $offer->getCreatedAt());
        $this->assertEqualsWithDelta(
            time(),
            $offer->getCreatedAt()->getTimestamp(),
            2,
            'CreatedAt should be set to current time'
        );
    }

    /**
     * Test du statut par défaut OPEN
     */
    public function testDefaultStatusIsOpen(): void
    {
        $offer = new ProjectOffer();
        
        $this->assertEquals(ProjectOfferStatus::OPEN, $offer->getStatus());
    }

    /**
     * Test de la transition de statut DRAFT -> OPEN -> CLOSED
     */
    public function testStatusTransition(): void
    {
        $this->projectOffer->setStatus(ProjectOfferStatus::DRAFT);
        $this->assertEquals(ProjectOfferStatus::DRAFT, $this->projectOffer->getStatus());
        
        $this->projectOffer->setStatus(ProjectOfferStatus::OPEN);
        $this->assertEquals(ProjectOfferStatus::OPEN, $this->projectOffer->getStatus());
        
        $this->projectOffer->setStatus(ProjectOfferStatus::CLOSED);
        $this->assertEquals(ProjectOfferStatus::CLOSED, $this->projectOffer->getStatus());
    }

    /**
     * Test avec un titre très long
     */
    public function testLongTitle(): void
    {
        $longTitle = str_repeat('A', 255);
        
        $this->projectOffer->setTitle($longTitle);
        
        $this->assertEquals($longTitle, $this->projectOffer->getTitle());
        $this->assertEquals(255, strlen($this->projectOffer->getTitle()));
    }

    /**
     * Test avec une description très longue
     */
    public function testLongDescription(): void
    {
        $longDescription = str_repeat('Lorem ipsum dolor sit amet. ', 100);
        
        $this->projectOffer->setDescription($longDescription);
        
        $this->assertEquals($longDescription, $this->projectOffer->getDescription());
    }

    /**
     * Test avec plusieurs compétences
     */
    public function testMultipleRequiredSkills(): void
    {
        $skills = 'PHP, Symfony, JavaScript, React, MySQL, Docker, Git, Linux, Nginx, Redis';
        
        $this->projectOffer->setRequiredSkills($skills);
        
        $this->assertEquals($skills, $this->projectOffer->getRequiredSkills());
        $this->assertStringContainsString('PHP', $this->projectOffer->getRequiredSkills());
        $this->assertStringContainsString('Symfony', $this->projectOffer->getRequiredSkills());
    }
}
