<?php
require_once 'config.php';
include_once('class.php');
$authDealer = new AuthDealer();

while (true) {
    try {
        $output = shell_exec(PHP_BINARY . ' procesaOpp.php 2>&1');
		$authDealer->guardaLog($output);
        echo $output;

        if (strpos($output, 'PROCESO FINALIZADO') !== false) {
            echo "[".date('Y-m-d H:i:s')."] Proceso finalizado correctamente.\n\n";
        } else {
            echo "[".date('Y-m-d H:i:s')."] Proceso terminó con errores.\n\n";
        }
    } catch (Throwable $e) {
        echo "[".date('Y-m-d H:i:s')."] ERROR: ".$e->getMessage()."\n";
    }

    sleep($intervaloWS);
}
?>