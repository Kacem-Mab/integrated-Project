<?php

namespace App\Service;

use App\Entity\Sprint;
use InvalidArgumentException;

/**
 * SprintManager Service
 * 
 * Handles business logic validation for Sprint entities.
 * This service is designed to be testable without database dependencies.
 */
class SprintManager
{
    /**
     * Validates a Sprint entity according to business rules.
     * 
     * Business Rules:
     * 1. Sprint name must not be empty
     * 2. Sprint end date must be after start date
     * 
     * @param Sprint $sprint The sprint to validate
     * @return bool Returns true if validation passes
     * @throws InvalidArgumentException If validation fails
     */
    public function validate(Sprint $sprint): bool
    {
        // Rule 1: Sprint name must not be empty
        if (empty($sprint->getName()) || trim($sprint->getName()) === '') {
            throw new InvalidArgumentException('Sprint name must not be empty.');
        }

        // Rule 2: Sprint end date must be after start date
        $startDate = $sprint->getStartDate();
        $endDate = $sprint->getEndDate();

        // Check if both dates are set
        if ($startDate === null || $endDate === null) {
            throw new InvalidArgumentException('Sprint must have both start date and end date.');
        }

        // Check if end date is after start date
        if ($endDate <= $startDate) {
            throw new InvalidArgumentException('Sprint end date must be after start date.');
        }

        // All validations passed
        return true;
    }

    /**
     * Validates sprint name only.
     * 
     * @param Sprint $sprint The sprint to validate
     * @return bool Returns true if name is valid
     * @throws InvalidArgumentException If name is invalid
     */
    public function validateName(Sprint $sprint): bool
    {
        if (empty($sprint->getName()) || trim($sprint->getName()) === '') {
            throw new InvalidArgumentException('Sprint name must not be empty.');
        }

        return true;
    }

    /**
     * Validates sprint dates only.
     * 
     * @param Sprint $sprint The sprint to validate
     * @return bool Returns true if dates are valid
     * @throws InvalidArgumentException If dates are invalid
     */
    public function validateDates(Sprint $sprint): bool
    {
        $startDate = $sprint->getStartDate();
        $endDate = $sprint->getEndDate();

        if ($startDate === null || $endDate === null) {
            throw new InvalidArgumentException('Sprint must have both start date and end date.');
        }

        if ($endDate <= $startDate) {
            throw new InvalidArgumentException('Sprint end date must be after start date.');
        }

        return true;
    }

    /**
     * Checks if a sprint is valid without throwing exceptions.
     * 
     * @param Sprint $sprint The sprint to check
     * @return bool Returns true if valid, false otherwise
     */
    public function isValid(Sprint $sprint): bool
    {
        try {
            return $this->validate($sprint);
        } catch (InvalidArgumentException $e) {
            return false;
        }
    }
}
