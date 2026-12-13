CONNECT ledger/ledger@//localhost:1521/FREEPDB1

CREATE TABLE accounts (
    id        VARCHAR2(16)  PRIMARY KEY,
    owner     VARCHAR2(100) NOT NULL,
    currency  CHAR(3)       NOT NULL,
    balance   NUMBER(19)    DEFAULT 0 NOT NULL CHECK (balance >= 0)
);

CREATE TABLE transactions (
    id             NUMBER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    account_id     VARCHAR2(16)  NOT NULL REFERENCES accounts(id),
    kind           VARCHAR2(10)  NOT NULL,
    amount         NUMBER(19)    NOT NULL,
    balance_after  NUMBER(19)    NOT NULL,
    note           VARCHAR2(200),
    created_at     TIMESTAMP     DEFAULT SYSTIMESTAMP NOT NULL
);
