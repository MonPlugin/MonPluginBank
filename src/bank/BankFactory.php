<?php

namespace monpluginbank\bank;

use monpluginbank\Main;
use monpluginbank\database\Database;
use RuntimeException;
use Throwable;

final class BankFactory{

    public static function create(Main $plugin) : Bank{
        $path = $plugin->getServer()->getPluginPath() . "MonPluginBedrock.sqlite";
        $base = new Database($path);

        try{
            $schema = file_get_contents($plugin->getResourcePath("bank.sql"));

            if($schema === false){
                throw new RuntimeException("Lecture de bank.sql impossible");
            }

            return new Bank($base, $schema);
        }catch(Throwable $error){
            $base->close();
            throw $error;
        }
    }
}