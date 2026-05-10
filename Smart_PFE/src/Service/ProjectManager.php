<?php

namespace App\Service;

use App\Entity\Project;

class ProjectManager
{
    /**
     * Valide un projet selon les règles métier
     * 
     * Règles:
     * 1. Le titre doit contenir au moins 5 caractères
     * 2. Le code de jointure doit contenir au moins 6 caractères
     */
    public function validate(Project $project): bool
    {
        // Règle 1: Le titre doit contenir au moins 5 caractères
        $title = $project->getTitle();
        if ($title === null || empty(trim($title)) || strlen(trim($title)) < 5) {
            throw new \InvalidArgumentException('Le titre du projet doit contenir au moins 5 caractères');
        }

        // Règle 2: Le code de jointure doit contenir au moins 6 caractères
        if ($project->getJoinCode() !== null && strlen($project->getJoinCode()) < 6) {
            throw new \InvalidArgumentException('Le code de jointure doit contenir au moins 6 caractères');
        }

        return true;
    }
}
