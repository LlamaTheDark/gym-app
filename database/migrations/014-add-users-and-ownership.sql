CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login_at TIMESTAMPTZ DEFAULT NULL
);

CREATE TABLE approved_emails (
    id SERIAL PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE exercises
ADD COLUMN user_id INTEGER REFERENCES users(id) ON DELETE CASCADE;

ALTER TABLE muscle_groups
ADD COLUMN user_id INTEGER REFERENCES users(id) ON DELETE CASCADE;

ALTER TABLE goals
ADD COLUMN user_id INTEGER REFERENCES users(id) ON DELETE CASCADE;

ALTER TABLE exercise_log
ADD COLUMN user_id INTEGER REFERENCES users(id) ON DELETE CASCADE;

ALTER TABLE goals_log
ADD COLUMN user_id INTEGER REFERENCES users(id) ON DELETE CASCADE;

ALTER TABLE groups_worked
ADD COLUMN user_id INTEGER REFERENCES users(id) ON DELETE CASCADE;

ALTER TABLE exercises
ALTER COLUMN user_id SET NOT NULL;

ALTER TABLE muscle_groups
ALTER COLUMN user_id SET NOT NULL;

ALTER TABLE goals
ALTER COLUMN user_id SET NOT NULL;

ALTER TABLE exercise_log
ALTER COLUMN user_id SET NOT NULL;

ALTER TABLE goals_log
ALTER COLUMN user_id SET NOT NULL;

ALTER TABLE groups_worked
ALTER COLUMN user_id SET NOT NULL;

CREATE INDEX exercises_user_id_idx ON exercises(user_id);
CREATE INDEX muscle_groups_user_id_idx ON muscle_groups(user_id);
CREATE INDEX goals_user_id_idx ON goals(user_id);
CREATE INDEX exercise_log_user_id_idx ON exercise_log(user_id);
CREATE INDEX goals_log_user_id_idx ON goals_log(user_id);
CREATE INDEX groups_worked_user_id_idx ON groups_worked(user_id);

CREATE UNIQUE INDEX users_email_lower_unique ON users (lower(email));
CREATE UNIQUE INDEX approved_emails_email_lower_unique ON approved_emails (lower(email));
