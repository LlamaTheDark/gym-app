ALTER TABLE exercises
ADD CONSTRAINT exercises_id_user_id_unique UNIQUE (id, user_id);

CREATE TABLE workout_plans (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    name VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT workout_plans_id_user_id_unique UNIQUE (id, user_id),
    CONSTRAINT workout_plans_name_not_blank CHECK (btrim(name) <> '')
);

CREATE INDEX workout_plans_user_id_idx
ON workout_plans(user_id);

CREATE TABLE workout_plan_items (
    id SERIAL PRIMARY KEY,
    workout_plan_id INTEGER NOT NULL,
    exercise_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    position INTEGER NOT NULL,
    sets INTEGER NOT NULL,
    reps INTEGER NOT NULL,
    CONSTRAINT workout_plan_items_plan_fk
        FOREIGN KEY (workout_plan_id, user_id)
        REFERENCES workout_plans(id, user_id)
        ON DELETE CASCADE,
    CONSTRAINT workout_plan_items_exercise_fk
        FOREIGN KEY (exercise_id, user_id)
        REFERENCES exercises(id, user_id),
    CONSTRAINT workout_plan_items_position_positive CHECK (position > 0),
    CONSTRAINT workout_plan_items_sets_positive CHECK (sets > 0),
    CONSTRAINT workout_plan_items_reps_positive CHECK (reps > 0),
    CONSTRAINT workout_plan_items_unique_position UNIQUE (workout_plan_id, position)
);

CREATE INDEX workout_plan_items_user_id_idx
ON workout_plan_items(user_id);

CREATE INDEX workout_plan_items_plan_id_idx
ON workout_plan_items(workout_plan_id);

CREATE INDEX workout_plan_items_exercise_id_idx
ON workout_plan_items(exercise_id);
