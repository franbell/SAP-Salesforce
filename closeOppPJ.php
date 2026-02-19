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
            "opportunityId" => "006RK00000LO6WPYA1",
            "statusOpportunity" => "Facturada",
            "typePerson" => "J",
            "opportunityInformation" => [
                "opportunityId" => "006RK00000LO6WPYA1",
                "sucursal" => "0000101661",
                "products" => [
                    [
                        "oldMaterialNumber" => "",
                        "price" => 0,
                        "typeMaterial" => "",
                        "currency" => "CLP"
                    ]
                ],
                "invoice" => [
                    "stock" => "0000893492",
                    "invoiceCode" => "90",
                    "invoiceUrl" => "https://sgestion.automotrizpanamericana.cl/DTE/TOKEN=20250324T181922777Z-1iddqpyudrc",
                    "sellerRut" => "26893084-1",
                    "sellerName" => "NELSON MORALES",
                    "rut" => "97004000-5",
                    "name" => "BANCO DE CHILE",
                    "userFinal" => [
                        "email" => "JOSE.PRUEBA@123.CL",
                        "firstName" => "JOSE",
                        "secondName" => "IGNACIO",
                        "sureName" => "HERIQUEZ",
                        "secondSureName" => "PEREZ",
                        "address" => "VESPUCIO 98",
                        "commune" => "SANTIAGO",
                        "city" => "SANTIAGO",
                        "commercialPhone" => "1234",
                        "buyer" => "78743",
                        "rut" => "76625746-1"
                    ],
                    "insurance" => [
                        "insuranceCode" => "",
                        "insuranceReason" => "",
                        "carPrevious" => false,
                        "creditCode" => "",
                        "maintenance" => false
                    ]
                ]
            ]
        ];
        

        $resultadoWinOpp = $authDealer->closeOppPJ(
            $accessToken,
            $bodyData
        );

        if ($resultadoWinOpp) {
            echo "Resultado de closeOppPJ:\n";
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