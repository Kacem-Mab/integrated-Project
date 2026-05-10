<?php

namespace App\Tests\Service;

use App\Entity\Sprint;
use App\Service\SprintManager;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for SprintManager service.
 * 
 * These tests validate business logic without database dependencies.
 * They follow Symfony best practices and PHPUnit conventions.
 */
class SprintManagerTest extends TestCase
{
    private SprintManager $sprintManager;

    /**
     * Set up the test environment before each test.
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->sprintManager = new SprintManager();
    }

    /**
     * Test that a valid sprint passes validation.
     * 
     * A valid sprint has:
     * - A non-empty name
     * - An end date that is after the start date
     */
    public function testValidSprint(): void
    {
        // Arrange: Create a valid sprint
        $sprint = new Sprint();
        $sprint->setName('Sprint 1');
        $sprint->setStartDate(new \DateTime('2024-01-01'));
        $sprint->setEndDate(new \DateTime('2024-01-15'));

        // Act: Validate the sprint
        $result = $this->sprintManager->validate($sprint);

        // Assert: Validation should pass
        $this->assertTrue($result);
    }

    /**
     * Test that a sprint without a name throws InvalidArgumentException.
     */
    public function testSprintWithoutName(): void
    {
        // Arrange: Create a sprint with empty name
        $sprint = new Sprint();
        $sprint->setName('');
        $sprint->setStartDate(new \DateTime('2024-01-01'));
        $sprint->setEndDate(new \DateTime('2024-01-15'));

        // Assert: Expect InvalidArgumentException
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Sprint name must not be empty.');

        // Act: Validate the sprint (should throw exception)
        $this->sprintManager->validate($sprint);
    }

    /**
     * Test that a sprint with invalid dates throws InvalidArgumentException.
     * 
     * Invalid dates: end date is before or equal to start date.
     */
    public function testSprintWithInvalidDates(): void
    {
        // Arrange: Create a sprint with end date before start date
        $sprint = new Sprint();
        $sprint->setName('Sprint 1');
        $sprint->setStartDate(new \DateTime('2024-01-15'));
        $sprint->setEndDate(new \DateTime('2024-01-01'));

        // Assert: Expect InvalidArgumentException
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Sprint end date must be after start date.');

        // Act: Validate the sprint (should throw exception)
        $this->sprintManager->validate($sprint);
    }

    /**
     * Test that a sprint with equal start and end dates throws InvalidArgumentException.
     */
    public function testSprintWithEqualDates(): void
    {
        // Arrange: Create a sprint with equal start and end dates
        $sprint = new Sprint();
        $sprint->setName('Sprint 1');
        $sprint->setStartDate(new \DateTime('2024-01-01'));
        $sprint->setEndDate(new \DateTime('2024-01-01'));

        // Assert: Expect InvalidArgumentException
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Sprint end date must be after start date.');

        // Act: Validate the sprint (should throw exception)
        $this->sprintManager->validate($sprint);
    }
}
