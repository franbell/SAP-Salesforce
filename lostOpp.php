<?php
include_once('config.php');
$sap_host =$arrParametros['SAP']['host'];
$sap_UserName =$arrParametros['SAP']['UserName'];
$sap_Password = $arrParametros['SAP']['Password'];
$sap_CompanyDB = $arrParametros['SAP']['CompanyDB'];
include_once('class.php');
include_once('sap.php');
$consultar = new Sap();

try {
    $authDealer = new AuthDealer();
    $accessToken = $authDealer->getToken();

    if ($accessToken) {
        $bodyData = [
            "opportunityId"=> "006DS00000KsZiAYAV",
            "statusOpportunity"=> "Cerrada Perdida",
            "sucursal"=> "0000101661",
            "reasonStatus"=> "OPPERSF01",
            "description"=> "Nota de credito: asdasd 1239",
            "urlCreditNote"=> "http://notacredito.cl/venta/toyota"
        ];

        $resultadoWinOpp = $authDealer->lostOpp(
            $accessToken,
            $bodyData
        );

        if ($resultadoWinOpp) {
            echo "Resultado de lostOpp:\n";
            print_r($resultadoWinOpp);
        } else {
            echo "No se pudo cerrar la oportunidad como ganada.\n";
        }

    } else {
        echo "No se pudo obtener el Access Token.\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>