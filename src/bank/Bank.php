<?php

declare(strict_types=1);

namespace monpluginbank\bank;

use DomainException;
use InvalidArgumentException;
use monpluginbank\database\Database;
use RuntimeException;
use Throwable;

final class Bank{
    public const MAX_BALANCE = 1_000_000_000;

    public function __construct(private Database $base){
        $this->createTables();
    }

    private function createTables(): void{
        $this->base->execute(
            "CREATE TABLE IF NOT EXISTS bank_accounts (" .
            "uuid TEXT PRIMARY KEY NOT NULL, pseudo TEXT NOT NULL, " .
            "balance INTEGER NOT NULL DEFAULT 0, " .
            "CHECK(balance >= 0 AND balance <= 1000000000)) STRICT"
        );

        $this->base->execute(
            "CREATE TABLE IF NOT EXISTS bank_history (" .
            "id INTEGER PRIMARY KEY, account_uuid TEXT NOT NULL REFERENCES bank_accounts(uuid), " .
            "other_uuid TEXT NOT NULL REFERENCES bank_accounts(uuid), " .
            "other_name TEXT NOT NULL, " .
            "direction TEXT NOT NULL CHECK(direction IN ('sent', 'received')), " .
            "amount INTEGER NOT NULL CHECK (amount > 0 AND amount <= 1000000000), " .
            "created_at INTEGER NOT NULL) STRICT"
        );
        $this->base->execute(
            "CREATE INDEX IF NOT EXISTS bank_history_account_date " .
            "ON bank_history(account_uuid, created_at DESC, id DESC)"
        );
        $this->base->execute(
            "CREATE INDEX IF NOT EXISTS bank_accounts_balance ON bank_accounts(balance)"
        );
    }

    public function openAccount(string $uuid, string $pseudo) : void{
        $this->base->execute(
            "INSERT INTO bank_accounts (uuid, pseudo) VALUES (:uuid, :pseudo) " .
            "ON CONFLICT(uuid) DO UPDATE SET pseudo = excluded.pseudo",
            [":uuid" => $uuid, ":pseudo" => $pseudo]
        );
    }


    public function getBalance(string $uuid) : int {
        $rows = $this->base->select("SELECT balance FROM bank_accounts WHERE uuid = :uuid", [":uuid" => $uuid]);

        if($rows === []){
            throw new DomainException("Compte introuvable");
        }

        return (int) $rows[0]['balance'];
    }

    public function validateAmount (int $amount) : void {
        if($amount < 1 || $amount > self::MAX_BALANCE){
            throw new InvalidArgumentException("Montant autorise : 1 a 1000000000.");
        }
    }

    public function credit(string $uuid, int $amount) : bool {
        $this->validateAmount($amount);

        $changed = $this->base->execute(
            "UPDATE bank_accounts SET balance = balance + :amount " . "WHERE uuid = :uuid AND balance <= :remaining",
            [":uuid" => $uuid, ":amount" => $amount, ":remaining" => self::MAX_BALANCE - $amount]
        );

        return $changed === 1;
    }

    public function debit(string $uuid, int $amount) : bool {
        $this->validateAmount($amount);

        $changed = $this->base->execute(
            "UPDATE bank_accounts SET balance = balance - :amount " . "WHERE uuid = :uuid AND balance >= :amount",
            [":uuid" => $uuid, ":amount" => $amount]
        );

        return $changed === 1;
    }

    private function recordTransfer (string $from, string $to, int $amount) : void {
        $changed = $this->base->execute(
            "INSERT INTO bank_history " .
            "(account_uuid, other_uuid, other_name, direction, amount, created_at) " .
            "SELECT :from, :to, pseudo, 'sent', :amount, :created " .
            "FROM bank_accounts WHERE uuid = :to UNION ALL " .
            "SELECT :to, :from, pseudo, 'received', :amount, :created " .
            "FROM bank_accounts WHERE uuid = :from", [
                ":from" => $from,
                ":to" => $to,
                ":amount" => $amount,
                ":created" => time()
            ]
        );
        if($changed !== 2){throw new RuntimeException("Historique du virement incomplet");}
    }

    public function transfer(string $from, string $to, int $amount, ?int $expectedBalance = null) : void {

        $this->validateAmount($amount);

        if($from === $to){throw new DomainException("Tu ne peux pas te payer toi-meme.");}

        $this->base->execute("BEGIN IMMEDIATE");

        try{
            if($expectedBalance !== null && $this->getBalance($from) !== $expectedBalance){throw new DomainException("Ton solde a change : relance /payer.");}
            if(!$this->debit($from, $amount)){throw new DomainException("Solde insuffisant ou compte source absent.");}
            if(!$this->credit($to, $amount)){throw new DomainException("Compte destinataire absent ou plafond atteint.");}

            $this->recordTransfer($from, $to, $amount);
            $this->base->execute("COMMIT");
        }catch (Throwable $error){
            try {
                $this->base->execute("ROLLBACK");
            }catch (Throwable $error){
                throw new RuntimeException("Annulation SQL impossible : " . $rollbackError->getMessage(), 0, $error);
            }
            throw $error;
        }
    }

    public function getHistory(string $uuid) : array {
        return $this->base->select(
            "SELECT other_name, direction, amount, created_at FROM bank_history " .
            "WHERE account_uuid = :uuid ORDER BY created_at DESC, id DESC LIMIT 10",
            [":uuid" => $uuid]
        );
    }

    public function getAccountStats(string $uuid) : array {
        $rows = $this->base->select(
            "SELECT me.balance, 1 + (SELECT COUNT(*) FROM bank_accounts richer WHERE  richer.balance > me.balance) AS rank, (SELECT COUNT(*) FROM bank_accounts) AS total FROM bank_accounts me WHERE me.uuid = :uuid",
            [":uuid" => $uuid]
        );

        if($rows === []){throw new DomainException("Compte introuvable.");}

        return[
            "balance" => $rows[0]['balance'],
            "rank" => $rows[0]['rank'],
            "total" => $rows[0]['total']
        ];
    }

    public function findRecipient(string $pseudo) : array {
        $rows = $this->base->select(
            "SELECT uuid, pseudo, balance FROM bank_accounts " .
            "WHERE pseudo = :pseudo COLLATE NOCASE LIMIT 2",
            [":pseudo" => $pseudo]
        );

        if(count($rows) !== 1){throw new DomainException("Compte absent ou pseudo ambigu dans la BDD.");}

        return $rows[0];
    }

    public function getAccount(string $uuid) : array {
        $rows = $this->base->select(
            "SELECT uuid, pseudo, balance FROM bank_accounts WHERE uuid = :uuid",
            [":uuid" => $uuid]
        );
        if($rows === []){throw new DomainException("Compte introuvable.");}

        return $rows[0];
    }

    public function previewTransfer(string $from, string $to, int $amount) : array {
        $this->validateAmount($amount);
        if($from === $to){throw new DomainException("Tu ne peux pas te payer toi-meme.");}

        $source = $this->getAccount($from);
        $target = $this->getAccount($to);

        if($source['balance'] < $amount){throw new DomainException("Solde insuffisant.");}

        if($target['balance'] > self::MAX_BALANCE - $amount){throw new DomainException("Le destinataire atteindrait le plafond.");}

        return [
            "before" => (int) $source['balance'],
            "after" => (int) $source['balance'] - $amount,
            "target" => $target
        ];
    }

    public function getBase() : Database {return $this->base;}
}
