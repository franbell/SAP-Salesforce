<?php

/**----------------------------------------------
 * Rutas y credencials de API SalesForce
 ------------------------------------------------*/
$clientId           = 'cbddc96bd56e41d9b4b6e7fb3c272509';
$clientSecret       = '4298D4258D1640eebfBeC1cbf0A00F19';
$tokenUrl           = 'https://oauth-provider-api-prd-vsica6.h2xi6x.usa-e1.cloudhub.io/api/v1/token';
$opportunitiesUrl   = 'https://dealer-exp-api-prd-vsica6.h2xi6x.usa-e1.cloudhub.io/api/dealers/sales';
$winOppUrl          = 'https://dealer-exp-api-prd-vsica6.h2xi6x.usa-e1.cloudhub.io/api/dealers/opportunity/invoice';
$lostOppUrl         = 'https://dealer-exp-api-prd-vsica6.h2xi6x.usa-e1.cloudhub.io/api/dealers/opportunity/invoice';
$pnOppUrl           = 'https://dealer-exp-api-prd-vsica6.h2xi6x.usa-e1.cloudhub.io/api/dealers/opportunity/invoice';
$pjOppUrl           = 'https://dealer-exp-api-prd-vsica6.h2xi6x.usa-e1.cloudhub.io/api/dealers/opportunity/invoice';

/**-----------------------------------------------
 * Rutas y credenciales para HANA y SAP
 ------------------------------------------------*/
 $arrParametros = [	
    "HANA" => [
        "userName"   => "SYSTEM",
        "password"   => "Passw0rd1!",
        "base"       => "SBOINALMOTORS",
        "servername" => "172.16.12.24:30015"
    ],
    "SAP" => [
        "UserName"  => "manager",
        "Password"  => "S7pS0ft",
        "CompanyDB" => "SBOINALMOTORS",
        "host"      => "https://172.16.12.24:50000/b1s/v1/"
    ],
];


/**----------------------------------------------
 * Código de sucursal Toyota
 -----------------------------------------------*/
$arrSucursal = [
    "TOYOTA" => "0000101661"
];

/**---------------------------------------------
 * Tipos de Anulación
 * ---------------------------------------------
 */
$arrMotivos = [
    'OPPERSF01' => 'Anulación Oportunidad - Sin respuesta',
    'OPPERSF02' => 'Anulación Oportunidad - Posterga compra',
    'OPPERSF03' => 'Anulación Oportunidad - Mejor precio otra marca',
    'OPPERSF04' => 'Anulación Oportunidad - Mejor retoma otra marca',
    'OPPERSF05' => 'Anulación Oportunidad - Mejor disponibilidad otra marca',
    'OPPERSF06' => 'Anulación Oportunidad - Info. incorrecta del producto',
    'OPPERSF07' => 'Nota de Crédito - Demora en la entrega',
    'OPPERSF08' => 'Nota de Crédito - Falla producto',
    'OPPERSF09' => 'Nota de Crédito - Desconformidad producto',
    'OPPERSF10' => 'Nota de Crédito - Otros motivos',
    'OPPERSF11' => 'Anulación Oportunidad - Sin decisión',
    'OPPERSF12' => 'Anulación Oportunidad - Otros motivos',
];

 /*----------------------------------------
    intervalo de tiempo para consumo del WS
    $intervaloWS = cantidad de segundos      
 ------------------------------------------*/
 $intervaloWS=300;
 
/*----------------------------------------
    habilita la ejecución automática de WS
    (no está en uso) 
 ------------------------------------------*/
 $ejecutaWS=true;
 
?>