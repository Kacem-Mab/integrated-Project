# AJAX in Modals - Complete Guide

## 📋 Overview

Your project uses **AJAX (Asynchronous JavaScript and XML)** extensively in both supervisor and student sprint/task modals to create a smooth, modern user experience without page reloads.

---

## 🎯 What is AJAX?

**AJAX** = Asynchronous JavaScript And XML (now uses JSON instead of XML)

### Traditional Way (Without AJAX):
```
User clicks button → Full page reload → Server processes → New page loads
⏱️ Slow, clunky, loses scroll position
```

### Modern Way (With AJAX):
```
User clicks button → JavaScript sends request → Server responds → Update only part of page
⚡ Fast, smooth, no page reload
```

---

## 🔍 Where You Use AJAX

### ✅ Supervisor Sprints (`templates/supervisor/sprints/index.html.twig`)

1. **Create Sprint** (Modal)
2. **Edit Sprint** (Modal)
3. **Delete Sprint** (Confirmation)
4. **View Sprint Details** (Modal)
5. **AI Recommendations** (Real-time)
6. **Assign/Unassign Sprint** (Instant)
7. **Start/Close Sprint** (Status change)
8. **Add Task to Sprint** (Modal)

### ✅ Student Sprints (`templates/student/sprints/index.html.twig`)

1. **Create Sprint** (Modal)
2. **Edit Sprint** (Modal)
3. **Delete Sprint** (Confirmation)
4. **View Sprint Details** (Modal)
5. **Start/Close Sprint** (Status change)
6. **Add Task** (Modal)

---

## 📊 Complete AJAX Flow Examples

### Example 1: Create Sprint (Supervisor)

#### Visual Flow:
```
┌─────────────────────────────────────────────────────────┐
│  User Interface (Browser)                                │
│                                                           │
│  [Create Sprint] button clicked                          │
│         ↓                                                 │
│  Modal opens with form                                   │
│         ↓                                                 │
│  User fills: Name, Goal, Dates                          │
│         ↓                                                 │
│  User types in "Goal" field                             │
│         ↓                                                 │
│  JavaScript detects typing (500ms debounce)             │
└─────────────────┬───────────────────────────────────────┘
                  │
                  │ AJAX Request #1: AI Analysis
                  ▼
┌─────────────────────────────────────────────────────────┐
│  JavaScript Code                                         │
│                                                           │
│  fetch('/supervisor/sprints/analyze-description', {      │
│      method: 'POST',                                     │
│      headers: {                                          │
│          'Content-Type': 'application/json',            │
│          'X-Requested-With': 'XMLHttpRequest'           │
│      },                                                  │
│      body: JSON.stringify({                             │
│          description: "Build REST API with PHP"         │
│      })                                                  │
│  })                                                      │
└─────────────────┬───────────────────────────────────────┘
                  │
                  │ HTTP POST
                  ▼
┌─────────────────────────────────────────────────────────┐
│  Symfony Backend                                         │
│                                                           │
│  SupervisorSprintController::analyzeDescription()        │
│         ↓                                                 │
│  SprintAssignmentService::getRecommendations()          │
│         ↓                                                 │
│  HuggingFaceService::extractSkills()                    │
│         ↓                                                 │
│  Returns JSON:                                           │
│  {                                                        │
│    "success": true,                                      │
│    "recommendations": [                                  │
│      {                                                    │
│        "user": { "id": 5, "name": "Alice" },           │
│        "score": 25,                                      │
│        "matchedSkills": ["PHP", "REST API"]            │
│      }                                                    │
│    ]                                                      │
│  }                                                        │
└─────────────────┬───────────────────────────────────────┘
                  │
                  │ JSON Response
                  ▼
┌─────────────────────────────────────────────────────────┐
│  JavaScript Code (Response Handler)                      │
│                                                           │
│  .then(response => response.json())                      │
│  .then(data => {                                         │
│      if (data.success) {                                │
│          displayRecommendations(data.recommendations);   │
│      }                                                   │
│  })                                                      │
└─────────────────┬───────────────────────────────────────┘
                  │
                  │ Update UI
                  ▼
┌─────────────────────────────────────────────────────────┐
│  User Interface (Updated)                                │
│                                                           │
│  ✨ AI Recommendations:                                  │
│  ┌─────────────────────────────────────────────┐       │
│  │ 🥇 Alice (Score: 25)                         │       │
│  │    Skills: PHP, REST API                     │       │
│  │    [Assign to Alice]                         │       │
│  │                                               │       │
│  │ 🥈 Bob (Score: 18)                           │       │
│  │    Skills: PHP                               │       │
│  │    [Assign to Bob]                           │       │
│  └─────────────────────────────────────────────┘       │
│                                                           │
│  User clicks [Assign to Alice]                          │
│         ↓                                                 │
│  Form submits via AJAX                                   │
└─────────────────┬───────────────────────────────────────┘
                  │
                  │ AJAX Request #2: Create Sprint
                  ▼
┌─────────────────────────────────────────────────────────┐
│  JavaScript Code                                         │
│                                                           │
│  const formData = new FormData(form);                   │
│  formData.append('assigned_student_id', 5);             │
│                                                           │
│  fetch('/supervisor/sprints/project/1/create', {        │
│      method: 'POST',                                     │
│      body: formData,                                     │
│      headers: {                                          │
│          'X-Requested-With': 'XMLHttpRequest'           │
│      }                                                   │
│  })                                                      │
└─────────────────┬───────────────────────────────────────┘
                  │
                  │ HTTP POST
                  ▼
┌─────────────────────────────────────────────────────────┐
│  Symfony Backend                                         │
│                                                           │
│  SupervisorSprintController::create()                    │
│         ↓                                                 │
│  Validates form data                                     │
│         ↓                                                 │
│  Creates sprint in database                             │
│         ↓                                                 │
│  Assigns to student                                      │
│         ↓                                                 │
│  Sends email notification                               │
│         ↓                                                 │
│  Returns JSON:                                           │
│  {                                                        │
│    "success": true,                                      │
│    "message": "Sprint created successfully!",           │
│    "sprint": { "id": 42, "name": "Backend API" }       │
│  }                                                        │
└─────────────────┬───────────────────────────────────────┘
                  │
                  │ JSON Response
                  ▼
┌─────────────────────────────────────────────────────────┐
│  JavaScript Code (Response Handler)                      │
│                                                           │
│  .then(response => response.json())                      │
│  .then(data => {                                         │
│      if (data.success) {                                │
│          showSuccessMessage(data.message);              │
│          closeModal();                                   │
│          reloadSprintList(); // Refresh without reload  │
│      }                                                   │
│  })                                                      │
└─────────────────┬───────────────────────────────────────┘
                  │
                  │ Update UI
                  ▼
┌─────────────────────────────────────────────────────────┐
│  User Interface (Final)                                  │
│                                                           │
│  ✅ Success: Sprint created successfully!                │
│                                                           │
│  Sprint list updated with new sprint:                   │
│  ┌─────────────────────────────────────────────┐       │
│  │ Sprint #42: Backend API                      │       │
│  │ Assigned to: Alice                           │       │
│  │ Status: Planned                              │       │
│  │ [Edit] [Delete] [View]                       │       │
│  └─────────────────────────────────────────────┘       │
│                                                           │
│  Modal closed, no page reload! ⚡                        │
└─────────────────────────────────────────────────────────┘
```

---

## 💻 Code Examples

### 1. AI Recommendations (Real-time AJAX)

**Location:** `templates/supervisor/sprints/create.html.twig`

```javascript
// Debounced AI analysis (waits 500ms after user stops typing)
let analysisTimeout;
const goalInput = document.getElementById('sprint_goal');

goalInput.addEventListener('input', function() {
    const description = this.value;
    
    // Clear previous timeout
    clearTimeout(analysisTimeout);
    
    // Wait 500ms before analyzing
    analysisTimeout = setTimeout(() => {
        if (description.length >= 3) {
            analyzeSprintDescription(description);
        }
    }, 500);
});

function analyzeSprintDescription(description) {
    // Show loading indicator
    document.getElementById('ai-loading').style.display = 'block';
    document.getElementById('ai-recommendations').innerHTML = '';
    
    // AJAX Request to backend
    fetch('/supervisor/sprints/analyze-description', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            description: description,
            projectId: document.getElementById('projectId').value
        })
    })
    .then(response => response.json())
    .then(data => {
        // Hide loading
        document.getElementById('ai-loading').style.display = 'none';
        
        if (data.success && data.recommendations.length > 0) {
            displayRecommendations(data.recommendations);
        } else {
            // No recommendations - show team sprint option
            document.getElementById('ai-recommendations').innerHTML = 
                '<p>No specific student match. This will be a team sprint.</p>';
        }
    })
    .catch(error => {
        console.error('AI analysis error:', error);
        document.getElementById('ai-loading').style.display = 'none';
    });
}

function displayRecommendations(recommendations) {
    let html = '<h4>✨ AI Recommendations:</h4>';
    
    recommendations.forEach((rec, index) => {
        const medal = index === 0 ? '🥇' : index === 1 ? '🥈' : '🥉';
        html += `
            <div class="recommendation-card">
                <div class="rec-header">
                    ${medal} ${rec.user.name} (Score: ${rec.score})
                </div>
                <div class="rec-skills">
                    Skills: ${rec.matchedSkills.join(', ')}
                </div>
                <div class="rec-reason">${rec.reason}</div>
                <button type="button" 
                        onclick="selectStudent(${rec.user.id}, '${rec.user.name}')"
                        class="btn btn-sm btn-primary">
                    Assign to ${rec.user.name}
                </button>
            </div>
        `;
    });
    
    document.getElementById('ai-recommendations').innerHTML = html;
}
```

---

### 2. Create Sprint (AJAX Form Submission)

**Location:** `templates/supervisor/sprints/index.html.twig`

```javascript
function submitSprintForm(event) {
    event.preventDefault(); // Prevent normal form submission
    
    const form = event.target;
    const formData = new FormData(form);
    const projectId = document.getElementById('projectId').value;
    
    // Add assigned student if selected
    const assignedStudentId = document.getElementById('assigned_student_id').value;
    if (assignedStudentId) {
        formData.append('assigned_student_id', assignedStudentId);
    }
    
    // Show loading state
    const submitBtn = form.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.textContent = 'Creating...';
    
    // AJAX Request
    fetch(`/supervisor/sprints/project/${projectId}/create`, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Success!
            showSuccessMessage(data.message);
            closeModal('createSprintModal');
            
            // Reload sprint list without page refresh
            location.reload(); // Or use dynamic update
        } else {
            // Show error
            showErrorMessage(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showErrorMessage('An error occurred. Please try again.');
    })
    .finally(() => {
        // Reset button
        submitBtn.disabled = false;
        submitBtn.textContent = 'Create Sprint';
    });
}
```

---

### 3. Edit Sprint (Load Data via AJAX)

```javascript
function openEditModal(sprintId) {
    // Show modal
    document.getElementById('editSprintModal').style.display = 'block';
    
    // Show loading state
    document.getElementById('edit-form-content').innerHTML = 
        '<div class="loading">Loading sprint data...</div>';
    
    // AJAX Request to get sprint data
    fetch(`/supervisor/sprints/${sprintId}/edit`, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Populate form with sprint data
            document.getElementById('edit_sprint_name').value = data.sprint.name;
            document.getElementById('edit_sprint_goal').value = data.sprint.goal;
            document.getElementById('edit_sprint_startDate').value = data.sprint.startDate;
            document.getElementById('edit_sprint_endDate').value = data.sprint.endDate;
            document.getElementById('edit_sprint_status').value = data.sprint.status;
            
            // Store sprint ID for submission
            document.getElementById('edit_sprint_id').value = sprintId;
            
            // Show form
            document.getElementById('edit-form-content').innerHTML = ''; // Clear loading
        } else {
            showErrorMessage(data.message);
        }
    })
    .catch(error => {
        console.error('Error loading sprint:', error);
        showErrorMessage('Failed to load sprint data');
    });
}
```

---

### 4. Delete Sprint (AJAX Confirmation)

```javascript
function deleteSprint(sprintId, sprintName) {
    // Confirm deletion
    if (!confirm(`Are you sure you want to delete sprint "${sprintName}"? This will also delete all tasks.`)) {
        return;
    }
    
    // Get CSRF token
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    
    // Prepare form data
    const formData = new FormData();
    formData.append('_token', csrfToken);
    
    // AJAX Request
    fetch(`/supervisor/sprints/${sprintId}/delete`, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Success - remove sprint from UI
            showSuccessMessage(data.message);
            
            // Remove sprint card from DOM
            const sprintCard = document.querySelector(`[data-sprint-id="${sprintId}"]`);
            if (sprintCard) {
                sprintCard.remove();
            }
            
            // Update statistics
            updateSprintStats();
        } else {
            showErrorMessage(data.message);
        }
    })
    .catch(error => {
        console.error('Error deleting sprint:', error);
        showErrorMessage('Failed to delete sprint');
    });
}
```

---

### 5. View Sprint Details (AJAX Modal)

```javascript
function viewSprintDetails(sprintId) {
    // Open modal
    const modal = document.getElementById('viewSprintModal');
    modal.style.display = 'block';
    
    // Show loading
    document.getElementById('sprint-details-content').innerHTML = 
        '<div class="loading"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
    
    // AJAX Request
    fetch(`/supervisor/sprints/${sprintId}`, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const sprint = data.sprint;
            
            // Build HTML
            let html = `
                <div class="sprint-details">
                    <h3>${sprint.name}</h3>
                    <div class="detail-row">
                        <strong>Sprint #:</strong> ${sprint.sprintNumber}
                    </div>
                    <div class="detail-row">
                        <strong>Status:</strong> 
                        <span class="badge badge-${sprint.status}">${sprint.status}</span>
                    </div>
                    <div class="detail-row">
                        <strong>Project:</strong> ${sprint.project.title}
                    </div>
                    <div class="detail-row">
                        <strong>Assigned To:</strong> 
                        ${sprint.assignedTo ? sprint.assignedTo.name : 'Entire Team'}
                    </div>
                    <div class="detail-row">
                        <strong>Dates:</strong> 
                        ${sprint.startDate} to ${sprint.endDate}
                    </div>
                    <div class="detail-row">
                        <strong>Goal:</strong>
                        <p>${sprint.goal || 'No goal specified'}</p>
                    </div>
                    <div class="detail-row">
                        <strong>Tasks:</strong> ${sprint.tasks.length}
                    </div>
                </div>
            `;
            
            // Display tasks if any
            if (sprint.tasks.length > 0) {
                html += '<h4>Tasks:</h4><ul class="task-list">';
                sprint.tasks.forEach(task => {
                    html += `
                        <li>
                            <span class="task-status-${task.status}">${task.title}</span>
                            <span class="task-priority">${task.priority}</span>
                        </li>
                    `;
                });
                html += '</ul>';
            }
            
            document.getElementById('sprint-details-content').innerHTML = html;
        } else {
            showErrorMessage(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        document.getElementById('sprint-details-content').innerHTML = 
            '<div class="error">Failed to load sprint details</div>';
    });
}
```

---

## 🎨 Key AJAX Patterns Used

### 1. **Debouncing** (AI Recommendations)
```javascript
let timeout;
input.addEventListener('input', () => {
    clearTimeout(timeout);
    timeout = setTimeout(() => {
        // Make AJAX call
    }, 500); // Wait 500ms after user stops typing
});
```

**Why?** Prevents making 100 API calls while user is typing. Only calls API after they stop.

---

### 2. **Loading States**
```javascript
// Before AJAX
button.disabled = true;
button.textContent = 'Loading...';
showSpinner();

// After AJAX
button.disabled = false;
button.textContent = 'Submit';
hideSpinner();
```

**Why?** Gives user feedback that something is happening.

---

### 3. **Error Handling**
```javascript
fetch(url)
    .then(response => {
        if (!response.ok) throw new Error('Network error');
        return response.json();
    })
    .then(data => {
        if (data.success) {
            // Handle success
        } else {
            showErrorMessage(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showErrorMessage('Something went wrong');
    });
```

**Why?** Handles both network errors and application errors gracefully.

---

### 4. **CSRF Protection**
```javascript
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
formData.append('_token', csrfToken);
```

**Why?** Prevents Cross-Site Request Forgery attacks. Symfony requires this for POST requests.

---

### 5. **XMLHttpRequest Header**
```javascript
headers: {
    'X-Requested-With': 'XMLHttpRequest'
}
```

**Why?** Tells Symfony this is an AJAX request. Controller can check with `$request->isXmlHttpRequest()` and return JSON instead of HTML.

---

## 📊 Benefits of Using AJAX

### ✅ User Experience
- No page reloads (faster, smoother)
- Instant feedback
- Maintains scroll position
- Modern, app-like feel

### ✅ Performance
- Only updates changed parts
- Reduces server load
- Faster response times
- Less bandwidth usage

### ✅ Functionality
- Real-time AI recommendations
- Live form validation
- Dynamic content loading
- Background operations

---

## 🔍 How to Identify AJAX in Your Code

### Look for these patterns:

1. **fetch() calls**
```javascript
fetch('/some/url', { ... })
```

2. **XMLHttpRequest header**
```javascript
'X-Requested-With': 'XMLHttpRequest'
```

3. **JSON responses**
```javascript
.then(response => response.json())
```

4. **Modal operations without page reload**
```javascript
closeModal();
reloadSprintList(); // Updates list without full reload
```

---

## 🎯 Summary

**Your project uses AJAX for:**

1. ✅ Creating sprints (modal form submission)
2. ✅ Editing sprints (load data + submit changes)
3. ✅ Deleting sprints (confirmation + removal)
4. ✅ Viewing sprint details (modal popup)
5. ✅ AI recommendations (real-time analysis)
6. ✅ Assigning/unassigning sprints (instant updates)
7. ✅ Changing sprint status (start/close)
8. ✅ Adding tasks to sprints (modal form)

**Key Technologies:**
- JavaScript Fetch API (modern AJAX)
- JSON for data exchange
- Symfony controllers return JSON for AJAX requests
- Bootstrap modals for UI
- Debouncing for performance

**Result:**
A fast, modern, single-page-application-like experience without actually being an SPA!

---

**Created:** February 23, 2026
**System:** Smart PFE - Project Management System
