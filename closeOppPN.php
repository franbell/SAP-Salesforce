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
            "opportunityId"=> "006RM00000NRmBOYA1",
            "statusOpportunity"=> "Facturada",
            "opportunityInformation"=> [
                "opportunityId"=> "006RM00000NRmBOYA1",
                "sucursal"=> "0000101661",
                "invoice"=> [
                    "buyingType"=> "Propio",
                    "insurance"=> [
                        "insuranceCode"=> "",
                        "insuranceReason"=> "",
                        "creditCode"=> "",
                        "carPrevious"=> false,
                        "maintenance"=> false
                    ],
                    "buyerRut"=> "11831915-K",
                    "invoiceUrl"=> "",
                    "invoiceDate"=> "2025-06-15T14:30:00",
                    "sellerRut"=> "14.282.516-3",
                    "userInformation"=> [
                        "personalPhone"=> "",
                        "address"=> "ALTOS DE VI¥A 295 CASA 12",
                        "birthdate"=> "1970-10-31",
                        "secondSureName"=> "ARAOS",
                        "city"=> "Vi€a del Mar",
                        "commune"=> "05109",
                        "sex"=> "",
                        "firstName"=> "CLAUDIA XIMENA",
                        "commercialPhone"=> "",
                        "sureName"=> "ROJO",
                        "email"=> "CXRA2003@GMAIL.COM",
                        "cellPhone"=> "+56983405660",
                        "secondName"=> ""
                    ],
                    "sellerName"=> "IVAN ARAVENA",
                    "stock"=> "898046",
                    "userRut"=> "11831915-K",
                    "userFinal"=> [
                      "personalPhone"=> "",
        
                        "firstName"=> "CLAUDIA XIMENA",
                        "address"=> "ALTOS DE VIÑA 295 CASA 12",
                        "birthdate"=> "1970-10-31",
                        "secondSureName"=> "ARAOS",
                        "city"=> "Viña del Mar",
                        "commune"=> "05109",
                        "commercialPhone"=> "",
                        "sex"=> "",
                        "sureName"=> "ROJO",
                        "email"=> "CXRA2003@GMAIL.COM",
                        "cellPhone"=> "+56983405660",
                        "secondName"=> ""
                    ],
                    "invoiceCode"=> "183447-CLP"
                ],
                "products"=> [
                    [
                        "oldMaterialNumber"=> "A20LE4M-01",
                        "price"=> 2441781700,
                        "typeMaterial"=> "vehicle",
                        "currency"=> "CLP"
                    ]
                ]
            ],
            "typePerson"=> "N"
        ];

        $resultadoWinOpp = $authDealer->colseOppPN(
            $accessToken,
            $bodyData
        );

        if ($resultadoWinOpp) {
            echo "Resultado de colseOppPN:\n";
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