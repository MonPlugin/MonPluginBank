<?php

declare(strict_types=1);

namespace monpluginbank\bank;

use Closure;
use pocketmine\form\Form;
use pocketmine\form\FormValidationException;
use pocketmine\player\Player;

final class PaymentForm implements Form
{
    private bool $answered = false;

    public function  __construct(private string $owner, private string $name, private int $amount, private int $before, private int $after, private bool $online, private string $portrait, private Closure $reply){}

    public function jsonSerialize() : array{
        $summary = "MON SOLDE\n" . self::money($this->before) .
            "\n\nVIREMENT\n- " . self::money($this->amount) .
            "\n\nAPRES L'ENVOI\n" . self::money($this->after);
        $name = preg_replace('/\x{00a7}./u', '', $this->name) ?? "Joueur";
        $name = preg_replace('/[\x00-\x1f\x7f]/', '', $name) ?? "Joueur";
        $status = $this->online ? "MPB_ON|" : "MPB_OFF|";
        $target = ["text" => $status . $name .
            ($this->portrait === "" ? "\nSkin indisponible" : "")];
        if($this->portrait !== ""){
            $target["image"] = ["type" => "url", "data" => $this->portrait];
        }
        return [
            "type" => "form",
            "title" => "CONFIRMER VIREMENT",
            "content" => "Verifier avant d'envoyer - expire dans 60 s",
            "buttons" => [
                ["text" => "MPB_SEND|ENVOYER"],
                ["text" => "MPB_CANCEL|ANNULER"],
                ["text" => "MPB_SUMMARY|" . $summary],
                $target
            ]
        ];
    }

    private static function money(int $value) : string {return number_format($value, 0, ",", " ") . " €";}

    public function handleResponse(Player $player, $data) : void {
        if($player->getUniqueId()->toString() !== $this->owner){throw new FormValidationException("Mauvais proprietaire.");}
        if($data !== null && (!is_int($data) || $data < 0 || $data > 3)){throw new FormValidationException("Reponse invalide.");}
        if($this->answered || $data === 2 || $data === 3){return;}

        $this->answered = true;
        ($this->reply)($player, $data === 0);
    }

}
