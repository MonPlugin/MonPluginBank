<?php

declare(strict_types=1);

namespace monpluginbank\bank;

use DomainException;
use InvalidArgumentException;
use monpluginbank\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use Throwable;

final class BankCommands{

    public function __construct(private Main $plugin, private Bank $bank){}

    public function execute(CommandSender $sender, Command $command, array $args) : bool {
        if(!$command->testPermission($sender)){return true;}

        try{
            return match($command->getName()) {
                "solde" => $this->solde($sender, $args),
                "payer" => $this->payer($sender, $args),
                "bankadmin" => $this->admin($sender, $args),
                default => false
            };
        }catch (DomainException | InvalidArgumentException $error){
            $sender->sendMessage($error->getMessage());
        }catch(Throwable $error){
            $this->plugin->getLogger()->error("Bank : " . $error->getMessage());
            $sender->sendMessage("Banque indisponible pour le moment.");
        }
        return true;
    }

    private function requirePlayer(CommandSender $sender) : Player{
        if(!$sender instanceof Player){$sender->sendMessage("Commande réservé aux joueurs.");}
        return $sender;
    }

    private function findPlayer(string $name) : Player{
        $player = $this->plugin->getServer()->getPlayerExact($name);
        if($player === null){throw new DomainException("Ce joueur doit etre connecte (pseudo complet).");}

        return $player;
    }

    private function parseAmount(string $text) : int {
        if(preg_match('/^[1-9][0-9]{0,9}$/D', $text) !== 1){
            throw new InvalidArgumentException("Ecris un entier positif sans zero initial.");
        }

        $amount = (int) $text;

        if($amount > Bank::MAX_BALANCE){
            throw new InvalidArgumentException("Montant maximum : 1000000000.");
        }
        return $amount;
    }

    private function account(Player $player) : string {
        $uuid = $player->getUniqueId()->toString();
        $this->bank->openAccount($uuid, $player->getName());
        return $uuid;
    }
}
