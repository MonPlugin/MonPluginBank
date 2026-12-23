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
    // Ajoute ici le constructeur et les methodes du cours.

    public function jsonSerialize() : array{
        // Remplace ce corps par celui du cours.
        throw new \LogicException("BankForm : jsonSerialize reste a completer");
    }

    public function handleResponse(Player $player, $data) : void{
        // Ajoute ici le traitement des boutons du cours.
    }
}
