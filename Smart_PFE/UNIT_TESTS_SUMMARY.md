# Unit Tests Summary - Sprint Entity

## ✅ Implementation Complete

### Files Created

1. **`src/Service/SprintManager.php`** - Service with business logic validation
2. **`tests/Service/SprintManagerTest.php`** - Unit test suite with 4 tests

---

## 🎯 Business Rules

1. ✅ Sprint name must not be empty
2. ✅ Sprint end date must be after start date

---

## 🧪 Test Methods (4 Tests)

### 1. testValidSprint()
**Purpose:** Tests that a valid sprint passes validation  
**Expected:** Returns `true`  
**Uses:** `$this->assertTrue()`

```php
$sprint->setName('Sprint 1');
$sprint->setStartDate(new \DateTime('2024-01-01'));
$sprint->setEndDate(new \DateTime('2024-01-15'));
$result = $this->sprintManager->validate($sprint);
$this->assertTrue($result); // ✅ Pass
```

---

### 2. testSprintWithoutName()
**Purpose:** Tests that empty name throws exception  
**Expected:** Throws `InvalidArgumentException`  
**Uses:** `$this->expectException()`

```php
$sprint->setName(''); // Empty name
$this->expectException(InvalidArgumentException::class);
$this->expectExceptionMessage('Sprint name must not be empty.');
$this->sprintManager->validate($sprint); // ❌ Throws exception
```

---

### 3. testSprintWithInvalidDates()
**Purpose:** Tests that end date before start date throws exception  
**Expected:** Throws `InvalidArgumentException`  
**Uses:** `$this->expectException()`

```php
$sprint->setStartDate(new \DateTime('2024-01-15'));
$sprint->setEndDate(new \DateTime('2024-01-01')); // Before start
$this->expectException(InvalidArgumentException::class);
$this->expectExceptionMessage('Sprint end date must be after start date.');
$this->sprintManager->validate($sprint); // ❌ Throws exception
```

---

### 4. testSprintWithEqualDates()
**Purpose:** Tests that equal dates throw exception  
**Expected:** Throws `InvalidArgumentException`  
**Uses:** `$this->expectException()`

```php
$sprint->setStartDate(new \DateTime('2024-01-01'));
$sprint->setEndDate(new \DateTime('2024-01-01')); // Same date
$this->expectException(InvalidArgumentException::class);
$this->expectExceptionMessage('Sprint end date must be after start date.');
$this->sprintManager->validate($sprint); // ❌ Throws exception
```

---

## 📊 Test Results

```
PHPUnit 10.5.63 by Sebastian Bergmann and contributors.

Sprint Manager (App\Tests\Service\SprintManager)
 ✔ Valid sprint
 ✔ Sprint without name
 ✔ Sprint with invalid dates
 ✔ Sprint with equal dates

Time: 00:00.045, Memory: 10.00 MB

OK
Tests: 4, Assertions: 7
```

**✅ All 4 tests passed successfully!**

---

## 🚀 How to Run

```bash
# Run all tests
php bin/phpunit tests/Service/SprintManagerTest.php

# Run with test names
php bin/phpunit tests/Service/SprintManagerTest.php --testdox

# Run specific test
php bin/phpunit tests/Service/SprintManagerTest.php --filter testValidSprint
```

---

## 💻 SprintManager Service

### Main Method

```php
public function validate(Sprint $sprint): bool
```

**Throws:**
- `InvalidArgumentException` if name is empty
- `InvalidArgumentException` if end date <= start date

**Returns:**
- `true` if validation passes

### Usage Example

```php
use App\Service\SprintManager;

$sprintManager = new SprintManager();

try {
    $sprintManager->validate($sprint);
    echo "Sprint is valid!";
} catch (InvalidArgumentException $e) {
    echo "Error: " . $e->getMessage();
}
```

---

## ✅ Workshop Requirements Checklist

| Requirement | Status |
|------------|--------|
| 1. Choose Sprint entity | ✅ |
| 2. Define 2+ business rules | ✅ |
| 3. Create SprintManager service | ✅ |
| 4. Implement validate() method | ✅ |
| 5. Throw exception for empty name | ✅ |
| 6. Throw exception for invalid dates | ✅ |
| 7. Return true if valid | ✅ |
| 8. Create SprintManagerTest | ✅ |
| 9. Extend TestCase | ✅ |
| 10. testValidSprint() | ✅ |
| 11. testSprintWithoutName() | ✅ |
| 12. testSprintWithInvalidDates() | ✅ |
| 13. Use expectException() | ✅ |
| 14. Use assertTrue() | ✅ |
| 15. No database dependency | ✅ |
| 16. Test business logic only | ✅ |
| 17. Follow Symfony best practices | ✅ |
| 18. Clean and professional code | ✅ |

**ALL REQUIREMENTS MET** ✅

---

## 🔑 Key Features

✅ **No Database Dependencies** - Pure unit tests  
✅ **Fast Execution** - 45ms for 4 tests  
✅ **Clean Code** - Well-documented and professional  
✅ **Best Practices** - Follows Symfony and PHPUnit standards  
✅ **Arrange-Act-Assert** - Clear test structure  
✅ **Exception Testing** - Proper use of expectException()  

---

## 📁 Project Structure

```
Smart_PFE/
├── src/
│   ├── Entity/
│   │   └── Sprint.php                    ← Entity
│   └── Service/
│       └── SprintManager.php             ← Service (NEW)
└── tests/
    └── Service/
        └── SprintManagerTest.php         ← Tests (NEW)
```

---

## 🎓 What You Learned

1. ✅ How to create a service class for business logic
2. ✅ How to write unit tests with PHPUnit
3. ✅ How to test exceptions with expectException()
4. ✅ How to test valid cases with assertTrue()
5. ✅ How to write tests without database dependencies
6. ✅ How to follow Symfony best practices
7. ✅ How to use Arrange-Act-Assert pattern

---

**Created:** March 1, 2026  
**Status:** ✅ Complete and Ready for Workshop  
**Test Framework:** PHPUnit 10.5.63  
**PHP Version:** 8.2.12  
**Symfony Version:** 6.4
