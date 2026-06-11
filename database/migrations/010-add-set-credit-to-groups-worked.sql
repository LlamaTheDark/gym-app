ALTER TABLE groups_worked
ADD COLUMN IF NOT EXISTS set_credit NUMERIC(4,2) NOT NULL DEFAULT 1.00;

ALTER TABLE groups_worked
DROP CONSTRAINT IF EXISTS groups_worked_set_credit_check;

ALTER TABLE groups_worked
ADD CONSTRAINT groups_worked_set_credit_check
CHECK (set_credit > 0 AND set_credit <= 1.00);
