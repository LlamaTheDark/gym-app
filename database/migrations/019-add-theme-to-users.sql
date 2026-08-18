ALTER TABLE users
ADD COLUMN theme VARCHAR(16) NOT NULL DEFAULT 'classic';

ALTER TABLE users
ADD CONSTRAINT users_theme_check CHECK (theme IN ('classic', 'neovim'));
