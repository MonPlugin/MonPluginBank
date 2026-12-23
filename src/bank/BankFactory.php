<?php

declare(strict_types=1);

namespace monpluginbank\bank;

use monpluginbank\Main;
use monpluginbank\database\Database;
use Throwable;

final class BankFactory{

    public static function create(Main $plugin) : Bank{
        $path = $plugin->getServer()->getPluginPath() . "MonPluginBedrock.sqlite";
        $base = new Database($path);

        try{
            return new Bank($base);
        }catch(Throwable $error){
            $base->close();
            throw $error;
        }
    }
}
