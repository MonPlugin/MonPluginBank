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
        try{
            $this->getLogger()->info("MonPluginBank");
        }catch(Throwable $error){
            $this->getLogger()->error($error->getMessage());
            $this->getServer()->getPluginManager()->disablePlugin($this);
        }
    }

    public function getBase() : Database{
        if($this->base === null){
            throw new RuntimeException("MonPluginBank n'est pas pret");
        }
        return $this->base;
    }

    protected function onDisable() : void{
        // La connexion partagee est fermee uniquement par MonPluginBDD.
        $this->base = null;
    }
}
