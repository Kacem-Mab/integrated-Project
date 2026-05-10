<?php

namespace App\Service;

use App\Entity\Task;
use App\Repository\ProjectRepository;
use InvalidArgumentException;

/**
 * TaskManager Service
 * 
 * Gère la logique métier de validation des tâches.
 * Ce service est conçu pour être testable avec des mocks.
 */
class TaskManager
{
    public function __construct(
        private ProjectRepository $projectRepository
    ) {
    }

    /**
     * Valide une tâche selon les règles métier.
     * 
     * Règles métier :
     * 1. assignTo ne doit pas être vide
     * 2. assignTo doit correspondre à un utilisateur qui possède au moins un projet
     * 
     * @param Task $task La tâche à valider
     * @return bool Retourne true si la validation réussit
     * @throws InvalidArgumentException Si la validation échoue
     */
    public function validate(Task $task): bool
    {
        // Règle 1 : assignTo ne doit pas être vide
        $assignedUser = $task->getAssignedTo();
        
        if ($assignedUser === null) {
            throw new InvalidArgumentException('La tâche doit être assignée à un utilisateur.');
        }

        // Règle 2 : L'utilisateur assigné doit posséder au moins un projet
        $userProjects = $this->projectRepository->findByUserOwnerOrMember($assignedUser);
        
        if (empty($userProjects)) {
            throw new InvalidArgumentException(
                'L\'utilisateur assigné doit posséder au moins un projet.'
            );
        }

        // Toutes les validations sont passées
        return true;
    }

    /**
     * Valide uniquement l'assignation de la tâche.
     * 
     * @param Task $task La tâche à valider
     * @return bool Retourne true si l'assignation est valide
     * @throws InvalidArgumentException Si l'assignation est invalide
     */
    public function validateAssignment(Task $task): bool
    {
        if ($task->getAssignedTo() === null) {
            throw new InvalidArgumentException('La tâche doit être assignée à un utilisateur.');
        }

        return true;
    }

    /**
     * Vérifie si l'utilisateur assigné possède des projets.
     * 
     * @param Task $task La tâche à vérifier
     * @return bool Retourne true si l'utilisateur a des projets
     * @throws InvalidArgumentException Si l'utilisateur n'a pas de projets
     */
    public function validateUserHasProjects(Task $task): bool
    {
        $assignedUser = $task->getAssignedTo();
        
        if ($assignedUser === null) {
            throw new InvalidArgumentException('Aucun utilisateur assigné à vérifier.');
        }

        $userProjects = $this->projectRepository->findByUserOwnerOrMember($assignedUser);
        
        if (empty($userProjects)) {
            throw new InvalidArgumentException(
                'L\'utilisateur assigné doit posséder au moins un projet.'
            );
        }

        return true;
    }

    /**
     * Vérifie si une tâche est valide sans lever d'exceptions.
     * 
     * @param Task $task La tâche à vérifier
     * @return bool Retourne true si valide, false sinon
     */
    public function isValid(Task $task): bool
    {
        try {
            return $this->validate($task);
        } catch (InvalidArgumentException $e) {
            return false;
        }
    }
}
