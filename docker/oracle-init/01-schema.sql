CONNECT ledger/ledger@//localhost:1521/FREEPDB1

CREATE TABLE accounts (
    id        VARCHAR2(16)  PRIMARY KEY,
    owner     VARCHAR2(100) NOT NULL,
    currency  CHAR(3)       NOT NULL,
    balance   NUMBER(19)    DEFAULT 0 NOT NULL CHECK (balance >= 0)
);
