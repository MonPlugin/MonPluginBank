<?php

declare(strict_types=1);

namespace monpluginbank\database;

use InvalidArgumentException;
use RuntimeException;
use SQLite3;
use SQLite3Stmt;
use Throwable;

final class Database{
    private ?SQLite3 $connection = null;

    public function __construct(string $path){
        $this->connection = new SQLite3($path);
        try{
            $this->connection->enableExceptions(true);
            $this->connection->busyTimeout(100);
            $this->connection->exec("PRAGMA foreign_keys = ON");
        }catch(Throwable $error){
            $this->close();
            throw $error;
        }
    }

    private function prepare(string $sql, array $parameters) : SQLite3Stmt
    {
        if ($this->connection === null) {
            throw new RuntimeException("La base est fermee");
        }
        $statement = $this->connection->prepare($sql);
        if ($statement === false) {
            throw new RuntimeException("Preparation SQL impossible");
        }
        try {
            foreach ($parameters as $name => $value) {
                $type = match (true) {
                    is_int($value) => SQLITE3_INTEGER,
                    is_float($value) => SQLITE3_FLOAT,
                    is_string($value) => SQLITE3_TEXT,
                    $value === null => SQLITE3_NULL,
                    default => throw new InvalidArgumentException("Type SQL invalide")
                };
                if (!is_string($name) || !str_starts_with($name, ":")) {
                    throw new InvalidArgumentException("Utiliser un parametre nomme :nom");
                }
                if (!$statement->bindValue($name, $value, $type)) {
                    throw new RuntimeException("Liaison de parametre impossible");
                }
            }
            return $statement;
        } catch (Throwable $error) {
            $statement->close();
            throw $error;
        }
    }

    public function execute(string $sql, array $parameters = []) : int {
        $statement = $this->prepare($sql, $parameters);

        try{
            $result = $statement->execute();

            if($result === false){throw new RuntimeException("Execution SQL impossible");}

            $result->finalize();

            return $this->connection->changes();
        } finally {
            $statement->close();
        }
    }

    public function select(string $sql, array $parameters = []) : array {
        $statement = $this->prepare($sql, $parameters);

        try{
            $result = $statement->execute();
            if($result === false){throw new RuntimeException("Execution SQL impossible");}

            try{
                $rows = [];
                while(($row = $result->fetchArray(SQLITE3_ASSOC)) !== false){
                    $rows[] = $row;
                }
                return $rows;
            } finally {
                $result->finalize();
            }
        } finally {
            $statement->close();
        }

        return $rows;
    }

    public function close() : void {
        $this->connection?->close();
        $this->connection = null;
    }
}