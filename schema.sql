-- BurnSlip: zero-knowledge one-time secret store.
-- The server only ever holds ciphertext it cannot decrypt (the AES key lives in the
-- recipient's URL fragment and never reaches us). IV is non-secret by design.

-- Upgrading a database from before 2.3.0? Run this first, as an admin user:
--   ALTER TABLE secrets ADD COLUMN proof CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL DEFAULT NULL;
CREATE TABLE IF NOT EXISTS secrets (
    id             VARCHAR(32)  NOT NULL,
    ciphertext     MEDIUMTEXT   NOT NULL,            -- base64 AES-GCM ciphertext (+ auth tag)
    iv             VARCHAR(32)  NOT NULL,            -- base64 12-byte GCM nonce (not secret)
    has_passphrase TINYINT(1)   NOT NULL DEFAULT 0,
    created_at     INT UNSIGNED NOT NULL,
    expires_at     INT UNSIGNED NOT NULL,
    proof          CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL DEFAULT NULL, -- hash of the link's proof; NULL on links made before 2.3.0
    PRIMARY KEY (id),
    KEY idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
    ip           VARCHAR(45)  NOT NULL,
    window_start INT UNSIGNED NOT NULL,
    count        INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (ip, window_start),
    KEY idx_window (window_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stats (
    k VARCHAR(32)         NOT NULL,
    v BIGINT UNSIGNED     NOT NULL DEFAULT 0,
    PRIMARY KEY (k)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
