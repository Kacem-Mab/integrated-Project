<?php

namespace App\Tests\Service;

use App\Entity\Project;
use App\Service\ProjectManager;
use PHPUnit\Framework\TestCase;

class ProjectManagerTest extends TestCase
{
    /**
     * Test 1: Projet valide avec titre et code de jointure corrects
     */
    public function testValidProject(): void
    {
        $project = new Project();
        $project->setTitle('Mon Projet Test');
        $project->setJoinCode('ABC123');

        $manager = new ProjectManager();
        $this->assertTrue($manager->validate($project));
    }

    /**
     * Test 2: Projet avec titre trop court (moins de 5 caractères)
     */
    public function testProjectWithShortTitle(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Le titre du projet doit contenir au moins 5 caractères');

        $project = new Project();
        $project->setTitle('Test'); // 4 caractères seulement

        $manager = new ProjectManager();
        $manager->validate($project);
    }

    /**
     * Test 3: Projet avec titre vide
     */
    public function testProjectWithEmptyTitle(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Le titre du projet doit contenir au moins 5 caractères');

        $project = new Project();
        $project->setTitle('');

        $manager = new ProjectManager();
        $manager->validate($project);
    }

    /**
     * Test 4: Projet avec code de jointure trop court (moins de 6 caractères)
     */
    public function testProjectWithShortJoinCode(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Le code de jointure doit contenir au moins 6 caractères');

        $project = new Project();
        $project->setTitle('Mon Projet Test');
        $project->setJoinCode('ABC12'); // 5 caractères seulement

        $manager = new ProjectManager();
        $manager->validate($project);
    }

    /**
     * Test 5: Projet sans code de jointure (null est accepté)
     */
    public function testProjectWithoutJoinCode(): void
    {
        $project = new Project();
        $project->setTitle('Mon Projet Test');
        $project->setJoinCode(null);

        $manager = new ProjectManager();
        $this->assertTrue($manager->validate($project));
    }

    /**
     * Test 6: Projet avec titre exactement 5 caractères (limite minimale)
     */
    public function testProjectWithExactly5Characters(): void
    {
        $project = new Project();
        $project->setTitle('12345'); // Exactement 5 caractères (limite)
        $project->setJoinCode('ABCDEF');

        $manager = new ProjectManager();
        $this->assertTrue($manager->validate($project));
    }
}
