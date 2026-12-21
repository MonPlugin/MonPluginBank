<?php

declare(strict_types=1);

namespace monpluginbank;

use monpluginbank\bank\Bank;
use monpluginbank\bank\BankCommands;
use monpluginbank\bank\BankListener;
use monpluginbank\database\Database;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\plugin\PluginBase;
use RuntimeException;
use Throwable;

final class Main extends PluginBase{
    private ?Database $base = null;

    protected function onEnable() : void{
        $this->getLogger()->info("MonPluginBank est bien activé !!");
    }

    protected function onDisable() : void{
        // A completer avec le nettoyage du cours.
        $this->base = null;
    }
}
