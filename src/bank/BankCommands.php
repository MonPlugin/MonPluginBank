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

    public function __construct(private Main $plugin, private Bank $bank, private BankMenu $menu){}

    public function execute(CommandSender $sender, Command $command, array $args) : bool {
        if(!$command->testPermission($sender)){return true;}

        try{
            return match($command->getName()) {
                "solde" => $this->solde($sender, $args),
                "payer" => $this->payer($sender, $args),
                "bankadmin" => $this->admin($sender, $args),
                "banque" => $this->openMenu($sender, $args),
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
        if(!$sender instanceof Player){throw new DomainException("Commande réservée aux joueurs.");}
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

    private function solde(CommandSender $sender, array $args) : bool {
        if($args !== []){return false;}

        $player = $this->requirePlayer(($sender));
        $balance = $this->bank->getBalance($this->account($player));
        $player->sendMessage("§6Solde : §b" . $balance . " §6€");

        return true;
    }

    private function payer(CommandSender $sender, array $args) : bool {
        if(count($args) < 2){return false;}

        $player = $this->requirePlayer(($sender));
        $amount = $this->parseAmount(array_pop($args));
        $target = $this->findPlayer(implode(" ", $args));

        $this->bank->transfer($this->account($player), $this->account($target), $amount);

        $player->sendMessage("Envoye : " . $amount . " pieces a " . $target->getName());
        $target->sendMessage("Recu : " . $amount . " pieces de " . $player->getName());

        return true;
    }

    public function admin(CommandSender $sender, array $args) : bool {
        if(count($args) < 3){return false;}

        $action = array_shift($args);

        if(!in_array($action, ["add", "remove"], true)){return false;}

        $amount = $this->parseAmount(array_pop($args));
        $target = $this->findPlayer(implode(" ", $args));
        $uuid = $this->account($target);
        $success = $action === "add" ? $this->bank->credit($uuid, $amount) : $this->bank->debit($uuid, $amount);

        if(!$success){throw new DomainException("Refuse : solde insuffisant ou plafond atteint.");}

        $balance = $this->bank->getBalance($uuid);
        $sender->sendMessage("Operation effectuee. Solde de " . $target->getName() . " : " . $balance);
        $target->sendMessage("Nouveau solde : " . $balance . " pieces.");

        return true;    
    }

    private function openMenu(CommandSender $sender, array $args) : bool {
        if($args !== []){return false;}

        $this->menu->open($this->requirePlayer($sender));
        return true;
    }
}
