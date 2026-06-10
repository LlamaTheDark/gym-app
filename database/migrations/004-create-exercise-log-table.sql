CREATE TABLE exercise_log (
    id SERIAL PRIMARY KEY,
    exercise_id INTEGER REFERENCES exercises(id),
    time_logged TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    exercise_time TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    sets INTEGER NOT NULL DEFAULT 1,
    reps INTEGER NOT NULL DEFAULT 1,
    weight REAL,
    rpe INTEGER,
    note VARCHAR(255),
    superset_id INTEGER REFERENCES exercises(id)
);
