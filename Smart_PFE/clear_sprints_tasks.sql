-- Clear all data from tasks and sprints tables
-- This will delete all tasks and sprints data

-- Disable foreign key checks temporarily
SET FOREIGN_KEY_CHECKS = 0;

-- Clear tasks table first (child table)
TRUNCATE TABLE tasks;

-- Clear sprint_progress table (related to sprints)
TRUNCATE TABLE sprint_progress;

-- Clear sprints table
TRUNCATE TABLE sprints;

-- Re-enable foreign key checks
SET FOREIGN_KEY_CHECKS = 1;

-- Verify tables are empty
SELECT 'Tasks cleared:' as status, COUNT(*) as count FROM tasks;
SELECT 'Sprint progress cleared:' as status, COUNT(*) as count FROM sprint_progress;
SELECT 'Sprints cleared:' as status, COUNT(*) as count FROM sprints;
