-- Clear data from users, tasks, and sprints tables
-- This will remove all records but keep the table structure

SET FOREIGN_KEY_CHECKS = 0;

-- Clear tasks first (has foreign keys to sprints and users)
TRUNCATE TABLE task;

-- Clear sprints (has foreign keys to projects and users)
TRUNCATE TABLE sprint;

-- Clear sprint_progress (related to sprints)
TRUNCATE TABLE sprint_progress;

-- Clear users (has foreign keys to establishments)
-- Note: This will also affect other tables that reference users
TRUNCATE TABLE user;

-- Clear related tables that depend on users
TRUNCATE TABLE login_history;
TRUNCATE TABLE audit_log;

-- Clear project members (links users to projects)
TRUNCATE TABLE project_member;

-- Clear candidatures (links users to project offers)
TRUNCATE TABLE candidature;

-- Clear meetings (involves users)
TRUNCATE TABLE meeting;

-- Clear meeting reports
TRUNCATE TABLE meeting_report;

-- Clear comments (created by users)
TRUNCATE TABLE comment;

-- Clear documents (uploaded by users)
TRUNCATE TABLE document;

-- Clear supervision requests
TRUNCATE TABLE supervision_request;

SET FOREIGN_KEY_CHECKS = 1;

-- Verify tables are empty
SELECT 'Users count:' as info, COUNT(*) as count FROM user
UNION ALL
SELECT 'Tasks count:', COUNT(*) FROM task
UNION ALL
SELECT 'Sprints count:', COUNT(*) FROM sprint;
