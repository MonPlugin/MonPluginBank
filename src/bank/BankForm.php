<?php

declare(strict_types=1);

namespace monpluginbank\bank;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use pocketmine\form\Form;
use pocketmine\form\FormValidationException;
use pocketmine\player\Player;

final class BankForm implements Form{

    public function __construct(private string $ownerUuid, private int $balance, private int $rank, private int $accountCount, private array $history, private Closure $refresh){}

    public function jsonSerialize() : array{
        return [
            "type" => "form",
            "title" => "§l§6MA BANQUE§r",
            "content" => $this->buildContent(),
            "buttons" => [
                ["text" => "§l§aACTUALISER§r\n§7Recharger mon compte"],
                ["text" => "§l§8FERMER§r\n§7Revenir au jeu"]
            ]
        ];
    }

    private function buildContent() : string{
        $content = "§7MON COMPTE\n§l§b" . $this->money($this->balance) . "§r\n";
        $content .= "§7CLASSEMENT SERVEUR : §e#" . $this->rank;
        $content .= "§7 / " . $this->accountCount . " comptes§r\n";
        $content .= "§8------------------------\n";
        $content .= "§l§6MES 10 DERNIERS VIREMENTS§r\n";
        if($this->history === []){
            return $content . "\n§7Aucun virement pour le moment.\n";
        }
        foreach($this->history as $row){
            $sent = $row["direction"] === "sent";
            $color = $sent ? "§c" : "§a";
            $label = $sent ? "ENVOYE A " : "RECU DE ";
            $sign = $sent ? "-" : "+";
            $name = $this->safeName((string) $row["other_name"]);
            $content .= "\n" . $color . $sign . $this->money((int) $row["amount"]);
            $content .= "§r\n§f" . $label . $name;
            $content .= "§r\n§8" . $this->formatDate((int) $row["created_at"]) . "\n";
        }
        return $content;
    }

    private function money(int $amount) : string{
        return number_format($amount, 0, ",", " ") . " €";
    }

    private function formatDate(int $timestamp) : string{
        $date = new DateTimeImmutable("@" . $timestamp);
        return $date->setTimezone(new DateTimeZone("Europe/Paris"))->format("d/m/Y H:i");
    }

    private function safeName(string $name) : string{
        $name = preg_replace('/§./u', '', $name) ?? "Joueur";
        return preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? "Joueur";
    }

    public function handleResponse(Player $player, $data) : void  {
        if($data === null){return;}

        if($player->getUniqueId()->toString() !== $this->ownerUuid){throw new FormValidationException("Ce formulaire ne t'appartient pas");}

        if(!is_int($data || !in_array($data,[0, 1], true))){throw new FormValidationException("Bouton bancaire invalide");}

        if($data === 0){($this->refresh)($player);}
    }
}
