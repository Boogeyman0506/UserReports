<?php
$cookie_name = "MEY";

if (isset($_COOKIE[$cookie_name])) {
    $cadena = $_COOKIE[$cookie_name];
    $array = explode("&", $cadena);
    $tope = count($array);

    for ($i = 0; $i < $tope; $i++) {
        // Buscar
        $mystring = $array[$i];
        $findme = 'UsuarioLocal';
        $pos = strpos($mystring, $findme);
        if ($pos !== false) {
            $cadena2 = $mystring;
            $array2 = explode("=", $cadena2);
            $usuario = $array2[1] ?? null; // usar índice 1 y verificar existencia
        }
    }
} else {
    echo 'La cookie no se ha generado';
}