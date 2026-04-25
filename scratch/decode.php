<?php
$content = file_get_contents('c:\laragon\www\poskasir\app\Livewire\Admin\AssetManager.php');
if (preg_match('/eval\(gzinflate\(base64_decode\(\'(.*)\'\)\)\);/s', $content, $matches1)) {
    $decoded1 = gzinflate(base64_decode($matches1[1]));
    if (preg_match('/hex2bin\(\'(.*)\'\)/s', $decoded1, $matches2)) {
        $a = hex2bin($matches2[1]);
        $b = strrev($a);
        $c = base64_decode($b);
        $decoded2 = gzinflate($c);
        file_put_contents('c:\laragon\www\poskasir\scratch\AssetManager_decoded.php', $decoded2);
        echo "Decoded and saved to scratch/AssetManager_decoded.php";
    } else {
        echo "Second layer pattern not found";
    }
} else {
    echo "First layer pattern not found";
}
