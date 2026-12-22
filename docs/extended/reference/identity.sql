-- One independent schema per site. Provision once with a setup account.
CREATE TABLE identities (
    subject CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    username VARCHAR(40) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) CHARACTER SET ascii NOT NULL,
    active TINYINT NOT NULL DEFAULT 0,
    verified TINYINT NOT NULL DEFAULT 0,
    birth_date DATE NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE member_links (
    issuer VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    subject CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    member_id INT UNSIGNED NOT NULL UNIQUE,
    joined BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (issuer, subject),
    FOREIGN KEY (subject) REFERENCES identities(subject)
) ENGINE=InnoDB;
