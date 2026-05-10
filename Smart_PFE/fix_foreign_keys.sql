-- Fix foreign key constraints for User deletion
-- Applied: All constraints updated successfully

-- LoginHistory table (CASCADE - delete login history when user deleted)
ALTER TABLE login_history DROP FOREIGN KEY FK_37976E36A76ED395;
ALTER TABLE login_history ADD CONSTRAINT FK_37976E36A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE;

-- Candidatures table (CASCADE - delete applications when student deleted)
ALTER TABLE candidatures DROP FOREIGN KEY FK_DE57CF66CB944F1A;
ALTER TABLE candidatures ADD CONSTRAINT FK_DE57CF66CB944F1A FOREIGN KEY (student_id) REFERENCES users (id) ON DELETE CASCADE;

-- Comments table (CASCADE - delete comments when author deleted)
ALTER TABLE comments DROP FOREIGN KEY FK_5F9E962AF675F31B;
ALTER TABLE comments ADD CONSTRAINT FK_5F9E962AF675F31B FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE CASCADE;

-- ProjectMember table (CASCADE - delete memberships when user deleted)
ALTER TABLE project_members DROP FOREIGN KEY FK_2A0C7C7FA76ED395;
ALTER TABLE project_members ADD CONSTRAINT FK_2A0C7C7FA76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE;

-- SupervisionRequest table (CASCADE - delete requests when supervisor deleted)
ALTER TABLE supervision_requests DROP FOREIGN KEY FK_8A0E6E6619E9AC5F;
ALTER TABLE supervision_requests ADD CONSTRAINT FK_8A0E6E6619E9AC5F FOREIGN KEY (supervisor_id) REFERENCES users (id) ON DELETE CASCADE;

-- MeetingParticipants table (CASCADE - delete participations when user deleted)
ALTER TABLE meeting_participants DROP FOREIGN KEY FK_512A952FA76ED395;
ALTER TABLE meeting_participants ADD CONSTRAINT FK_512A952FA76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE;

-- Tasks table (SET NULL for optional assignments)
ALTER TABLE tasks DROP FOREIGN KEY FK_50586597F4BD7827;
ALTER TABLE tasks ADD CONSTRAINT FK_50586597F4BD7827 FOREIGN KEY (assigned_to_id) REFERENCES users (id) ON DELETE SET NULL;

-- ProjectOffer table (SET NULL for optional supervisor)
ALTER TABLE project_offers DROP FOREIGN KEY FK_A0E0E1F5E6F1B84E;
ALTER TABLE project_offers ADD CONSTRAINT FK_A0E0E1F5E6F1B84E FOREIGN KEY (assigned_supervisor_id) REFERENCES users (id) ON DELETE SET NULL;

-- Projects table (SET NULL for owner and supervisor)
ALTER TABLE projects DROP FOREIGN KEY FK_5C93B3A47E3C61F9;
ALTER TABLE projects ADD CONSTRAINT FK_5C93B3A47E3C61F9 FOREIGN KEY (owner_id) REFERENCES users (id) ON DELETE SET NULL;

ALTER TABLE projects DROP FOREIGN KEY FK_5C93B3A419E9AC5F;
ALTER TABLE projects ADD CONSTRAINT FK_5C93B3A419E9AC5F FOREIGN KEY (supervisor_id) REFERENCES users (id) ON DELETE SET NULL;

-- MeetingReport table (SET NULL for creator)
ALTER TABLE meeting_reports DROP FOREIGN KEY FK_8E1E7E5EB03A8386;
ALTER TABLE meeting_reports ADD CONSTRAINT FK_8E1E7E5EB03A8386 FOREIGN KEY (created_by_id) REFERENCES users (id) ON DELETE SET NULL;

-- Documents table (SET NULL for uploader)
ALTER TABLE documents DROP FOREIGN KEY FK_A2B07288A2B28FE8;
ALTER TABLE documents ADD CONSTRAINT FK_A2B07288A2B28FE8 FOREIGN KEY (uploaded_by_id) REFERENCES users (id) ON DELETE SET NULL;

-- Remove duplicate RESTRICT constraints (already done)
-- ALTER TABLE meeting_reports DROP FOREIGN KEY FK_69CDEFC8B03A8386;
-- ALTER TABLE project_members DROP FOREIGN KEY FK_D3BEDE9AA76ED395;
-- ALTER TABLE project_offers DROP FOREIGN KEY FK_CDE2EF6DA3DB051A;
-- ALTER TABLE supervision_requests DROP FOREIGN KEY FK_34B9F10519E9AC5F;
