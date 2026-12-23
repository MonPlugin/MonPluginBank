<?php

declare(strict_types=1);

namespace monpluginbank;

use monpluginbank\bank\Bank;
use monpluginbank\bank\BankCommands;
use monpluginbank\bank\BankFactory;
use monpluginbank\bank\BankListener;
use monpluginbank\bank\BankMenu;
use monpluginbank\database\Database;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\plugin\PluginBase;
use RuntimeException;
use Throwable;

final class Main extends PluginBase{

    private ?Database $base = null;
    private ?Bank $bank = null;
    private ?BankCommands $commands = null;

    protected function onEnable() : void{
        try{
            $this->bank = BankFactory::create($this);
            $this->base = $this->bank->getBase();
            $menu = new BankMenu($this, $this->bank);
            $this->commands = new BankCommands($this, $this->bank, $menu);

            $this->getServer()->getPluginManager()->registerEvents(
                new BankListener($this, $this->bank),
                $this
            );

            foreach($this->getServer()->getOnlinePlayers() as $player){
                $this->bank->openAccount(
                    $player->getUniqueId()->toString(),
                    $player->getName()
                );
            }

            $this->getLogger()->info("MonPluginBank est bien activé !");
        }catch(Throwable $error){
            $this->getLogger()->error($error->getMessage());
            $this->getServer()->getPluginManager()->disablePlugin($this);
        }
    }

    public function getBase() : Database{
        if($this->base === null){
            throw new RuntimeException("MonPluginBank n'est pas prêt");
        }

        return $this->base;
    }

    public function getBank() : Bank{
        if($this->bank === null){
            throw new RuntimeException("MonPluginBank n'est pas prêt");
        }

        return $this->bank;
    }

    public function onCommand(
        CommandSender $sender,
        Command $command,
        string $label,
        array $args
    ) : bool{
        if($this->commands === null){
            $sender->sendMessage("Banque indisponible pour le moment.");
            return true;
        }

        return $this->commands->execute($sender, $command, $args);
    }

    protected function onDisable() : void{
        $this->commands = null;
        $this->bank = null;

        $this->base?->close();
        $this->base = null;
    }
}
