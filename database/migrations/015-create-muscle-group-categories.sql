CREATE TABLE muscle_group_categories (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    name VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE UNIQUE INDEX muscle_group_categories_user_name_lower_unique
ON muscle_group_categories (user_id, lower(name));

CREATE INDEX muscle_group_categories_user_id_idx
ON muscle_group_categories(user_id);

CREATE TABLE muscle_group_category_memberships (
    muscle_group_id INTEGER NOT NULL,
    category_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    PRIMARY KEY (muscle_group_id, category_id)
);

ALTER TABLE muscle_groups
ADD CONSTRAINT muscle_groups_id_user_id_unique UNIQUE (id, user_id);

ALTER TABLE muscle_group_categories
ADD CONSTRAINT muscle_group_categories_id_user_id_unique UNIQUE (id, user_id);

ALTER TABLE muscle_group_category_memberships
ADD CONSTRAINT muscle_group_category_memberships_group_fk
FOREIGN KEY (muscle_group_id, user_id)
REFERENCES muscle_groups(id, user_id)
ON DELETE CASCADE;

ALTER TABLE muscle_group_category_memberships
ADD CONSTRAINT muscle_group_category_memberships_category_fk
FOREIGN KEY (category_id, user_id)
REFERENCES muscle_group_categories(id, user_id)
ON DELETE CASCADE;

CREATE INDEX muscle_group_category_memberships_user_id_idx
ON muscle_group_category_memberships(user_id);

CREATE INDEX muscle_group_category_memberships_category_id_idx
ON muscle_group_category_memberships(category_id);
