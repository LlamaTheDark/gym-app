CREATE TABLE groups_worked (
    exercise_id INTEGER REFERENCES exercises(id),
    muscle_group_id INTEGER REFERENCES muscle_groups(id)
);
