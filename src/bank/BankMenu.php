<?php

declare(strict_types=1);

namespace monpluginbank\bank;

use monpluginbank\Main;
use pocketmine\player\Player;
use Throwable;

final class BankMenu{

    public function __construct(private Main $plugin, private Bank $bank){}

    public function open(Player $player) : void {

        if(!$this->plugin->isEnabled() || !$player->isOnline()){return;}

        if(!$player->hasPermission("monpluginbank.menu")){
            $player->sendMessage("Tu n'as pas la permission d'ouvrir la banque.");
            return;
        }

        try{
            $uuid = $player->getUniqueId()->toString();
            $this->bank->openAccount($uuid, $player->getName());
            $stats = $this->bank->getAccountStats($uuid);
            $history = $this->bank->getHistory($uuid);

            $player->sendForm(new BankForm(
                $uuid,
                $stats["balance"],
                $stats["rank"],
                $stats["total"],
                $history,
                fn(Player $current) => $this->open($current)
            ));
        }catch (Throwable $error){
            $this->plugin->getLogger()->error("Menu bancaire : " . $error->getMessage());
            $player->sendMessage("Impossible d'ouvrir la banque pour le moment.");
        }
    }

}
