CREATE TABLE muscle_groups (
    id SERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    weekly_goal INTEGER NOT NULL DEFAULT 0
);
