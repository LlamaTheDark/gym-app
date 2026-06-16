CREATE TABLE dashboard_pins (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    pinnable_type VARCHAR(50) NOT NULL,
    pinnable_id INTEGER NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT dashboard_pins_allowed_type CHECK (pinnable_type IN ('goal', 'muscle_group', 'muscle_group_category'))
);

CREATE UNIQUE INDEX dashboard_pins_unique_pinnable
ON dashboard_pins (user_id, pinnable_type, pinnable_id);

CREATE INDEX dashboard_pins_user_type_idx
ON dashboard_pins (user_id, pinnable_type);
