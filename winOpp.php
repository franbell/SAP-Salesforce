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

        $opportunityId = '006E100000NLpbmIAD'; 
        $statusOpportunity = 'Entregado';  
        $stock = '0000861904';
        $rut = '12980621-4';
        $deliveredDate = '2025-05-05';
        $licensePlate = 'AAVB12';
        $observations = 'Esto es un observación de entrega';
        $creditInformation = [
            'paymentType' => 'R9',
            'observations' => 'Esto es una observacion del credito',
            'paymentTerm' => 36,
            'financingAmount' => 31000000,
        ];

        $bodyData = [
            'opportunityId' => $opportunityId,
            'sucursal' => $sucursal,
            'statusOpportunity' => $statusOpportunity,
            'stock' => $stock,
            'rut' => $rut,
            'deliveredDate' => $deliveredDate,
            'licensePlate' => $licensePlate,
            'observations' => $observations,
            'creditInformation' => $creditInformation,
        ];

        $resultadoWinOpp = $authDealer->winOpp(
            $accessToken,
            $bodyData
        );

        if ($resultadoWinOpp) {
            echo "Resultado de winOpp:\n";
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