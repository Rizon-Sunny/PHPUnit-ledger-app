-- SQLite version of docker/oracle-init/01-schema.sql, for tests only.
-- Change both files together.
-- SQLite ignores column lengths, so the CHECK on id stands in for VARCHAR2(16).

CREATE TABLE accounts (
    id        TEXT    PRIMARY KEY CHECK (length(id) <= 16),
    owner     TEXT    NOT NULL,
    currency  TEXT    NOT NULL,
    balance   INTEGER NOT NULL DEFAULT 0 CHECK (balance >= 0)
);

CREATE TABLE transactions (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    account_id     TEXT    NOT NULL REFERENCES accounts(id),
    kind           TEXT    NOT NULL,
    amount         INTEGER NOT NULL,
    balance_after  INTEGER NOT NULL,
    note           TEXT,
    created_at     TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
);
