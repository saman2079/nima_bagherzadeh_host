-- MySQL 5.7+ / MariaDB 10.3+. Safe to run again: existing tables are left untouched
-- (so changing a table later needs its own ALTER TABLE).
-- All DATETIME values are UTC. JSON is kept as text to behave the same on MySQL and MariaDB.
-- The setup page splits this file on ";" at the end of a line.

CREATE TABLE IF NOT EXISTS posts (
    id              INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    slug            VARCHAR(191)      CHARACTER SET ascii NOT NULL,
    title           VARCHAR(200)      NOT NULL,
    excerpt         VARCHAR(400)      NOT NULL DEFAULT '',
    cover_url       TEXT              NULL,
    tone            TINYINT UNSIGNED  NOT NULL DEFAULT 0,
    tags            TEXT              NOT NULL,
    body            MEDIUMTEXT        NOT NULL,
    reading_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    status          ENUM('DRAFT', 'PUBLISHED') NOT NULL DEFAULT 'DRAFT',
    published_at    DATETIME          NULL,
    created_at      DATETIME          NOT NULL,
    updated_at      DATETIME          NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY posts_slug (slug),
    KEY posts_status_published (status, published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Video ids are strings so that /watch/<id> links of the old site keep working.
CREATE TABLE IF NOT EXISTS videos (
    id           VARCHAR(40)       CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    title        VARCHAR(200)      NOT NULL,
    description  TEXT              NOT NULL,
    duration_sec INT UNSIGNED      NOT NULL DEFAULT 0,
    poster_url   TEXT              NULL,
    tone         TINYINT UNSIGNED  NOT NULL DEFAULT 0,
    provider     VARCHAR(20)       NOT NULL,
    provider_id  VARCHAR(100)      NOT NULL,
    embed_url    TEXT              NULL,
    qualities    TEXT              NULL,
    is_published TINYINT(1)        NOT NULL DEFAULT 1,
    created_at   DATETIME          NOT NULL,
    updated_at   DATETIME          NOT NULL,
    PRIMARY KEY (id),
    KEY videos_published_created (is_published, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ordered series of videos attached to an article.
CREATE TABLE IF NOT EXISTS post_videos (
    post_id  INT UNSIGNED      NOT NULL,
    video_id VARCHAR(40)       CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (post_id, video_id),
    KEY post_videos_order (post_id, position),
    CONSTRAINT post_videos_post  FOREIGN KEY (post_id)  REFERENCES posts (id)  ON DELETE CASCADE,
    CONSTRAINT post_videos_video FOREIGN KEY (video_id) REFERENCES videos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
    name       VARCHAR(50) CHARACTER SET ascii NOT NULL,
    value      MEDIUMTEXT  NOT NULL,
    updated_at DATETIME    NOT NULL,
    PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Who is sitting in the cinema hall right now (stage 5).
CREATE TABLE IF NOT EXISTS presence (
    video_id   VARCHAR(40)      CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    visitor_id VARCHAR(64)      CHARACTER SET ascii NOT NULL,
    seat       TINYINT UNSIGNED NOT NULL,
    color      CHAR(7)          CHARACTER SET ascii NOT NULL,
    last_seen  DATETIME         NOT NULL,
    PRIMARY KEY (video_id, visitor_id),
    UNIQUE KEY presence_seat (video_id, seat),
    KEY presence_seen (video_id, last_seen),
    CONSTRAINT presence_video FOREIGN KEY (video_id) REFERENCES videos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admins (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email         VARCHAR(191) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY admins_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Failed logins of the last minutes, to slow down password guessing.
CREATE TABLE IF NOT EXISTS login_attempts (
    ip           VARCHAR(45) CHARACTER SET ascii NOT NULL,
    attempted_at DATETIME    NOT NULL,
    KEY login_attempts_ip (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
