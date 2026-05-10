# Unit Testing - Visual Guide

## 🎯 What is Unit Testing?

```
┌─────────────────────────────────────────────────────────┐
│                    YOUR APPLICATION                      │
│                                                          │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐             │
│  │ Function │  │ Function │  │ Function │             │
│  │    A     │  │    B     │  │    C     │             │
│  └────┬─────┘  └────┬─────┘  └────┬─────┘             │
│       │             │             │                     │
│       ▼             ▼             ▼                     │
│  ┌────────┐   ┌────────┐   ┌────────┐                 │
│  │ Test A │   │ Test B │   │ Test C │  ← Unit Tests   │
│  └────────┘   └────────┘   └────────┘                 │
│                                                          │
│  Each function tested SEPARATELY                        │
└─────────────────────────────────────────────────────────┘
```

---

## 🏗️ Test Structure: AAA Pattern

```
┌─────────────────────────────────────────────────────────┐
│                    UNIT TEST                             │
│                                                          │
│  1️⃣  ARRANGE (Setup)                                    │
│      ┌────────────────────────────────────┐            │
│      │ $sprint = new Sprint();            │            │
│      │ $sprint->setName('Sprint 1');      │            │
│      │ $sprint->setStartDate(...);        │            │
│      └────────────────────────────────────┘            │
│                      ↓                                   │
│  2️⃣  ACT (Execute)                                      │
│      ┌────────────────────────────────────┐            │
│      │ $result = $manager->validate();    │            │
│      └────────────────────────────────────┘            │
│                      ↓                                   │
│  3️⃣  ASSERT (Verify)                                    │
│      ┌────────────────────────────────────┐            │
│      │ $this->assertTrue($result);        │            │
│      └────────────────────────────────────┘            │
│                                                          │
└─────────────────────────────────────────────────────────┘
```

---

## ⚡ Speed Comparison

```
Manual Testing:
┌─────────────────────────────────────────────┐
│ 1. Start server          ⏱️  30 seconds    │
│ 2. Open browser          ⏱️  5 seconds     │
│ 3. Login                 ⏱️  10 seconds    │
│ 4. Navigate to page      ⏱️  5 seconds     │
│ 5. Fill form             ⏱️  20 seconds    │
│ 6. Submit                ⏱️  3 seconds     │
│ 7. Verify result         ⏱️  5 seconds     │
│                                             │
│ TOTAL: 78 seconds per test ❌              │
└─────────────────────────────────────────────┘

Unit Testing:
┌─────────────────────────────────────────────┐
│ php bin/phpunit                             │
│                                             │
│ ✔ Test 1                                    │
│ ✔ Test 2                                    │
│ ✔ Test 3                                    │
│ ✔ Test 4                                    │
│                                             │
│ TOTAL: 0.035 seconds for 4 tests ✅        │
└─────────────────────────────────────────────┘
```

---

## 🎯 Test Types Comparison

```
┌──────────────────────────────────────────────────────────┐
│                    UNIT TEST                              │
│  ┌────────┐                                              │
│  │ Method │ → Test                                       │
│  └────────┘                                              │
│  ✅ No database                                          │
│  ✅ No HTTP                                              │
│  ✅ Fast (milliseconds)                                  │
└──────────────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────────────┐
│                 INTEGRATION TEST                          │
│  ┌────────┐   ┌──────────┐                              │
│  │ Method │ → │ Database │ → Test                       │
│  └────────┘   └──────────┘                              │
│  ✅ With database                                        │
│  ❌ No HTTP                                              │
│  🐢 Slower (seconds)                                     │
└──────────────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────────────┐
│                 FUNCTIONAL TEST                           │
│  ┌──────┐   ┌──────────┐   ┌──────────┐                │
│  │ HTTP │ → │ Controller│ → │ Database │ → Test         │
│  └──────┘   └──────────┘   └──────────┘                │
│  ✅ Full system                                          │
│  ✅ Real user flow                                       │
│  🐌 Slowest (minutes)                                    │
└──────────────────────────────────────────────────────────┘
```

---

## 🏆 Test Pyramid

```
                    /\
                   /  \
                  / E2E \        ← Few (10)
                 /  End  \         Slow, Expensive
                /  to End \
               /____________\
              /              \
             /  Integration   \   ← Some (100)
            /      Tests       \    Medium Speed
           /____________________\
          /                      \
         /      Unit Tests        \ ← Many (1000+)
        /__________________________\  Fast, Cheap

GOAL: More unit tests at the bottom!
```

---

## ✅ Good Test vs ❌ Bad Test

### Good Test ✅

```php
public function testValidSprint(): void
{
    // Clear name
    // One concept
    // Fast
    // Independent
    
    $sprint = new Sprint();
    $sprint->setName('Sprint 1');
    $sprint->setStartDate(new \DateTime('2024-01-01'));
    $sprint->setEndDate(new \DateTime('2024-01-15'));
    
    $result = $this->sprintManager->validate($sprint);
    
    $this->assertTrue($result);
}
```

### Bad Test ❌

```php
public function test1(): void
{
    // Unclear name
    // Multiple concepts
    // Slow (database)
    // Depends on other tests
    
    $sprint = $this->getSprintFromDatabase();  // ❌ Database
    $this->assertEquals('Sprint 1', $sprint->getName());
    $this->assertTrue($sprint->isValid());
    $this->assertEquals(5, $sprint->getTasks()->count());
    // ... 10 more assertions
}
```

---

## 🔄 TDD Cycle

```
     ┌─────────────────────────────────────┐
     │                                     │
     │    1. 🔴 RED: Write failing test   │
     │           ↓                         │
     │    2. 🟢 GREEN: Make it pass       │
     │           ↓                         │
     │    3. 🔵 REFACTOR: Clean up        │
     │           ↓                         │
     └───────────┘                         │
             ↑                             │
             └─────────────────────────────┘
                    REPEAT
```

### Example Flow

```
Step 1: 🔴 RED
┌────────────────────────────────────┐
│ Write test first                   │
│ public function testValidSprint()  │
│                                    │
│ Run: ❌ FAILS (no code yet)       │
└────────────────────────────────────┘
         ↓
Step 2: 🟢 GREEN
┌────────────────────────────────────┐
│ Write minimal code                 │
│ public function validate() {       │
│     return true;                   │
│ }                                  │
│                                    │
│ Run: ✅ PASSES                     │
└────────────────────────────────────┘
         ↓
Step 3: 🔵 REFACTOR
┌────────────────────────────────────┐
│ Improve code quality               │
│ public function validate() {       │
│     $this->validateName();         │
│     $this->validateDates();        │
│     return true;                   │
│ }                                  │
│                                    │
│ Run: ✅ STILL PASSES               │
└────────────────────────────────────┘
```

---

## 📊 Your Implementation

```
┌─────────────────────────────────────────────────────────┐
│                  SprintManager Service                   │
│                                                          │
│  ┌────────────────────────────────────────────┐        │
│  │ public function validate(Sprint $sprint)   │        │
│  │ {                                           │        │
│  │     // Business Rule 1                     │        │
│  │     if (empty($sprint->getName())) {       │        │
│  │         throw new Exception();             │        │
│  │     }                                       │        │
│  │                                             │        │
│  │     // Business Rule 2                     │        │
│  │     if ($endDate <= $startDate) {          │        │
│  │         throw new Exception();             │        │
│  │     }                                       │        │
│  │                                             │        │
│  │     return true;                           │        │
│  │ }                                           │        │
│  └────────────────────────────────────────────┘        │
│                        ↓                                 │
│  ┌────────────────────────────────────────────┐        │
│  │           4 Unit Tests                      │        │
│  │                                             │        │
│  │  ✔ testValidSprint()                       │        │
│  │  ✔ testSprintWithoutName()                 │        │
│  │  ✔ testSprintWithInvalidDates()            │        │
│  │  ✔ testSprintWithEqualDates()              │        │
│  │                                             │        │
│  │  Tests: 4, Assertions: 7                   │        │
│  │  Time: 35ms                                 │        │
│  └────────────────────────────────────────────┘        │
└─────────────────────────────────────────────────────────┘
```

---

## 🎯 Benefits Visualization

```
WITHOUT Unit Tests ❌
┌─────────────────────────────────────────┐
│ Write Code                              │
│    ↓                                    │
│ Manual Testing (slow)                   │
│    ↓                                    │
│ Deploy                                  │
│    ↓                                    │
│ 🐛 Bug found in production             │
│    ↓                                    │
│ Fix bug                                 │
│    ↓                                    │
│ Manual testing again                    │
│    ↓                                    │
│ Deploy again                            │
│                                         │
│ ⏱️  Time: Days/Weeks                   │
│ 💰 Cost: High                          │
│ 😰 Stress: High                        │
└─────────────────────────────────────────┘

WITH Unit Tests ✅
┌─────────────────────────────────────────┐
│ Write Test (TDD)                        │
│    ↓                                    │
│ Write Code                              │
│    ↓                                    │
│ Run Tests (35ms)                        │
│    ↓                                    │
│ ✅ All pass                             │
│    ↓                                    │
│ Deploy with confidence                  │
│    ↓                                    │
│ 🎉 No bugs                              │
│                                         │
│ ⏱️  Time: Minutes                      │
│ 💰 Cost: Low                           │
│ 😊 Stress: Low                         │
└─────────────────────────────────────────┘
```

---

## 🚀 Quick Commands

```bash
# Run all tests
┌────────────────────────────────────────┐
│ $ php bin/phpunit                      │
│                                        │
│ ....                    4 / 4 (100%)   │
│                                        │
│ OK (4 tests, 7 assertions)             │
└────────────────────────────────────────┘

# Run with test names
┌────────────────────────────────────────┐
│ $ php bin/phpunit --testdox           │
│                                        │
│ Sprint Manager                         │
│  ✔ Valid sprint                       │
│  ✔ Sprint without name                │
│  ✔ Sprint with invalid dates          │
│  ✔ Sprint with equal dates            │
└────────────────────────────────────────┘

# Run specific test
┌────────────────────────────────────────┐
│ $ php bin/phpunit --filter testValid  │
│                                        │
│ .                       1 / 1 (100%)   │
│                                        │
│ OK (1 test, 1 assertion)               │
└────────────────────────────────────────┘
```

---

## 📚 Key Concepts Summary

```
┌─────────────────────────────────────────────────────────┐
│                    UNIT TESTING                          │
│                                                          │
│  What?    Test smallest parts of code                   │
│  Why?     Catch bugs early, faster development          │
│  When?    Every time you write code                     │
│  Where?   tests/ directory                              │
│  How?     PHPUnit framework                             │
│                                                          │
│  Pattern: Arrange → Act → Assert                        │
│  Speed:   Milliseconds                                   │
│  Deps:    None (isolated)                               │
│  Goal:    100% code coverage                            │
└─────────────────────────────────────────────────────────┘
```

---

## 🎓 Remember

```
┌─────────────────────────────────────────┐
│  "Code without tests is broken          │
│   by design."                           │
│                                         │
│   - Jacob Kaplan-Moss                   │
│     (Django co-creator)                 │
└─────────────────────────────────────────┘

┌─────────────────────────────────────────┐
│  "Testing shows the presence,           │
│   not the absence of bugs."             │
│                                         │
│   - Edsger W. Dijkstra                  │
│     (Computer Science Pioneer)          │
└─────────────────────────────────────────┘
```

---

**Created:** March 1, 2026  
**For:** Workshop Presentation  
**Framework:** PHPUnit + Symfony
