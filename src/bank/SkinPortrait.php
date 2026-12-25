<?php

declare(strict_types=1);

namespace monpluginbank\bank;

use GdImage;
use monpluginbank\Main;
use pocketmine\player\Player;
use RuntimeException;
use Throwable;

final class SkinPortrait{
    private string $folder;

    public function __construct(private Main $plugin){
        $this->folder = $plugin->getDataFolder() . "portraits/";
        if(!is_dir($this->folder) && !mkdir($this->folder, 0775, true)){throw new RuntimeException("Creation du dossier portraits impossible.");}
    }

    private function path(string $uuid) : string{
        if(preg_match('/^[a-zA-Z0-9_-]{1,64}$/D', $uuid) !== 1){
            throw new RuntimeException("Identifiant de portrait invalide.");
        }
        return $this->folder . $uuid . ".png";
    }

    public function url(string $uuid) : string{
        $base = trim((string) $this->plugin->getConfig()->get("portrait-base-url", ""));
        $path = $this->path($uuid);

        if($base === "" || !is_file($path)){return "";}
        if(filter_var($base, FILTER_VALIDATE_URL) === false || !in_array(parse_url($base, PHP_URL_SCHEME, ["http", "https"], true))){throw new RuntimeException("portrait-base-url doit etre une URL HTTP(S).");}

        return rtrim($base, '/') . '/' . rawurlencode($uuid) . '.png?v=' . hash_file('sha256', $path);
    }

    public function capture(Player $player) : void{
        try{
            if(!extension_loaded("gd")){throw new RuntimeException("Extension GD absente : portrait indisponible.");}
            $skin = $player->getSkin();
            $raw = $skin->getSkinData();

            [$width, $height] = match(strlen($raw)) {
                8192 => [64, 32], 16284 => [64,64],
                32768 => [128, 128],
                default => throw new RuntimeException("Format de skin non pris en charge.")
            };
            $portrait = $this->render($raw, $width, $height);
            try{
                if(!imagepng($portrait, $this->path($player->getUniqueId()->toString()))){throw new RuntimeException("Enregistrement du portrait impossible.");}
            } finally {
                imagedestroy($portrait);
            }
        }catch(Throwable $e){
            $this->plugin->getLogger()->warning("Portrait : " . $e->getMessage());
        }
    }

    public function transparent(int $width, int $height) : GdImage {
        $image = imagecreatetruecolor($width, $height);

        if($image === false){throw new RuntimeException("Creation d'image impossible.");}

        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));

        return $image;
    }

    private function decode(string $raw, int $width, int $height) : GdImage{
        $image = $this->transparent($width, $height);
        for($y = 0; $y < $height; ++$y){
            for($x = 0; $x < $width; ++$x){
                $i = ($y * $width + $x) * 4;
                $alpha = 127 - (int) round(ord($raw[$i + 3]) * 127 / 255);
                $color = imagecolorallocatealpha(
                    $image, ord($raw[$i]), ord($raw[$i + 1]),
                    ord($raw[$i + 2]), $alpha
                );
                imagesetpixel($image, $x, $y, $color);
            }
        }
        return $image;
    }

    private function render(string $raw, int $width, int $height) : GdImage{
        $source = $this->decode($raw, $width, $height);
        $front = $this->transparent(16, 32);
        $large = $this->transparent(128, 256);
        $scale = intdiv($width, 64);
        $modern = $height === $width;
        $parts = [
            [8, 8, 8, 8, 4, 0], [20, 20, 8, 12, 4, 8],
            [44, 20, 4, 12, 0, 8], [4, 20, 4, 12, 4, 20],
            [$modern ? 36 : 44, $modern ? 52 : 20, 4, 12, 12, 8],
            [$modern ? 20 : 4, $modern ? 52 : 20, 4, 12, 8, 20],
            [40, 8, 8, 8, 4, 0]
        ];
        if($modern){
            array_push($parts,
                [20, 36, 8, 12, 4, 8], [44, 36, 4, 12, 0, 8],
                [52, 52, 4, 12, 12, 8], [4, 36, 4, 12, 4, 20],
                [4, 52, 4, 12, 8, 20]
            );
        }
        imagealphablending($front, true);
        foreach($parts as [$x, $y, $w, $h, $dx, $dy]){
            imagecopyresized($front, $source, $dx, $dy,
                $x * $scale, $y * $scale, $w, $h, $w * $scale, $h * $scale);
        }
        imagecopyresized($large, $front, 0, 0, 0, 0, 128, 256, 16, 32);
        imagedestroy($source);
        imagedestroy($front);
        return $large;
    }
}
