DELETE FROM groups_worked
WHERE exercise_id IS NULL
   OR muscle_group_id IS NULL;

DELETE FROM groups_worked a
USING groups_worked b
WHERE a.ctid < b.ctid
  AND a.exercise_id = b.exercise_id
  AND a.muscle_group_id = b.muscle_group_id;

ALTER TABLE groups_worked
ALTER COLUMN exercise_id SET NOT NULL,
ALTER COLUMN muscle_group_id SET NOT NULL;

DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM pg_constraint
        WHERE conname = 'groups_worked_pkey'
    ) THEN
        ALTER TABLE groups_worked
        ADD CONSTRAINT groups_worked_pkey PRIMARY KEY (exercise_id, muscle_group_id);
    END IF;
END $$;
