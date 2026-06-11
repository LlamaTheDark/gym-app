ALTER TABLE exercise_log
ALTER COLUMN rpe TYPE NUMERIC(3,1)
USING rpe::numeric;

ALTER TABLE exercise_log
DROP CONSTRAINT IF EXISTS exercise_log_rpe_check;

ALTER TABLE exercise_log
ADD CONSTRAINT exercise_log_rpe_check
CHECK (
    rpe IS NULL
    OR (
        rpe >= 1
        AND rpe <= 10
        AND rpe * 2 = floor(rpe * 2)
    )
);
