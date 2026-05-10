<?php

namespace App\Tests\Service;

use App\Entity\Meeting;
use App\Entity\Project;
use App\Enum\MeetingType;
use App\Service\MeetingManager;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour le service MeetingManager
 * 
 * Ces tests vérifient la logique métier sans dépendre de la base de données.
 * Chaque test est isolé et rapide à exécuter.
 */
class MeetingManagerTest extends TestCase
{
    private MeetingManager $meetingManager;

    /**
     * Méthode exécutée AVANT chaque test
     * Permet d'initialiser les objets nécessaires
     */
    protected function setUp(): void
    {
        $this->meetingManager = new MeetingManager();
    }

    /**
     * Test 1 : Meeting valide avec type ONLINE et lien autorisé
     * 
     * Scénario :
     * - Type = ONLINE
     * - Projet renseigné
     * - Lien de visioconférence présent
     * 
     * Résultat attendu : ✅ Validation réussie
     */
    public function testValidateMeetingWithOnlineTypeAndLink(): void
    {
        // ARRANGE : Préparation des données de test
        $project = new Project();
        $project->setTitle('Projet Test');

        $meeting = new Meeting();
        $meeting->setMeetingType(MeetingType::ONLINE);
        $meeting->setProject($project);
        $meeting->setMeetingLink('https://meet.google.com/abc-defg-hij');

        // ACT : Exécution de la méthode à tester
        $result = $this->meetingManager->validate($meeting);

        // ASSERT : Vérification du résultat
        $this->assertTrue($result, 'Le meeting devrait être valide');
    }

    /**
     * Test 2 : Meeting sans type → Exception attendue
     * 
     * Scénario :
     * - Type = null
     * - Projet renseigné
     * 
     * Résultat attendu : ❌ InvalidArgumentException
     */
    public function testValidateMeetingWithoutTypeThrowsException(): void
    {
        // ARRANGE
        $project = new Project();
        $project->setTitle('Projet Test');

        $meeting = new Meeting();
        $meeting->setMeetingType(null); // Type manquant
        $meeting->setProject($project);

        // ASSERT : On s'attend à une exception
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Le type de meeting est obligatoire');

        // ACT : Cette ligne doit lever une exception
        $this->meetingManager->validate($meeting);
    }

    /**
     * Test 3 : Meeting sans projet → Exception attendue
     * 
     * Scénario :
     * - Type = ONLINE
     * - Projet = null
     * 
     * Résultat attendu : ❌ InvalidArgumentException
     */
    public function testValidateMeetingWithoutProjectThrowsException(): void
    {
        // ARRANGE
        $meeting = new Meeting();
        $meeting->setMeetingType(MeetingType::ONLINE);
        $meeting->setProject(null); // Projet manquant

        // ASSERT
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Le projet est obligatoire');

        // ACT
        $this->meetingManager->validate($meeting);
    }

    /**
     * Test 4 : Meeting IN_PERSON avec lien → Exception attendue
     * 
     * Scénario :
     * - Type = IN_PERSON (pas ONLINE)
     * - Lien de visioconférence présent (INTERDIT)
     * 
     * Résultat attendu : ❌ InvalidArgumentException
     */
    public function testValidateMeetingWithInPersonTypeAndLinkThrowsException(): void
    {
        // ARRANGE
        $project = new Project();
        $project->setTitle('Projet Test');

        $meeting = new Meeting();
        $meeting->setMeetingType(MeetingType::IN_PERSON);
        $meeting->setProject($project);
        $meeting->setMeetingLink('https://meet.google.com/abc-defg-hij'); // INTERDIT pour IN_PERSON

        // ASSERT
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Un lien de visioconférence ne peut être généré que pour un meeting de type ONLINE');

        // ACT
        $this->meetingManager->validate($meeting);
    }

    /**
     * Test 5 : Meeting IN_PERSON sans lien → Validation OK
     * 
     * Scénario :
     * - Type = IN_PERSON
     * - Projet renseigné
     * - Pas de lien (normal pour un meeting présentiel)
     * 
     * Résultat attendu : ✅ Validation réussie
     */
    public function testValidateMeetingWithInPersonTypeWithoutLink(): void
    {
        // ARRANGE
        $project = new Project();
        $project->setTitle('Projet Test');

        $meeting = new Meeting();
        $meeting->setMeetingType(MeetingType::IN_PERSON);
        $meeting->setProject($project);
        $meeting->setMeetingLink(null); // Pas de lien pour un meeting présentiel

        // ACT
        $result = $this->meetingManager->validate($meeting);

        // ASSERT
        $this->assertTrue($result, 'Le meeting présentiel sans lien devrait être valide');
    }

    /**
     * Test 6 : Génération de lien pour meeting ONLINE
     * 
     * Scénario :
     * - Type = ONLINE
     * 
     * Résultat attendu : Un lien est généré
     */
    public function testGenerateMeetingLinkForOnlineMeeting(): void
    {
        // ARRANGE
        $meeting = new Meeting();
        $meeting->setMeetingType(MeetingType::ONLINE);

        // ACT
        $link = $this->meetingManager->generateMeetingLink($meeting);

        // ASSERT
        $this->assertNotNull($link, 'Un lien devrait être généré pour un meeting ONLINE');
        $this->assertStringContainsString('meet.example.com', $link);
    }

    /**
     * Test 7 : Pas de génération de lien pour meeting IN_PERSON
     * 
     * Scénario :
     * - Type = IN_PERSON
     * 
     * Résultat attendu : Aucun lien généré (null)
     */
    public function testGenerateMeetingLinkForInPersonMeetingReturnsNull(): void
    {
        // ARRANGE
        $meeting = new Meeting();
        $meeting->setMeetingType(MeetingType::IN_PERSON);

        // ACT
        $link = $this->meetingManager->generateMeetingLink($meeting);

        // ASSERT
        $this->assertNull($link, 'Aucun lien ne devrait être généré pour un meeting IN_PERSON');
    }
}
