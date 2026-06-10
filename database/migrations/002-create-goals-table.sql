CREATE TABLE goals (
    id SERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    current_value REAL NOT NULL,
    goal_value REAL NOT NULL,
    exercise_id INTEGER REFERENCES exercises(id)
);
