# Unit Tests Quick Reference

## 📁 Files Created

```
src/Service/SprintManager.php          ← Service with business logic
tests/Service/SprintManagerTest.php    ← Unit tests (4 tests)
```

## 🎯 Business Rules Implemented

1. **Sprint name must not be empty**
2. **Sprint end date must be after start date**

## ▶️ Run Tests

```bash
# Run all tests
php bin/phpunit tests/Service/SprintManagerTest.php

# Run with test names
php bin/phpunit tests/Service/SprintManagerTest.php --testdox

# Run specific test
php bin/phpunit tests/Service/SprintManagerTest.php --filter testValidSprint
```

## ✅ Test Results

```
✔ Valid sprint
✔ Sprint without name
✔ Sprint with invalid dates
✔ Sprint with equal dates

Tests: 4, Assertions: 7 ✅
Time: 45ms
```

## 💻 Usage Example

```php
use App\Service\SprintManager;
use App\Entity\Sprint;

$sprintManager = new SprintManager();
$sprint = new Sprint();
$sprint->setName('Sprint 1');
$sprint->setStartDate(new \DateTime('2024-01-01'));
$sprint->setEndDate(new \DateTime('2024-01-15'));

try {
    $sprintManager->validate($sprint);
    echo "✅ Sprint is valid!";
} catch (InvalidArgumentException $e) {
    echo "❌ Error: " . $e->getMessage();
}
```

## 📊 Test Coverage

- ✅ Valid case: 1 test
- ✅ Invalid name case: 1 test
- ✅ Invalid date cases: 2 tests

## 🔑 Key Features

- ✅ No database dependencies
- ✅ Fast execution (45ms)
- ✅ Follows Symfony best practices
- ✅ Clean, professional code
- ✅ Essential coverage

## 📝 Workshop Requirements

| Requirement | Status |
|------------|--------|
| Choose Sprint entity | ✅ Done |
| Define 2+ business rules | ✅ Done (2 rules) |
| Create SprintManager service | ✅ Done |
| Implement validate() method | ✅ Done |
| Create SprintManagerTest | ✅ Done |
| Extend TestCase | ✅ Done |
| testValidSprint() | ✅ Done |
| testSprintWithoutName() | ✅ Done |
| testSprintWithInvalidDates() | ✅ Done |
| Use expectException() | ✅ Done |
| Use assertTrue() | ✅ Done |
| No database dependency | ✅ Done |
| Test business logic only | ✅ Done |
| Follow best practices | ✅ Done |
| Clean code | ✅ Done |

**ALL REQUIREMENTS MET** ✅

## 📋 Test Methods

### 1. testValidSprint()
Tests that a sprint with valid name and dates passes validation.

### 2. testSprintWithoutName()
Tests that a sprint with empty name throws InvalidArgumentException.

### 3. testSprintWithInvalidDates()
Tests that a sprint with end date before start date throws InvalidArgumentException.

### 4. testSprintWithEqualDates()
Tests that a sprint with equal start and end dates throws InvalidArgumentException.
