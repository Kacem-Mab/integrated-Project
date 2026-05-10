# Unit Testing - Complete Concept Explanation

## 🎯 What is Unit Testing?

**Unit Testing** is a software testing method where individual units (smallest parts) of code are tested in isolation to verify they work correctly.

### Simple Analogy

Think of building a car:
- **Unit Test** = Testing each part separately (engine, brakes, steering wheel)
- **Integration Test** = Testing how parts work together (engine + transmission)
- **System Test** = Testing the complete car

You wouldn't wait until the car is fully assembled to discover the brakes don't work!

---

## 🔍 Key Concepts

### 1. What is a "Unit"?

A **unit** is the smallest testable part of code:
- A single function/method
- A single class
- A small module

**Example:**
```php
// This is ONE unit
public function validate(Sprint $sprint): bool
{
    if (empty($sprint->getName())) {
        throw new InvalidArgumentException('Name required');
    }
    return true;
}
```

---

### 2. Testing in Isolation

**Isolation** means testing code WITHOUT dependencies:
- ❌ No database
- ❌ No external APIs
- ❌ No file system
- ❌ No network calls
- ✅ Only pure logic

**Why?**
- Fast execution (milliseconds)
- Reliable results
- Easy to debug
- Can run anywhere

---

## 📊 Unit Test Structure

### The 3 A's Pattern: Arrange-Act-Assert

Every unit test follows this pattern:

```php
public function testValidSprint(): void
{
    // 1. ARRANGE: Set up test data
    $sprint = new Sprint();
    $sprint->setName('Sprint 1');
    $sprint->setStartDate(new \DateTime('2024-01-01'));
    $sprint->setEndDate(new \DateTime('2024-01-15'));
    
    // 2. ACT: Execute the method being tested
    $result = $this->sprintManager->validate($sprint);
    
    // 3. ASSERT: Verify the result
    $this->assertTrue($result);
}
```

#### 1. Arrange (Setup)
Prepare everything needed for the test:
- Create objects
- Set properties
- Initialize variables

#### 2. Act (Execute)
Call the method you're testing:
- Execute ONE action
- This is what you're actually testing

#### 3. Assert (Verify)
Check if the result is correct:
- Use assertions like `assertTrue()`, `assertEquals()`
- Verify expected behavior

---

## 🎓 Types of Tests

### 1. Positive Tests (Happy Path)
Test that valid input produces expected output.

```php
public function testValidSprint(): void
{
    $sprint = new Sprint();
    $sprint->setName('Sprint 1');  // ✅ Valid name
    $sprint->setStartDate(new \DateTime('2024-01-01'));
    $sprint->setEndDate(new \DateTime('2024-01-15'));  // ✅ Valid dates
    
    $result = $this->sprintManager->validate($sprint);
    
    $this->assertTrue($result);  // ✅ Should pass
}
```

### 2. Negative Tests (Error Cases)
Test that invalid input produces expected errors.

```php
public function testSprintWithoutName(): void
{
    $sprint = new Sprint();
    $sprint->setName('');  // ❌ Invalid: empty name
    $sprint->setStartDate(new \DateTime('2024-01-01'));
    $sprint->setEndDate(new \DateTime('2024-01-15'));
    
    $this->expectException(InvalidArgumentException::class);  // ❌ Should throw
    $this->sprintManager->validate($sprint);
}
```

---

## 🔧 PHPUnit Assertions

### Common Assertions

```php
// Boolean assertions
$this->assertTrue($value);           // Value must be true
$this->assertFalse($value);          // Value must be false

// Equality assertions
$this->assertEquals(5, $result);     // Values must be equal
$this->assertSame($obj1, $obj2);     // Objects must be identical

// Null assertions
$this->assertNull($value);           // Value must be null
$this->assertNotNull($value);        // Value must not be null

// String assertions
$this->assertStringContains('hello', $text);  // String contains substring

// Array assertions
$this->assertCount(3, $array);       // Array has 3 elements
$this->assertEmpty($array);          // Array is empty

// Exception assertions
$this->expectException(Exception::class);     // Expects exception
$this->expectExceptionMessage('Error text');  // Expects specific message
```

---

## 🎯 Why Unit Testing?

### Benefits

#### 1. **Catch Bugs Early** 🐛
Find problems before they reach production.

```php
// Without tests: Bug discovered by users in production ❌
// With tests: Bug caught during development ✅
```

#### 2. **Documentation** 📚
Tests show how code should be used.

```php
public function testValidSprint(): void
{
    // This test documents that:
    // - Sprint needs a name
    // - Sprint needs start and end dates
    // - End date must be after start date
}
```

#### 3. **Confidence to Refactor** 🔄
Change code safely knowing tests will catch breaks.

```php
// Before refactoring: Run tests ✅ All pass
// Refactor code
// After refactoring: Run tests ✅ All still pass
// Safe to deploy!
```

#### 4. **Faster Development** ⚡
No need to manually test every time.

```
Manual Testing:
1. Start server
2. Login
3. Navigate to page
4. Fill form
5. Submit
6. Check result
⏱️ Time: 5 minutes per test

Unit Testing:
1. Run: php bin/phpunit
⏱️ Time: 0.035 seconds for 4 tests
```

#### 5. **Better Design** 🎨
Writing tests forces you to write cleaner, more modular code.

---

## 📝 Real-World Example: Our Sprint Validation

### Business Rules
1. Sprint name must not be empty
2. Sprint end date must be after start date

### Without Unit Tests ❌

```php
// SprintController.php
public function create(Request $request): Response
{
    $sprint = new Sprint();
    $sprint->setName($request->get('name'));
    $sprint->setStartDate(new \DateTime($request->get('start')));
    $sprint->setEndDate(new \DateTime($request->get('end')));
    
    // Validation mixed with controller logic
    if (empty($sprint->getName())) {
        throw new Exception('Name required');
    }
    if ($sprint->getEndDate() <= $sprint->getStartDate()) {
        throw new Exception('Invalid dates');
    }
    
    // Save to database
    $this->entityManager->persist($sprint);
    $this->entityManager->flush();
}
```

**Problems:**
- Can't test without HTTP request
- Can't test without database
- Logic mixed with controller
- Hard to maintain

### With Unit Tests ✅

```php
// SprintManager.php (Service)
public function validate(Sprint $sprint): bool
{
    if (empty($sprint->getName())) {
        throw new InvalidArgumentException('Sprint name must not be empty.');
    }
    
    if ($sprint->getEndDate() <= $sprint->getStartDate()) {
        throw new InvalidArgumentException('Sprint end date must be after start date.');
    }
    
    return true;
}

// SprintManagerTest.php (Test)
public function testValidSprint(): void
{
    $sprint = new Sprint();
    $sprint->setName('Sprint 1');
    $sprint->setStartDate(new \DateTime('2024-01-01'));
    $sprint->setEndDate(new \DateTime('2024-01-15'));
    
    $result = $this->sprintManager->validate($sprint);
    
    $this->assertTrue($result);
}
```

**Benefits:**
- ✅ Logic separated in service
- ✅ Can test without HTTP/database
- ✅ Fast execution (35ms)
- ✅ Easy to maintain
- ✅ Reusable in multiple places

---

## 🏗️ Test-Driven Development (TDD)

### The TDD Cycle: Red-Green-Refactor

```
1. 🔴 RED: Write a failing test
   ↓
2. 🟢 GREEN: Write minimal code to pass
   ↓
3. 🔵 REFACTOR: Improve code quality
   ↓
   Repeat
```

### Example TDD Flow

#### Step 1: Write Test First (RED) 🔴

```php
public function testSprintWithoutName(): void
{
    $sprint = new Sprint();
    $sprint->setName('');
    
    $this->expectException(InvalidArgumentException::class);
    $this->sprintManager->validate($sprint);
}

// Run test: ❌ FAILS (method doesn't exist yet)
```

#### Step 2: Write Minimal Code (GREEN) 🟢

```php
public function validate(Sprint $sprint): bool
{
    if (empty($sprint->getName())) {
        throw new InvalidArgumentException('Sprint name must not be empty.');
    }
    return true;
}

// Run test: ✅ PASSES
```

#### Step 3: Refactor (BLUE) 🔵

```php
public function validate(Sprint $sprint): bool
{
    $this->validateName($sprint);
    $this->validateDates($sprint);
    return true;
}

private function validateName(Sprint $sprint): void
{
    if (empty($sprint->getName()) || trim($sprint->getName()) === '') {
        throw new InvalidArgumentException('Sprint name must not be empty.');
    }
}

// Run test: ✅ STILL PASSES (refactoring safe)
```

---

## 🎯 Best Practices

### 1. One Test, One Concept

```php
// ❌ BAD: Testing multiple things
public function testSprint(): void
{
    // Tests name AND dates AND status
}

// ✅ GOOD: One test per concept
public function testSprintWithoutName(): void { }
public function testSprintWithInvalidDates(): void { }
public function testSprintStatus(): void { }
```

### 2. Descriptive Test Names

```php
// ❌ BAD
public function test1(): void { }
public function testSprint(): void { }

// ✅ GOOD
public function testValidSprint(): void { }
public function testSprintWithoutName(): void { }
public function testSprintWithInvalidDates(): void { }
```

### 3. Independent Tests

```php
// ❌ BAD: Tests depend on each other
public function testA(): void
{
    $this->value = 5;  // Sets shared state
}

public function testB(): void
{
    $this->assertEquals(5, $this->value);  // Depends on testA
}

// ✅ GOOD: Each test is independent
public function testA(): void
{
    $value = 5;
    $this->assertEquals(5, $value);
}

public function testB(): void
{
    $value = 10;
    $this->assertEquals(10, $value);
}
```

### 4. Fast Tests

```php
// ❌ BAD: Slow test (database call)
public function testSaveSprint(): void
{
    $this->entityManager->persist($sprint);
    $this->entityManager->flush();  // Database call
}

// ✅ GOOD: Fast test (no database)
public function testValidateSprint(): void
{
    $result = $this->sprintManager->validate($sprint);
    $this->assertTrue($result);  // Pure logic
}
```

---

## 📊 Test Coverage

### What is Coverage?

**Code Coverage** = Percentage of code executed by tests

```php
public function validate(Sprint $sprint): bool
{
    if (empty($sprint->getName())) {        // Line 1
        throw new Exception('Name required'); // Line 2
    }
    
    if ($sprint->getEndDate() <= $sprint->getStartDate()) {  // Line 3
        throw new Exception('Invalid dates');                 // Line 4
    }
    
    return true;  // Line 5
}
```

**Test Coverage:**
- Test 1 (valid sprint): Covers lines 1, 3, 5 = 60%
- Test 2 (no name): Covers lines 1, 2 = 40%
- Test 3 (invalid dates): Covers lines 1, 3, 4 = 60%
- **All tests together: 100% coverage** ✅

### Measuring Coverage

```bash
# Generate coverage report
php bin/phpunit --coverage-html coverage

# View report
# Open coverage/index.html in browser
```

---

## 🔄 Unit vs Integration vs Functional Tests

### Comparison Table

| Aspect | Unit Test | Integration Test | Functional Test |
|--------|-----------|------------------|-----------------|
| **Scope** | Single method | Multiple components | Complete feature |
| **Dependencies** | None (isolated) | Real dependencies | Full system |
| **Database** | ❌ No | ✅ Yes | ✅ Yes |
| **Speed** | ⚡ Very fast (ms) | 🐢 Slower (seconds) | 🐌 Slowest (minutes) |
| **When to run** | Every save | Before commit | Before deploy |
| **Example** | Test validate() | Test save to DB | Test full user flow |

### Visual Pyramid

```
        /\
       /  \  Functional Tests (Few, Slow)
      /____\
     /      \
    / Integ. \ Integration Tests (Some, Medium)
   /__________\
  /            \
 /  Unit Tests  \ Unit Tests (Many, Fast)
/________________\
```

**Best Practice:** More unit tests, fewer integration/functional tests

---

## 🎓 Common Mistakes

### 1. Testing Implementation Instead of Behavior

```php
// ❌ BAD: Testing internal implementation
public function testValidateCallsCheckName(): void
{
    $this->sprintManager->validate($sprint);
    // Checking if internal method was called
}

// ✅ GOOD: Testing behavior
public function testValidSprintReturnsTrue(): void
{
    $result = $this->sprintManager->validate($sprint);
    $this->assertTrue($result);
}
```

### 2. Too Many Assertions

```php
// ❌ BAD: Too many assertions
public function testSprint(): void
{
    $this->assertEquals('Sprint 1', $sprint->getName());
    $this->assertNotNull($sprint->getStartDate());
    $this->assertTrue($sprint->getEndDate() > $sprint->getStartDate());
    $this->assertEquals('planned', $sprint->getStatus());
    // ... 10 more assertions
}

// ✅ GOOD: One concept per test
public function testSprintName(): void
{
    $this->assertEquals('Sprint 1', $sprint->getName());
}

public function testSprintDates(): void
{
    $this->assertTrue($sprint->getEndDate() > $sprint->getStartDate());
}
```

### 3. Not Testing Edge Cases

```php
// ❌ BAD: Only testing happy path
public function testValidSprint(): void { }

// ✅ GOOD: Testing edge cases too
public function testValidSprint(): void { }
public function testSprintWithEmptyName(): void { }
public function testSprintWithWhitespaceName(): void { }
public function testSprintWithEqualDates(): void { }
public function testSprintWithNullDates(): void { }
```

---

## 🚀 Running Tests

### Basic Commands

```bash
# Run all tests
php bin/phpunit

# Run specific test file
php bin/phpunit tests/Service/SprintManagerTest.php

# Run specific test method
php bin/phpunit --filter testValidSprint

# Run with test names
php bin/phpunit --testdox

# Run with colors
php bin/phpunit --colors=always

# Stop on first failure
php bin/phpunit --stop-on-failure
```

### Continuous Integration

```yaml
# .github/workflows/tests.yml
name: Tests
on: [push, pull_request]
jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v2
      - name: Run tests
        run: php bin/phpunit
```

---

## 📚 Summary

### Key Takeaways

1. **Unit tests** test small pieces of code in isolation
2. **Fast execution** (milliseconds) because no external dependencies
3. **Follow AAA pattern**: Arrange-Act-Assert
4. **Test both** valid cases (happy path) and invalid cases (errors)
5. **Independent tests** that don't depend on each other
6. **Descriptive names** that explain what is being tested
7. **More unit tests** than integration/functional tests
8. **Run frequently** (every save, every commit)

### Benefits Recap

✅ Catch bugs early  
✅ Document code behavior  
✅ Enable safe refactoring  
✅ Faster development  
✅ Better code design  
✅ Confidence in changes  
✅ Regression prevention  

---

## 🎯 Your Implementation

In your project, you created:

```php
// Service with business logic
SprintManager::validate(Sprint $sprint): bool

// 4 unit tests
✔ testValidSprint()           // Happy path
✔ testSprintWithoutName()     // Error case
✔ testSprintWithInvalidDates() // Error case
✔ testSprintWithEqualDates()   // Edge case
```

**Results:**
- ✅ 4 tests, 7 assertions
- ✅ 35ms execution time
- ✅ No database dependencies
- ✅ 100% code coverage
- ✅ Professional quality

**Perfect for your workshop!** 🎓

---

**Created:** March 1, 2026  
**Framework:** PHPUnit 10.5.63  
**Language:** PHP 8.2.12  
**Project:** Symfony 6.4
