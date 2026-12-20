-- Индивидуальное задание № 2. Схема сохранена из ИЗ1.
-- Проектная схема данных для PostgreSQL 14+.
-- Обязательность >= 1 дополнительной фотографии до публикации
-- проверяется приложением в транзакции, а не простым CHECK в БД.

CREATE TABLE app_user (
    id BIGSERIAL PRIMARY KEY,
    email VARCHAR(254) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(10) NOT NULL DEFAULT 'user',
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_app_user_role CHECK (role IN ('user', 'admin')),
    CONSTRAINT chk_app_user_email_not_empty CHECK (length(btrim(email)) > 0)
);
CREATE UNIQUE INDEX uq_app_user_email_ci ON app_user (lower(email));

CREATE TABLE region (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(120) NOT NULL UNIQUE,
    slug VARCHAR(140) NOT NULL UNIQUE,
    CONSTRAINT chk_region_name CHECK (length(btrim(name)) BETWEEN 2 AND 120),
    CONSTRAINT chk_region_slug CHECK (slug ~ '^[a-z0-9]+(-[a-z0-9]+)*$')
);

CREATE TABLE category (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(120) NOT NULL UNIQUE,
    CONSTRAINT chk_category_name CHECK (length(btrim(name)) BETWEEN 2 AND 100),
    CONSTRAINT chk_category_slug CHECK (slug ~ '^[a-z0-9]+(-[a-z0-9]+)*$')
);

CREATE TABLE attraction (
    id BIGSERIAL PRIMARY KEY,
    region_id BIGINT NOT NULL REFERENCES region(id) ON DELETE RESTRICT,
    category_id BIGINT NOT NULL REFERENCES category(id) ON DELETE RESTRICT,
    author_id BIGINT REFERENCES app_user(id) ON DELETE SET NULL,
    name VARCHAR(160) NOT NULL,
    slug VARCHAR(180) NOT NULL UNIQUE,
    latitude NUMERIC(9, 6) NOT NULL,
    longitude NUMERIC(9, 6) NOT NULL,
    description TEXT NOT NULL,
    preview_path VARCHAR(255) NOT NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'pending',
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_attraction_name CHECK (length(btrim(name)) BETWEEN 3 AND 160),
    CONSTRAINT chk_attraction_slug CHECK (slug ~ '^[a-z0-9]+(-[a-z0-9]+)*$'),
    CONSTRAINT chk_attraction_lat CHECK (latitude BETWEEN -90 AND 90),
    CONSTRAINT chk_attraction_lon CHECK (longitude BETWEEN -180 AND 180),
    CONSTRAINT chk_attraction_desc CHECK (length(btrim(description)) BETWEEN 50 AND 10000),
    CONSTRAINT chk_attraction_preview CHECK (length(btrim(preview_path)) > 0),
    CONSTRAINT chk_attraction_status CHECK (status IN ('pending', 'published', 'rejected'))
);
CREATE INDEX idx_attraction_catalog ON attraction(status, region_id, category_id);

CREATE TABLE attraction_photo (
    id BIGSERIAL PRIMARY KEY,
    attraction_id BIGINT NOT NULL REFERENCES attraction(id) ON DELETE CASCADE,
    file_path VARCHAR(255) NOT NULL,
    alt_text VARCHAR(180) NOT NULL,
    sort_order INTEGER NOT NULL DEFAULT 0,
    CONSTRAINT chk_photo_path CHECK (length(btrim(file_path)) > 0),
    CONSTRAINT chk_photo_alt CHECK (length(btrim(alt_text)) BETWEEN 1 AND 180),
    CONSTRAINT chk_photo_order CHECK (sort_order >= 0)
);
CREATE INDEX idx_attraction_photo_order ON attraction_photo(attraction_id, sort_order, id);

CREATE TABLE favorite (
    user_id BIGINT NOT NULL REFERENCES app_user(id) ON DELETE CASCADE,
    attraction_id BIGINT NOT NULL REFERENCES attraction(id) ON DELETE CASCADE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, attraction_id)
);

-- Примеры справочников (необязательные демонстрационные данные):
INSERT INTO region(name, slug) VALUES
 ('Крым', 'krym'), ('Кавказ', 'kavkaz')
ON CONFLICT (slug) DO NOTHING;

INSERT INTO category(name, slug) VALUES
 ('Горы', 'gory'), ('Водопады', 'vodopady'),
 ('Пещеры', 'peshchery'), ('Перевалы', 'perevaly'),
 ('Речные пороги', 'rechnye-porogi')
ON CONFLICT (slug) DO NOTHING;
