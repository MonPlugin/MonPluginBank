<?php

declare(strict_types=1);

namespace monpluginbank\bank;

use DomainException;
use InvalidArgumentException;
use monpluginbank\Main;
use pocketmine\player\Player;
use Throwable;

final class PaymentMenu{
    private array $pending = [];
    private int $sequence = 0;

    public function __construct(private Main $plugin, private Bank $bank, private SkinPortrait $portraits){}

    public function onlinePlayer(string $uuid) : ?Player{
        foreach ($this->plugin->getServer()->getOnlinePlayers() as $player){
            if($player->getUniqueId()->toString() === $uuid){return $player;}
        }
        return null;
    }

    private function requireAcces(Player $player) : void {
        if(!$this->plugin->isEnabled() || !$player->isOnline() || !$player->hasPermission("monpluginbank.payer")){throw new DomainException("Paiement indisponible ou permission retiree.");}
    }

    public function open(Player $player, string $name, int $amount) : void{
        $this->requireAcces($player);
        $from = $player->getUniqueId()->toString();
        unset($this->pending[$from]);
        $target = $this->bank->findRecipient($name);
        $to = $target['uuid'];
        $preview = $this->bank->previewTransfer($from, $to, $amount);
        $online = $this->onlinePlayer($to);

        if($online !== null){$this->portraits->capture($online);}

        $id = ++$this->sequence;
        $this->pending[$from] = [
            "id" => $id, "to" => $to, "amount" => $amount,
            "before" => $preview["before"], "expires" => time() + 60
        ];

        $player->sendForm(new PaymentForm(
            $from, $target["pseudo"], $amount, $preview["before"], $preview["after"], $online !== null, $this->portraits->url($to),
            fn(Player $owner, bool $send) => $this->answer($owner, $id, $send)
        ));
    }

    public function answer(Player $player, int $id, bool $send) : void{
        $from = $player->getUniqueId()->toString();
        $pending = $this->pending[$from] ?? null;

        if($pending === null || $pending["id"] !== $id){
            $player->sendMessage("Confirmation remplacee ou deja utilisee.");
            return;
        }

        unset($this->pending[$from]);

        if(!$send){
            $player->sendMessage("Virement annulee");
            return;
        }

        try{
            $this->requireAcces($player);
            if(time() >= $pending["expires"]){throw new DomainException("Confirmation expiree : relance /payer.");}

            $preview = $this->bank->previewTransfer($from, $pending["to"], $pending["amount"]);

            if($preview["before"] !== $pending["before"]){throw new DomainException("Ton solde a change : relance /payer.");}

            $this->bank->transfer($from, $pending["to"], $pending["amount"], $pending["before"]);

        }catch (DomainException | InvalidArgumentException $error){
            $player->sendMessage($error->getMessage());
            return;
        }catch(Throwable $error){
            $this->plugin->getLogger()->$error("Virement : " . $error->getMessage());
            $player->sendMessage("Echec du paiement. Consulte /solde avant de reessayer.");
            return;
        }

        $player->sendMessage("Envoye : " . $pending["amount"] . " € a " . $preview["target"]["pseudo"] . ".");
        $this->onlinePlayer($pending["to"])?->sendMessage("Recu : " . $pending['amount'] . " pieces de " . $player->getName());
    }

    public function cancelFor(Player $player) : void{
        unset($this->pending[$player->getUniqueId()->toString()]);
    }
}
