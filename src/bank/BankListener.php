<?php

declare(strict_types=1);

namespace monpluginbank\bank;

use monpluginbank\Main;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerJoinEvent;
use Throwable;

final class BankListener implements Listener{

    public function __construct(private Main $plugin, private Bank $bank){}

    public function onJoin(PlayerJoinEvent $event): void{
        $player = $event->getPlayer();
        try{
            $this->bank->openAccount(
                $player->getUniqueId()->toString(),
                $player->getName()
            );
        }catch(Throwable $error){
            $this->plugin->getLogger()->error($error->getMessage());
            $player->sendMessage("Banque indisponible pour le moment");
        }
    }
}
