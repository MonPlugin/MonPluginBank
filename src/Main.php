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
    private ?BankCommands $commands = null;
    private ?BankListener $listener = null;

    protected function onEnable() : void{
        $this->getLogger()->info("MonPluginBank est bien activé !!");

        try {
            $path = $this->getServer()->getPluginPath() . "MonPlugin.sqlite";
            $this->base = new Database($path);
            $schema = file_get_contents($this->getResourcePath("bank.sql"));

            if($schema === false){throw new RuntimeException("Lecture de bank.sql impossible");}

            $this->bank = new Bank($this->base, $schema);
            $this->commands = new BankCommands($this, $this->bank);
            $listener = new BankListener($this, $this->bank);
            $this->getServer()->getPluginManager()->registerEvents($listener, $this);
            foreach ($this->getServer()->getOnlinePlayers() as $player) {
                $this->bank->openAccount(
                    $player->getUniqueId()->toString(),
                    $player->getName()
                );
            }
        }catch(Throwable $error){
            $this->getLogger()->error($error->getMessage());
            $this->getServer()->getPluginManager()->disablePlugin($this);
        }
    }

    public function getBase() : Database {
        if($this->base === null){throw new RuntimeException("MonPluginBank n'est pas pret");}
        return $this->base;
    }

    public function getBank() : Bank {
        if($this->bank === null){throw new RuntimeException("MonPluginBank n'est pas pret");}
        return $this->bank;
    }

    public function onCommand(CommandSender $sender, Command $command, string $label, array $args) : bool{
        if($this->commands === null){throw new RuntimeException("MonPluginBank n'est pas pret"); return true;}

        return $this->commands->execute($sender, $command, $args);
    }

    protected function onDisable() : void{
        $this->commands = null;
        $this->bank = null;
        $this->base?->close();
        $this->base = null;

    }
}
