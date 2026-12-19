<?php

declare(strict_types=1);

namespace monpluginbank;

use monpluginbdd\Main as BddPlugin;
use monpluginbdd\database\Database;
use pocketmine\plugin\PluginBase;
use RuntimeException;
use Throwable;

final class Main extends PluginBase{
    private ?Database $base = null;

    protected function onEnable() : void{
        $this->getLogger()->info("MonPluginBank est bien activé !!");
    }

    protected function onDisable() : void{
        // La connexion partagee est fermee uniquement par MonPluginBDD.
        $this->base = null;
    }
}
