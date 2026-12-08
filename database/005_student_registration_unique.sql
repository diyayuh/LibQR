-- Existing duplicate values must be resolved before applying this migration.
-- Reuse any full-column unique indexes already present in the deployment.
SELECT
    COALESCE(MAX(index_column = 'school_id'), 0),
    COALESCE(MAX(index_column = 'email'), 0)
INTO @registration_school_id_unique, @registration_email_unique
FROM (
    SELECT MAX(COLUMN_NAME) AS index_column
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'students'
      AND NON_UNIQUE = 0
    GROUP BY INDEX_NAME
    HAVING COUNT(*) = 1 AND COUNT(COLUMN_NAME) = 1 AND MAX(SUB_PART) IS NULL
) AS existing_unique_indexes;

SET @registration_index_clauses = CONCAT_WS(', ',
    IF(@registration_school_id_unique = 0, 'ADD UNIQUE INDEX uq_students_registration_school_id (school_id)', NULL),
    IF(@registration_email_unique = 0, 'ADD UNIQUE INDEX uq_students_registration_email (email)', NULL)
);
SET @registration_index_sql = IF(@registration_index_clauses = '',
    'SELECT ''Student registration unique indexes already present'' AS migration_status',
    CONCAT('ALTER TABLE students ', @registration_index_clauses)
);
PREPARE registration_unique_indexes FROM @registration_index_sql;
EXECUTE registration_unique_indexes;
DEALLOCATE PREPARE registration_unique_indexes;
