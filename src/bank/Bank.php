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

    public function __construct(private Database $base, string $schema){
        $this->base->execute($schema);
    }

    public function openAccount(string $uuid, string $pseudo) : void {
        $this->base->execute(
            "INSERT INTO bank_accounts (uuid, pseudo) VALUES (:uuid, :pseudo) " . "ON CONFLICT(uuid) DO UPDATE SET pseudo = excluded.pseudo",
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

    public function transfer(string $from, string $to, int $amount) : void {
        $this->validateAmount($amount);

        if($from === $to){
            throw new DomainException("Tu ne peux pas te payer toi-meme.");
        }

        $this->base->execute("BEGIN IMMEDIATE");

        try{
            if(!$this->debit($from, $amount)){
                throw new DomainException("Solde insuffisant ou compte source absent.");
            }
            if(!$this->credit($to, $amount)){
                throw new DomainException("Compte destinataire absent ou plafond atteint.");
            }
            $this->base->execute("COMMIT");
        }catch(Throwable $error){
            try{
                $this->base->execute("ROLLBACK");
            }catch (Throwable $rollbackError) {
                throw new RuntimeException(
                    "Annulation SQL impossible : " . $rollbackError->getMessage(),
                    0,
                    $error
                );
            }

            throw $error;
        }
    }

    public function getBase() : Database {return $this->base;}
}
