<?php

namespace App\Tests\Service;

use App\Entity\Task;
use App\Entity\User;
use App\Entity\Project;
use App\Repository\ProjectRepository;
use App\Service\TaskManager;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Tests unitaires pour TaskManager service.
 * 
 * Ces tests valident la logique métier sans dépendances à la base de données.
 * Ils utilisent des mocks pour simuler le comportement du ProjectRepository.
 */
class TaskManagerTest extends TestCase
{
    private TaskManager $taskManager;
    private ProjectRepository|MockObject $projectRepositoryMock;

    /**
     * Configuration de l'environnement de test avant chaque test.
     */
    protected function setUp(): void
    {
        parent::setUp();
        
        // Créer un mock du ProjectRepository
        $this->projectRepositoryMock = $this->createMock(ProjectRepository::class);
        
        // Injecter le mock dans le TaskManager
        $this->taskManager = new TaskManager($this->projectRepositoryMock);
    }

    /**
     * Test qu'une tâche valide passe la validation.
     * 
     * Une tâche valide a :
     * - Un utilisateur assigné (assignTo non vide)
     * - Un utilisateur qui possède au moins un projet
     */
    public function testValidTask(): void
    {
        // Arrange : Créer un utilisateur et une tâche valide
        $user = new User();
        $user->setName('John Doe');
        $user->setEmail('john@example.com');
        
        $task = new Task();
        $task->setTitle('Tâche de test');
        $task->setAssignedTo($user);
        
        // Créer un projet fictif pour simuler que l'utilisateur a des projets
        $project = new Project();
        $project->setTitle('Projet Test');
        
        // Configurer le mock pour retourner un tableau avec un projet
        $this->projectRepositoryMock
            ->expects($this->once())
            ->method('findByUserOwnerOrMember')
            ->with($user)
            ->willReturn([$project]);
        
        // Act : Valider la tâche
        $result = $this->taskManager->validate($task);
        
        // Assert : La validation doit réussir
        $this->assertTrue($result);
    }

    /**
     * Test qu'une tâche sans utilisateur assigné lève une InvalidArgumentException.
     */
    public function testTaskWithoutAssignTo(): void
    {
        // Arrange : Créer une tâche sans utilisateur assigné
        $task = new Task();
        $task->setTitle('Tâche sans assignation');
        // assignTo reste null
        
        // Assert : Attendre une InvalidArgumentException
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('La tâche doit être assignée à un utilisateur.');
        
        // Act : Valider la tâche (doit lever une exception)
        $this->taskManager->validate($task);
    }

    /**
     * Test qu'une tâche assignée à un utilisateur sans projet lève une InvalidArgumentException.
     */
    public function testTaskWithUserWithoutProject(): void
    {
        // Arrange : Créer un utilisateur sans projets
        $user = new User();
        $user->setName('Jane Doe');
        $user->setEmail('jane@example.com');
        
        $task = new Task();
        $task->setTitle('Tâche assignée');
        $task->setAssignedTo($user);
        
        // Configurer le mock pour retourner un tableau vide (aucun projet)
        $this->projectRepositoryMock
            ->expects($this->once())
            ->method('findByUserOwnerOrMember')
            ->with($user)
            ->willReturn([]); // Utilisateur sans projets
        
        // Assert : Attendre une InvalidArgumentException
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('L\'utilisateur assigné doit posséder au moins un projet.');
        
        // Act : Valider la tâche (doit lever une exception)
        $this->taskManager->validate($task);
    }

    /**
     * Test de la méthode validateAssignment avec un utilisateur valide.
     */
    public function testValidateAssignmentWithValidUser(): void
    {
        // Arrange
        $user = new User();
        $user->setName('Alice');
        $user->setEmail('alice@example.com');
        
        $task = new Task();
        $task->setTitle('Tâche test');
        $task->setAssignedTo($user);
        
        // Act
        $result = $this->taskManager->validateAssignment($task);
        
        // Assert
        $this->assertTrue($result);
    }

    /**
     * Test de la méthode validateAssignment sans utilisateur assigné.
     */
    public function testValidateAssignmentWithoutUser(): void
    {
        // Arrange
        $task = new Task();
        $task->setTitle('Tâche sans utilisateur');
        
        // Assert
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('La tâche doit être assignée à un utilisateur.');
        
        // Act
        $this->taskManager->validateAssignment($task);
    }

    /**
     * Test de la méthode validateUserHasProjects avec un utilisateur ayant des projets.
     */
    public function testValidateUserHasProjectsWithProjects(): void
    {
        // Arrange
        $user = new User();
        $user->setName('Bob');
        $user->setEmail('bob@example.com');
        
        $task = new Task();
        $task->setAssignedTo($user);
        
        $project = new Project();
        $project->setTitle('Projet Bob');
        
        $this->projectRepositoryMock
            ->expects($this->once())
            ->method('findByUserOwnerOrMember')
            ->with($user)
            ->willReturn([$project]);
        
        // Act
        $result = $this->taskManager->validateUserHasProjects($task);
        
        // Assert
        $this->assertTrue($result);
    }

    /**
     * Test de la méthode validateUserHasProjects sans projets.
     */
    public function testValidateUserHasProjectsWithoutProjects(): void
    {
        // Arrange
        $user = new User();
        $user->setName('Charlie');
        $user->setEmail('charlie@example.com');
        
        $task = new Task();
        $task->setAssignedTo($user);
        
        $this->projectRepositoryMock
            ->expects($this->once())
            ->method('findByUserOwnerOrMember')
            ->with($user)
            ->willReturn([]);
        
        // Assert
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('L\'utilisateur assigné doit posséder au moins un projet.');
        
        // Act
        $this->taskManager->validateUserHasProjects($task);
    }

    /**
     * Test de la méthode isValid avec une tâche valide.
     */
    public function testIsValidWithValidTask(): void
    {
        // Arrange
        $user = new User();
        $user->setName('David');
        $user->setEmail('david@example.com');
        
        $task = new Task();
        $task->setTitle('Tâche valide');
        $task->setAssignedTo($user);
        
        $project = new Project();
        $project->setTitle('Projet David');
        
        $this->projectRepositoryMock
            ->expects($this->once())
            ->method('findByUserOwnerOrMember')
            ->with($user)
            ->willReturn([$project]);
        
        // Act
        $result = $this->taskManager->isValid($task);
        
        // Assert
        $this->assertTrue($result);
    }

    /**
     * Test de la méthode isValid avec une tâche invalide.
     */
    public function testIsValidWithInvalidTask(): void
    {
        // Arrange
        $task = new Task();
        $task->setTitle('Tâche invalide');
        // Pas d'utilisateur assigné
        
        // Act
        $result = $this->taskManager->isValid($task);
        
        // Assert
        $this->assertFalse($result);
    }

    /**
     * Test qu'une tâche avec un utilisateur ayant plusieurs projets passe la validation.
     */
    public function testTaskWithUserHavingMultipleProjects(): void
    {
        // Arrange
        $user = new User();
        $user->setName('Eve');
        $user->setEmail('eve@example.com');
        
        $task = new Task();
        $task->setTitle('Tâche multi-projets');
        $task->setAssignedTo($user);
        
        $project1 = new Project();
        $project1->setTitle('Projet 1');
        
        $project2 = new Project();
        $project2->setTitle('Projet 2');
        
        $this->projectRepositoryMock
            ->expects($this->once())
            ->method('findByUserOwnerOrMember')
            ->with($user)
            ->willReturn([$project1, $project2]);
        
        // Act
        $result = $this->taskManager->validate($task);
        
        // Assert
        $this->assertTrue($result);
    }
}
