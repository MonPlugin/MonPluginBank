CREATE TABLE IF NOT EXIST bank_accounts (
    uuid TEXT PRIMARY KEY NOT NULL,
    pseudo TEXT NOT NULL,
    balance INTEGER NOT NULL DEFAULT 0
        CHECK(balance >= 0 AND balance <= 1000000000)
) STRICT;