-- Advances when a Student's credentials or account access changes.
ALTER TABLE users
    ADD COLUMN student_session_version INT UNSIGNED NOT NULL DEFAULT 0;
