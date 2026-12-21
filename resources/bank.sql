-- name: bank.foroeign_keys
PRAGMA foreign_keys = ON;

-- name: bank.init
CREATE TABLE IF NOT EXIST bank_accounts (
    uuid TEXT PRIMARY KEY NOT NULL,
    pseudo TEXT NOT NULL,
    balance INTEGER NOT NULL DEFAULT 0
        CHECK(balance >= 0 AND balance <= 1000000000)
) STRICT;

-- name: bank.open_account
INSERT INTO bank_accounts (uuid, pseudo)
VALUES (:uuid, :pseudo)
ON CONFLICT(uuid) DO UPDATE SET pseudo = excluded.pseudo;

-- name: bank.balance
SELECT balance FROM bank_accounts WHERE uuid = :uuid;

-- name: bank.credit
UPDATE bank_accounts SET balance = balance + :amount
WHERE uuid = :uuid AND balance <= :remaining;

-- name: bank.debit
UPDATE bank_accounts SET balance = balance - :amount
WHERE uuid = :uuid AND balance >= :amount;

-- name bank.begin
BEGIN IMMEDIATE;

-- name: bank.commit
COMMIT;

-- name: bank.rollback
ROLLBACK;