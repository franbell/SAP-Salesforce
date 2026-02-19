<?php
ob_implicit_flush(true);

include_once('config.php');
$sap_host =$arrParametros['SAP']['host'];
$sap_UserName =$arrParametros['SAP']['UserName'];
$sap_Password = $arrParametros['SAP']['Password'];
$sap_CompanyDB = $arrParametros['SAP']['CompanyDB'];

$hana_servername =$arrParametros['HANA']['servername']; 
$hana_userName =$arrParametros['HANA']['userName'];
$hana_password =$arrParametros['HANA']['password']; 
$hana_base = $arrParametros['HANA']['base'];   

include_once('class.php');
include_once('sap.php');
$consultar = new Sap();

try {
    $authDealer = new AuthDealer();

    /**--------------------------------------------------------------
     * Obtenemos el token 
    ---------------------------------------------------------------*/
    $msgTxt ="INICIA EL PROCESO";
    $authDealer->guardaLog($msgTxt);
    echo "<br>".$msgTxt;


    $msgTxt ="Verificamos is existen archivos JSON no procesados oppLeida";
    $authDealer->guardaLog($msgTxt);
    echo "<br>".$msgTxt;

    $directorio = 'oppLeida/';
    $archivos = glob($directorio . '*.json'); // Buscar archivos .json
    if (count($archivos) > 0) {
        $msgTxt= "Se encontraron " . count($archivos) . " archivo(s):";
        $authDealer->guardaLog($msgTxt);
        echo "<br>".$msgTxt;
        foreach ($archivos as $archivo) {
            $msgTxt= "Procesando el archivo " .$archivo;
            echo "<br>".$msgTxt;
            $authDealer->guardaLog($msgTxt);
            $json = file_get_contents($archivo);
            $opportunities = new stdClass();
            $opportunities->data = [ json_decode($json) ];
            procesaOportunidad($opportunities,$authDealer,$consultar);
        }
    } else {
        $msgTxt= "No se encontraron archivos JSON en $directorio";
        echo "<br>".$msgTxt;
        $authDealer->guardaLog($msgTxt);        
    }

    $msgTxt = "Obtenemos Token : ";
    echo "<br>".$msgTxt;
    $authDealer->guardaLog($msgTxt);

    $accessToken = $authDealer->getToken();
    if ($accessToken) {
        $msgTxt = "Token obtenido con exito: ";
        echo "<br>".$msgTxt;
        $authDealer->guardaLog($msgTxt);        
        /**--------------------------------------------------------------
        * Obtenemos las oportunidades por cada sucursal 
        ----------------------------------------------------------------*/
		$authDealer->guardaLog("Obtenemos las oportunidades desde SalesForce");
        foreach ($arrSucursal as $id => $sucursal) {
            $opportunities = $authDealer->getOpportunities($accessToken, $sucursal);
            echo "<pre>";
            print_r( $opportunities );
			if(!empty($opportunities )){
				procesaOportunidad($opportunities,$authDealer,$consultar);
			}
            
        }
        //die();
    } else {
        $msgTxt = "No se pudo obtener el Access Token: ";
        echo "<br>".$msgTxt;
        $authDealer->guardaLog($msgTxt);           
    }
} catch (Exception $e) {
    $msgTxt = "Error General: " . $e->getMessage();
    echo $msgTxt;
    $authDealer->guardaLog($msgTxt);           

}
//die();

//--------------------------------------------------
//verificamos el estado de las oportunidades en SAP
// ------------------------------------------------ */


/**------------------------------------------------
 * Update Win (vehículos entregados)
 -------------------------------------------------*/
 $authDealer->guardaLog("Buca vehículos  entregados");
 $arrDatVeh = buscaVehiculoEntregado();
 echo "<pre>Datos Entrega:";
 print_r($arrDatVeh);
 if(!empty( $arrDatVeh)){
    foreach ($arrDatVeh as $key => $arrR) {
        $accessToken = $authDealer->getToken();
        $fechaOriginal = substr($arrR['FECHA_ENTREGA'],0,19);
        $fecha = new DateTime($fechaOriginal, new DateTimeZone('UTC')); // o la zona que corresponda
        $formatoISO = $fecha->format("Y-m-d");
        $body = [
            "opportunityId"=> $arrR['U_SF_ID'],
            "sucursal"=> "0000101661",
            "statusOpportunity"=> "Entregado",
            "stock"=> $arrR['U_SF_ItemCodeVH'],
            "rut"=> substr($arrR['CARDCODE_CLIENTE'],1),
            "deliveredDate"=>  $formatoISO,
            "licensePlate"=>  $arrR['PATENTE'],
            "observations"=> "...",
            "creditInformation"=> [
                "paymentType"=> "R9",
                "observations"=> "Esto es una observacion del credito",
                "paymentTerm"=> 36,
                "financingAmount"=> 31000000
            ]
        ];
        echo json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $authDealer->guardaLog(json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $restWinOpp = $authDealer->winOpp($accessToken, $body);
        echo "<pre>";
        print_r($restWinOpp);
        if (isset($restWinOpp->meta->status) && $restWinOpp->meta->status === 'succeeded') {
            actualizaEstadoOp($arrR['U_SF_ID'],'Y');
        }else{
            guardaError($arrR['U_SF_ID'],'httpStatusCode: '.$restWinOpp->meta->messages[0]->httpStatusCode .' referenceId: '.$restWinOpp->meta->messages[0]->referenceId );
        }        
    }

}else{
	echo "No hay vehículos entregados";
	$authDealer->guardaLog("No hay vehículos entregados");
}    
 //die();
/**------------------------------------------------
 * Lost Opportunity
-------------------------------------------------*/
$msgTxt = "Busca oportunidades perdidas: ";
echo $msgTxt;
$authDealer->guardaLog($msgTxt); 
$arrRet = buscaOpPerdida();

if(!empty($arrRet)){
    foreach ($arrRet as $key => $arrR) {
        $authDealer->guardaLog('Datos obtenidos desde ASP como opp perdida'); 
        $authDealer->guardaLog(json_encode($arrR, JSON_PRETTY_PRINT));
        $accessToken = $authDealer->getToken();
        echo "<pre>";
        print_r( $arrRet);
        if (isset($arrMotivos[$arrR['U_SF_MOTID']])) {
            $body =[  
                "opportunityId"=> $arrR['U_SF_ID'],
                "statusOpportunity"=> "Cerrada Perdida",
                "sucursal"=> "0000101661",
                "reasonStatus"=> $arrR['U_SF_MOTID'],
                "description"=> $arrMotivos[$arrR['U_SF_MOTID']],
                "urlCreditNote"=> ""//"http://notacredito.cl/venta/toyota"
            ];
            $authDealer->guardaLog('Datos enviados en el Body lostOpp'); 
            $authDealer->guardaLog(json_encode($body, JSON_PRETTY_PRINT));
            $restLostOpp = $authDealer->lostOpp($accessToken, $body);
			$authDealer->guardaLog('Respuesta obtenida de la API método lost'); 
            $authDealer->guardaLog(json_encode($restLostOpp, JSON_PRETTY_PRINT)); 
            //if (isset($restLostOpp['meta']['status']) && $restLostOpp['meta']['status'] === 'succeeded') {
                actualizaEstadoOp($arrR['U_SF_ID'],'Y');
                
            //}else{
                guardaError($arrR['U_SF_ID'],$restLostOpp);
            //}
 
         
        }else{
            $authDealer->guardaLog('Nose encontró motivo '.$arrR['U_SF_MOTID'].' para oportunidad perdida '.$arrR['U_SF_ID']);
        }    

    }
}else{
    $msgTxt = "No se encontraron oportunidades perdidas: " ;
    $authDealer->guardaLog($msgTxt); 
}

 /**------------------------------------------------
 * Buscamos oportunidad facturada
 -------------------------------------------------*/
 echo "<br>Buscamos oportunidad facturada";
 $authDealer->guardaLog("Buscamos oportunidad facturada"); 
 $retFact=buscaFacturado();
 
 print_r($retFact);
 if(!empty($retFact)){
    foreach ($retFact as $key => $arrR) {
        if($arrR['GROUPCODE_CLIENTE']=='100'){
           $retClose= closeOppPN($arrR);
           echo "<pre>";
           print_r($retClose);
         }else{
            $retClose= closeOppoPJ($arrR);
            echo "<pre>";
            print_r($retClose);
        }
        echo "<br>".$arrR['GROUPCODE_CLIENTE'];
        echo "<pre>".print_r($arrR);
      
    }
}else{
	$authDealer->guardaLog("No se encontro oportunidad facturada"); 
}    
//die();


echo "PROCESO FINALIZADO";
/**------------------------------------------------
 * fin del proceso
 -------------------------------------------------*/
function procesaOportunidad($opportunities,$authDealer,$consultar){

    foreach ($opportunities->data as $opportunity) {
        try {    
            echo "<br>".$opportunity->opportunity->id ;
            if($opportunity->opportunity->id != 'XX'){

                echo "<hr>entra";
                echo "<pre>";
                print_r($opportunity);
            /**--------------------------------------------------------------
             * guardamos el json obtenido desde getOpportunities 
             * -------------------------------------------------------------*/
            $msgTxt="Guardamos archivo json: oppLeida/".$opportunity->opportunity->id.".json";
            echo "<br>".$msgTxt;
            $authDealer->guardaLog($msgTxt);
            $retGuardaJson=$authDealer->guardaJson($opportunities); 
            /**--------------------------------------------------------------
             * Verificamos si el cliente:
             * existe lo actualizamos,si no existe lo creamos
             ---------------------------------------------------------------*/
            $msgTxt = 'Verificamos si existe Cliente: '.$opportunity->client->rut;
            echo "<br>".$msgTxt;
            $authDealer->guardaLog($msgTxt);
            $respuestaBP = json_decode(json_encode($consultar->Get('BusinessPartners','\'C'.strtoupper($opportunity->client->rut).'\'')),true);
			$authDealer->guardaLog(json_encode($respuestaBP, JSON_PRETTY_PRINT));
 			echo "<pre>DIRECCIONES:  ";
			print_r($respuestaBP['BPAddresses']);
			// die(); 
            $sexo='';
            if(isset($opportunity->client->gender)&&$opportunity->client->gender=='Masculino'){
                $sexo='M';
            }else{
                $sexo='F';
            }
            if(isset($respuestaBP['error'])){
                //si no existe creamos el cliente
                $msgTxt= "Creamos Cliente";
                echo "<br>".$msgTxt;
                $authDealer->guardaLog($msgTxt);
				if(!empty($opportunity->client->phone)){
					$phone = $opportunity->client->phone;
				}elseif(!empty($opportunity->client->personMobilePhone)){
					$phone = $opportunity->client->personMobilePhone;
				}
				
				// Normalizamos el formato
				if (!empty($phone)) {
					// Si viene un número de 9 dígitos, lo formateamos
					$phone = substr($phone, -9);
					$phone1 = '+56' . $phone;
				} else {
					// Si no viene o viene mal, ponemos un valor por defecto válido
					$phone1 = '+56900000000'; // número ficticio genérico
				}
				$emailCli="";
				if($opportunity->client->typePerson=='J'){
					$emailCli = $opportunity->client->email;
					$giro = $opportunity->client->commercialBussiness;
				}else{
					$emailCli = $opportunity->client->personEmail;
					$giro = 'PARTICULAR';
				}
			
                $datos = [
                    'CardCode'=>'C'.$opportunity->client->rut, 
                    'FederalTaxID'=>$opportunity->client->rut,
                    'CardName'=>$opportunity->client->name,
					//. ' ' . $opportunity->client->firstSurname . ' ' . $opportunity->client->secondSurname,
                    //'ClosingType' => 'sos_Days',
					
                    'EmailAddress'=>$emailCli,
                    'City' => !empty($opportunity->client->city) ? $opportunity->client->city : $opportunity->client->commune,
                    'County' => !empty($opportunity->client->commune) ? $opportunity->client->commune : 'N/A',
	                //'U_BirthDate'=>$opportunity->client->personBirthdate,
                    //'U_Sex'=>$sexo,
                    'Phone1'=>$phone1, 
                    'U_Nacionalidad'=>'Chilena',
                    'U_GIRO' => $giro,
 					'BPAddresses' => [
						[
							'AddressName' => 'Principal',
							'AddressType' => 'bo_BillTo',
							'Street' => $opportunity->client->address .' '. $opportunity->client->addressNumber,
							'City' => !empty($opportunity->client->city) ? $opportunity->client->city : $opportunity->client->commune,
							'State' 	  => buscaCodReg(trim($opportunity->client->region)),
							'County' => !empty($opportunity->client->commune) ? $opportunity->client->commune : 'N/A'
						],
						[
							'AddressName' => 'Despacho',
							'AddressType' => 'bo_ShipTo',
							'Street' => $opportunity->client->address .' '. $opportunity->client->addressNumber,
							'City' => !empty($opportunity->client->city) ? $opportunity->client->city : $opportunity->client->commune,
							'State' 	  => buscaCodReg(trim($opportunity->client->region)),
							'County' => !empty($opportunity->client->commune) ? $opportunity->client->commune : 'N/A'
						]
					]
                ];
				echo "<pre>";
				print_r($datos);
                $authDealer->guardaLog(json_encode($datos, JSON_PRETTY_PRINT));
                $clientes =json_decode(json_encode($consultar->Post('BusinessPartners',$datos)),true);   
                $authDealer->guardaLog(json_encode($clientes, JSON_PRETTY_PRINT));				
                if(isset($clientes['error'])){
                    print_r('Error: '.$clientes['error']['message']['value']);
                    die();
                }else{ 
                    echo "<br>Cliente se ha creado ".'C'.$opportunity->client->rut;
                }                 

            }else{ 
                //si existe actualizamos el cliente
                $msgTxt= "Actualizamos cliente existe";
                echo "<br>".$msgTxt;
                $authDealer->guardaLog($msgTxt);  

				
				if(!empty($opportunity->client->phone)){
					$phone = $opportunity->client->phone;
				}elseif(!empty($opportunity->client->personMobilePhone)){
					$phone = $opportunity->client->personMobilePhone;
				}
				// Normalizamos el formato
				if (!empty($phone)) {
					// Si viene un número de 9 dígitos, lo formateamos
					$phone = substr($phone, -9);
					$phone1 = '+56' . $phone;
				} else {
					// Si no viene o viene mal, ponemos un valor por defecto válido
					$phone1 = '+56900000000'; // número ficticio genérico
				}				
				$emailCli="";
				if($opportunity->client->typePerson=='J'){
					$emailCli = $opportunity->client->email;
					$giro = !empty($opportunity->client->commercialBussiness) ? $opportunity->client->commercialBussiness :'N/A';
				}else{
					$emailCli = $opportunity->client->personEmail;
					$giro = 'PARTICULAR';
				}
				
				// Arreglo final de direcciones a enviar
				$bpAddresses = [];

				// Direcciones que queremos asegurar: Principal = BillTo, Despacho = ShipTo
				$desiredAddresses = [
					'Principal' => 'bo_BillTo',
					'Despacho'  => 'bo_ShipTo'
				];

				foreach ($desiredAddresses as $name => $type) {
					$found = false;
					foreach ($respuestaBP['BPAddresses'] as $addr) {
						if (trim($addr['AddressName']) == $name && $addr['AddressType'] == $type) {
							$found = true;
							// Comparamos solo los campos relevantes
							$street = trim($opportunity->client->address .' '. $opportunity->client->addressNumber);
							$city   = trim(!empty($opportunity->client->city) ? $opportunity->client->city : (!empty($opportunity->client->commune) ? $opportunity->client->commune : 'N/A'));
							$county = trim(!empty($opportunity->client->commune) ? $opportunity->client->commune : 'N/A');
							$state  = buscaCodReg(trim($opportunity->client->region));

							// Solo agregamos si hay un cambio
							if (trim($addr['Street']) != $street || trim($addr['City']) != $city || trim($addr['County']) != $county || trim($addr['State']) != $state) {
								$bpAddresses[] = [
									'RowNum'      => $addr['RowNum'],
									'AddressName' => $name,
									'AddressType' => $type,
									'Street'      => $street,
									'City'        => $city,
									'State'       => $state,
									'County'      => $county
								];
							}
							break;
						}
					}

					// Si no existe, la creamos
					if (!$found) {
						$bpAddresses[] = [
							'AddressName' => $name,
							'AddressType' => $type,
							'Street'      => trim($opportunity->client->address .' '. $opportunity->client->addressNumber),
							'City'        => trim(!empty($opportunity->client->city) ? $opportunity->client->city : (!empty($opportunity->client->commune) ? $opportunity->client->commune : 'N/A')),
							'State'       => buscaCodReg(trim($opportunity->client->region)),
							'County'      => trim(!empty($opportunity->client->commune) ? $opportunity->client->commune : 'N/A')
						];
					}
				}


                $datos = [
							'CardCode'=>'C'.strtoupper($opportunity->client->rut), 
							'FederalTaxID'=>strtoupper($opportunity->client->rut),
							'EmailAddress'=>$emailCli,
							//'Phone1'=>'+'.$opportunity->client->personMobilePhone, 
							'City' => !empty($opportunity->client->city) ? $opportunity->client->city : (!empty($opportunity->client->commune) ? $opportunity->client->commune : 'N/A'),
							'County'=>!empty($opportunity->client->commune) ? $opportunity->client->commune : 'N/A',
							
							//'U_BirthDate'=>$opportunity->client->personBirthdate,
							//'U_Sex'=>$sexo,
							'Phone1'=>$phone1, 
							'U_Nacionalidad'=>'Chilena',
							'U_GIRO' => $giro,
							'BPAddresses' => $bpAddresses
					];
				echo "<pre>";
				print_r($datos);
                $authDealer->guardaLog(json_encode($datos, JSON_PRETTY_PRINT));
                $respuesta = json_decode(json_encode($consultar->Patch('BusinessPartners','\'C'.strtoupper($opportunity->client->rut).'\'',$datos)),true);
                if (is_null($respuesta) || empty($respuesta)) {
                    $msgTxt= "Actualizamos cliente exitosamente";
                    echo "<br>".$msgTxt;
                    $authDealer->guardaLog($msgTxt);             
                }else{
                    $msgTxt= "No se pudo actualizar el cliente ";
					echo "<br>".$msgTxt;
                    $authDealer->guardaLog($msgTxt); 
                    echo "<pre>";
                    print_r($respuesta);
					$authDealer->guardaLog(json_encode($respuesta, JSON_PRETTY_PRINT));

                }
                
            }

            /**--------------------------------------------------------------
             * Creamos la oportunidad
             ---------------------------------------------------------------*/
            $stageCode = buscaStage();
            $lineOP = [
                'StageKey' => $stageCode,
                'StartDate' => date('Y-m-d'),
                'ClosingDate' => $opportunity->opportunity->closeDate,
                'MaxLocalTotal' => $opportunity->opportunityLineItem[0]->listPrice,
                // 'MaxSystemTotal' => $opportunity->opportunityLineItem[0]->listPrice,
                // 'WeightedAmountLocal' => $opportunity->opportunityLineItem[0]->listPrice,
                // 'WeightedAmountSystem' => $opportunity->opportunityLineItem[0]->listPrice,
                // 'PercentageRate' => 100
            ];
            //buscamos código vendedor
            $arrVndd = buscaCodVendedor($opportunity->quote->sellerRut);
            if($arrVndd==''){
                $arrVndd = guardaNuevoVendedor($opportunity);
            }
            $datosOpp = [
                'CardCode' => 'C' . strtoupper($opportunity->client->rut),
                'OpportunityName' =>  $opportunity->client->name,
                'CustomerName' => $opportunity->client->name,
                'OpportunityType' => 'boOpSales',
                'SalesPerson' => $arrVndd,
                // 'ClosingDate' => $opportunity->opportunity->closeDate,
                // 'MaxLocalTotal' => $opportunity->opportunity->amount,
                // 'MaxSystemTotal' => $opportunity->opportunity->amount,
                // 'WeightedSumLC' => $opportunity->opportunity->amount,
                // 'WeightedSumSC' => $opportunity->opportunity->amount,
                // 'TotalAmountLocal' => $opportunity->opportunity->amount,
                'U_SF_ID' => $opportunity->opportunity->id,
                'U_SF_SEND' => 'Y',
                'U_SF_stageName' => $opportunity->opportunity->stageName,
                //'U_SF_leadSource' => $opportunity->opportunity->leadSource,
                'U_SF_fiscalQuarter' => $opportunity->opportunity->fiscalQuarter,
                'U_SF_fiscalYear' => $opportunity->opportunity->fiscalYear,
                'U_SF_consecutiveOpp' => $opportunity->opportunity->consecutiveOpp,
                'U_SF_dealer' => $opportunity->opportunity->dealer,
                'U_SF_MOTID' => $opportunity->opportunity->methodBuying->buyForType,   
                'U_SF_oldMaterialNumber' => $opportunity->opportunityLineItem[0]->oldMaterialNumber,           
                'SalesOpportunitiesLines' => [$lineOP]
            ];
            $msgTxt = "Creando la oportunidad ";
            echo "<br>".$msgTxt;
            $authDealer->guardaLog($msgTxt);
            $authDealer->guardaLog(json_encode($datosOpp, JSON_PRETTY_PRINT));
            
            /**-------------------------------------------
             * verificamos si existe la oportunidad en SAP
             --------------------------------------------*/
            $retExisteOp = buscaOptunidadSap($opportunity);
			$opportunityDocEntry=0;
            if(empty($retExisteOp)){
                $restOpp =json_decode(json_encode($consultar->Post('SalesOpportunities',$datosOpp)),true); 

                if (!isset($restOpp['SequentialNo'])) {
                    $msgTxt="Error al crear la oportunidad ";
                    echo "<br>".$msgTxt;
                    $authDealer->guardaLog($msgTxt);
					echo "<pre>";
					print_r($restOpp);
					$authDealer->guardaLog(json_encode($restOpp, JSON_PRETTY_PRINT));

                }else{ 
                    $msgTxt = "Oportunidad creada SequentialNo: ".$restOpp['SequentialNo'];
                    $opportunityDocEntry=$restOpp['SequentialNo'];
                    echo "<br>".$msgTxt;
                    $authDealer->guardaLog($msgTxt);
                    actualizamosDatCli($opportunity,$opportunityDocEntry);
                    $authDealer->guardaLog("Actualizamos los campos de usuario para separar nombre y apellidos del cliente para la oportunidad: ".$opportunityDocEntry);
					/**Si se crea la oportunidad correctamente movemos el archi .json a procesados */
                    $authDealer->mueveArchivo($opportunity->opportunity->id.".json"); 
                    $msgTxt ="Movemos el archivo json procesado a:  oppProcesada/".$opportunity->opportunity->id.".json";    
                    echo "<br>".$msgTxt;
                    $authDealer->guardaLog($msgTxt);  
                } 

            }else{
                //no se actualiza la oportunidad
                //$restOpp =json_decode(json_encode($consultar->Patch('SalesOpportunities',$datosOpp)),true); 
            }


            /**--------------------------------------------------------------
             * Guardamos la cotización
             ---------------------------------------------------------------*/

            /**-------------------------------------------
             * verificamos si existe la cotización en SAP
             --------------------------------------------*/
            $retExisteOp = buscaCotizacionSap($opportunity);
            if(empty($retExisteOp) && $opportunityDocEntry!=0){
                $detCoti=[];
                foreach ($opportunity->opportunityLineItem as  $LineItem) {
                    $codProducto = $LineItem->oldMaterialNumber;
                    if($codProducto){
                        $detCoti[] = [ // Agregas un nuevo arreglo a la lista
                            'ItemCode' => $LineItem->oldMaterialNumber, 
                            //'ItemDescription' => $LineItem->productInformation->description,
                            'Quantity' => $LineItem->quantity,
                            'U_SYP_PLISTA' => $LineItem->listPrice,
                            'U_SYP_PLISTABRUTA' => $LineItem->listPrice,
                            'U_SYP_MONTO_BONO' => 0,
                            'U_SYP_MUESTRAEQ' => 0,
                        ];
                    }else{
                        $authDealer->guardaLog(str_repeat('-', 100));
                        $msgTxt = "No se encuentra producto : ".$LineItem->oldMaterialNumber;
                        echo "<br>".$msgTxt;
                        $authDealer->guardaLog($msgTxt);
                        $authDealer->guardaLog(str_repeat('-', 100));
                    }
        
                }
                // print_r($detCoti);
                $datosCoti = [
                    // 'Series' => '99',
                    'CardCode' => 'C'.strtoupper($opportunity->client->rut),
                    //'CardName'=> $opportunity->quote->propietaryName,
                    // 'ContactPersonCode'=> 0,            
                    'DocDate'=> date('Y-m-d', strtotime($opportunity->quote->createdDate)),          
                    'SalesPersonCode'=> buscaCodVendedor($opportunity->quote->sellerRut),
                    'Comments'=> '',
                    // 'VatSum' => $_POST['iva'],
                    // 'U_U_CRM_Aprobacion' => 'Y',
                    // 'TaxCode' => 'IVA',
                    'U_SYP_NOT' => 3250,
                    'U_SYP_VIN' => '',
                    'U_SYP_MODELO' => $opportunity->quote->model,
                    'U_SYP_MARCA' => $opportunity->opportunityLineItem[0]->marca,
                    'U_SYP_PATENTE' => '',
                    'U_SYP_TVENTA' => 4,
                    'U_SYP_TPOREG' => 1,
                    'U_SYP_SUC' => 2,
                    'U_SYP_NSIN' => 0,         
                    'U_SYP_BONO1' => 0,
                    'U_SYP_BONO2' => 0,
                    'U_SYP_ESTAUTOR' => 0,
                    'U_SYP_MARGSEG' => 0,
                    'U_SYP_MARGCRED' => 0,
                    'U_SYP_COMPLET' => 0,
                    'U_SYP_BONO' => 0,
                    'U_SYP_TFACT' => 0,
                    'U_SYP_PAGOCONT' => 0, 
					'U_SF_consecutiveOpp'  => $opportunity->opportunity->consecutiveOpp,					
                    'DocumentLines' =>$detCoti
                ];
        
                $msgTxt = "Creando la cotizacion ";
				echo "<br>".$msgTxt;
				echo "<pre>";
				print_r($datosCoti);
                $authDealer->guardaLog($msgTxt);
                $authDealer->guardaLog(json_encode($datosCoti, JSON_PRETTY_PRINT));
                $restCoti = json_decode(json_encode($consultar->Post('Quotations',$datosCoti)),true);
                if(isset($restCoti['error'])){
                    $msgTxt="Error Al crear la cotización : ";
                    echo "<br>".$msgTxt;
                    $authDealer->guardaLog($msgTxt);
					$authDealer->guardaLog(json_encode($restCoti, JSON_PRETTY_PRINT));
                }else{
                    $msgTxt="Cotización creada exitosamente DocEntry: ".$restCoti['DocEntry'];
                    $quotationDocEntry = $restCoti['DocEntry']; 
                    $authDealer->guardaLog(json_encode($restCoti, JSON_PRETTY_PRINT));
                    echo "<br>".$msgTxt;
                    $authDealer->guardaLog($msgTxt);
    
                    
                    /**-------------------------------------------
                     * Relacionamos Oportunidad con la Cotización 
                     *------------------------------------------ */
                    $retRel = relacionaOpCt($opportunityDocEntry,$quotationDocEntry,0);
                }
            }else{
                //no se actualiza la cotización
                //$restOpp =json_decode(json_encode($consultar->Patch('Quotations',$datosOpp)),true); 
            }
            
            

            }
            
            flush(); ob_flush();
        } catch (\Throwable $e) {
            // capturo cualquier error (fatal o excepción)
            $msgTxt = "Error procesando oportunidad ".$opportunity->opportunity->id.": ".$e->getMessage();
            echo "<br>".$msgTxt;
            $authDealer->guardaLog($msgTxt);
            // el foreach sigue con la siguiente oportunidad
            continue;
        }    
    }
}
function closeOppPN($arrDat){
    include_once('class.php');
    $authDealer = new AuthDealer();
    /**------------------------------------------------
     * Close Opportunity Persona Natural
     -------------------------------------------------*/
    $fechaOriginal = substr($arrDat['DOCDATE_FACTURA'],0,19);
    $fecha = new DateTime($fechaOriginal, new DateTimeZone('UTC')); // o la zona que corresponda
    $formatoISO = $fecha->format("Y-m-d\TH:i:s\Z");
    $body =[
        "opportunityId"=> $arrDat['U_SF_ID'],
        "statusOpportunity"=> "Facturada",
        "opportunityInformation"=> [
            "opportunityId"=> $arrDat['U_SF_ID'],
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
                "buyerRut"=> substr($arrDat['CARDCODE_CLIENTE'],1),
                "invoiceUrl"=> "",
                "invoiceDate"=> $formatoISO ,
                "sellerRut"=> "",
                "userInformation"=> [
                    "personalPhone"=> "",
                    "address"=>$arrDat['ADDRESS_CLIENTE'] ?? $arrDat['Street'] ?? 'Sin Información',
                    "birthdate"=> date('Y-m-d'),
                    "secondSureName"=> $arrDat['U_SF_secondSureName'],
                    "city"=> $arrDat['City'],
                    "commune"=> $arrDat['COMUNA'],
                    "sex"=> "",
                    "firstName"=> $arrDat['U_SF_firstname'],
                    "commercialPhone"=> "",
                    "sureName"=> $arrDat['U_SF_sureName'],
                    "email"=> $arrDat['E_Mail']?? '',
                    "cellPhone"=> substr($arrDat['Phone1'],-9),
                    "secondName"=> "."
                ],
                "sellerName"=> $arrDat['NOMBRE_VENDEDOR'],
                //"stock"=> $arrDat['STOCK'],
                "stock"=>$arrDat['U_SF_ItemCodeVH'],
                
                "userRut"=> substr($arrDat['CARDCODE_CLIENTE'],1),
                "userFinal"=> [
                    "personalPhone"=> "000000000",
                    "firstName"=> $arrDat['U_SF_firstname'],
                    "address"=> $arrDat['ADDRESS_CLIENTE'] ?? $arrDat['Street'] ?? 'Sin Información',
                    "birthdate"=> date('Y-m-d'),
                    "secondSureName"=> $arrDat['U_SF_secondSureName'],
                    "city"=>$arrDat['City'],
                    "commune"=> $arrDat['COMUNA'],
                    "commercialPhone"=> "",
                    "sex"=> "",
                    "sureName"=> $arrDat['U_SF_sureName'],
                    "email"=> $arrDat['E_Mail']?? '',
                    "cellPhone"=> substr($arrDat['Phone1'],-9),
                    "secondName"=> "."
                ],
                "invoiceCode"=> $arrDat['FOLIO_FACTURA'] 
            ],
            "products"=> [
                [
                    "oldMaterialNumber"=> $arrDat['U_SF_oldMaterialNumber'],
                    "price"=> (int) ($arrDat['RealSumLoc'] ?? 0 ),
                    "typeMaterial"=> "vehicle",
                    "currency"=> "CLP"
                ]
            ]
        ],
        "typePerson"=> "N"
    ];

    echo "<pre>entramos a:";
    $authDealer->guardaLog('EJECUTANDO OPORTUNIDAD FACTURADA PERSONA NATURAL');
    echo json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    $authDealer->guardaLog(json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    //die();
    $accessToken = $authDealer->getToken();
    $restcloseOppPN = $authDealer->closeOppPN($accessToken, $body);
    if (isset($restcloseOppPN->error) ) {
        guardaError($arrDat['U_SF_ID'],$restcloseOppPN->error->code.' '.$restcloseOppPN->error->description);
    }else{
        actualizaEstadoOp($arrDat['U_SF_ID'],'Y');
    }
    $authDealer->guardaLog(json_encode($restcloseOppPN, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    return $restcloseOppPN;
}
function closeOppoPJ($arrDat){
	include_once('class.php');
    $authDealer = new AuthDealer();
    /**------------------------------------------------
     * Close Opportunity Persona Juridica
     -------------------------------------------------*/
    $body=[
			"opportunityId"=> $arrDat['U_SF_ID'],
			"statusOpportunity"=> "Facturada",
			"typePerson"=> "J",
			"opportunityInformation"=> [
			  "opportunityId"=> $arrDat['U_SF_ID'],
			  "sucursal"=> "0000101661",
			  "products"=> [
				[
				  "oldMaterialNumber"=> $arrDat['U_SF_oldMaterialNumber'],
				  "price"=> (int) ($arrDat['RealSumLoc'] ?? 0 ),
				  "typeMaterial"=> "vehicle",
				  "currency"=> "CLP"
				]
			  ],
			  "invoice"=> [
				"buyingType"=> "Propio",
				"stock"=> $arrDat['U_SF_ItemCodeVH'],
				"invoiceCode"=> $arrDat['FOLIO_FACTURA'],
				"invoiceUrl"=> "",
				"sellerRut"=> "",
				"sellerName"=> $arrDat['NOMBRE_VENDEDOR'],
				"rut"=> substr($arrDat['CARDCODE_CLIENTE'],1),
				"name"=> $arrDat['CARDNAME_CLIENTE'],
				"userFinal"=> [
				  "email"=> $arrDat['E_Mail']?? '',
				  "firstName"=> "",
				  "secondName"=> "",
				  "sureName"=> "",
				  "secondSureName"=> "",
				  "address"=> $arrDat['ADDRESS_CLIENTE'] ?? $arrDat['Street'] ?? 'Sin Información',
				  "commune"=> $arrDat['COMUNA'],
				  "city"=> $arrDat['City'],
				  "commercialPhone"=> "000000000",
				  "rut"=> substr($arrDat['CARDCODE_CLIENTE'],1),
				  "buyer"=> $arrDat['CARDNAME_CLIENTE']
				],
				"insurance"=> [
				  "insuranceCode"=> "",
				  "insuranceReason"=> "",
				  "carPrevious"=> false,
				  "creditCode"=> "",
				  "maintenance"=> false
				]
			  ]
			]
		  ];
    echo "<pre>";
	echo 'EJECUTANDO OPORTUNIDAD FACTURADA PERSONA JURIDICA';
	print_r($body);
	$authDealer->guardaLog('EJECUTANDO OPORTUNIDAD FACTURADA PERSONA JURIDICA');
	$authDealer->guardaLog(json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    
    echo json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
	try{
		$accessToken = $authDealer->getToken();
		$restcloseOppPJ = $authDealer->closeOppPJ($accessToken, $body);
		print_r($restcloseOppPJ);
		if (isset($restcloseOppPJ->error->description) ) {
			$textoCorto = substr($restcloseOppPJ->error->description, 0, 50);
			guardaError($arrDat['U_SF_ID'],$restcloseOppPJ->error->code.' '.$textoCorto);
		}else{
			actualizaEstadoOp($arrDat['U_SF_ID'],'Y');
		}
	} catch (\Throwable $e) {
            // capturo cualquier error (fatal o excepción)
            $msgTxt = "Error procesando oportunidad ".$arrDat['U_SF_ID'].": ".$e->getMessage();
            echo "<br>".$msgTxt;
            $authDealer->guardaLog($msgTxt);
            // el foreach sigue con la siguiente oportunidad
    } 	
}
function winOpp(){
    include_once('class.php');
    $authDealer = new AuthDealer();
    $body = [
                "opportunityId"=> "006E100000NLpbmIAD",
                "sucursal"=> "0000101661",
                "statusOpportunity"=> "Entregado",
                "stock"=> "0000861904",
                "rut"=> "12980621-4",
                "deliveredDate"=>  "2025-05-05",
                "licensePlate"=>  "AAVB12",
                "observations"=> "Esto es un observación de entrega",
                "creditInformation"=> [
                    "paymentType"=> "R9",
                        "observations"=> "Esto es una observacion del credito",
                    "paymentTerm"=> 36,
                    "financingAmount"=> 31000000 
                ]
            ]; 
    echo "<pre>";
    echo json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    $authDealer->guardaLog('EJECUTANDO OPORTUNIDAD GANADA WIN OPPORTUNITY');
    $authDealer->guardaLog(json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    //die();
    $accessToken = $authDealer->getToken();
    $restcloseOppPN = $authDealer->closeOppPN($accessToken, $body);
    $authDealer->guardaLog(json_encode($restcloseOppPN, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    return $restcloseOppPN;
}
function buscaFacturado(){
    require_once('hana.php');
    $arrDat=json_decode(json_encode(Hana::Select("SELECT DISTINCT
                                                OP.\"U_SF_ID\",
                                                OP.\"U_SF_MOTID\",
                                                OP.\"OpprId\"		AS ID_Oportunidad,
                                                OP.\"Name\"		AS Nombre_Oportunidad,
                                                OP.\"CardCode\"	AS Codigo_cliente,
                                                OP.\"CardName\"	AS Nombre_cliente,
                                                OP.\"U_SF_firstname\",
                                                OP.\"U_SF_secondSureName\",
                                                OP.\"U_SF_sureName\",
                                                OP.\"U_SF_secondName\",
                                                OP.\"U_SF_ItemCodeVH\",                                              
                                                OP.\"SlpCode\" 	AS Codigo_Vendedor,
                                                OP.\"U_SF_oldMaterialNumber\",
                                                OP.\"RealSumLoc\",
                                                BP.\"CardCode\"	AS CardCode_cliente,
                                                BP.\"CardName\"	AS CardName_cliente,
                                                BP.\"Address\"	AS Address_cliente,
                                                BP.\"GroupCode\"	AS GroupCode_cliente,
                                                BP.\"E_Mail\",
                                                BP.\"Phone1\",
                                                B1.\"Street\",
                                                B1.\"City\",
                                                B1.\"County\"		AS comuna,    
                                                T1.\"SlpName\"	AS Nombre_Vendedor,
                                                T2.\"DocNum\"		AS DocNum_Cot,
                                                T2.\"DocEntry\"	AS DocEntry_Cot,
                                                T3.\"ItemCode\"	AS ItemCode_Cot_producto,
                                                X4.\"DocNum\"		AS DocNum_OV,
                                                X4.\"DocEntry\"	AS DocEntry_OV,
                                                T5.\"ItemCode\"	AS ItemCode_Facturado,
                                                                                                
                                                T6.\"DocNum\"		AS DocNum_Factura,
                                                T6.\"FolioNum\"	AS Folio_Factura,
                                                T6.\"DocEntry\"	AS DocEntry_Factura,
                                                T6.\"CardName\"	AS CardName_Factura,
                                                T6.\"DocDate\"	AS DocDate_Factura,
                                                T8.\"OnHand\"		AS Stock,
                                                T8.\"ItemCode\"	AS ItemCode_stock

                                                FROM
                                                SBOINALMOTORS.OOPR OP
                                                INNER JOIN SBOINALMOTORS.OCRD BP ON OP.\"CardCode\" = BP.\"CardCode\"
                                                INNER JOIN SBOINALMOTORS.CRD1 B1 ON OP.\"CardCode\" = B1.\"CardCode\" 
                                                    AND B1.\"CreateDate\" = (
                                                                            SELECT MAX(BX.\"CreateDate\")
                                                                            FROM SBOINALMOTORS.CRD1 BX
                                                                            WHERE BX.\"CardCode\" = OP.\"CardCode\"
                                                                            )
                                                INNER JOIN SBOINALMOTORS.OPR1 T0 ON OP.\"OpprId\" = T0.\"OpprId\"
                                                LEFT  JOIN SBOINALMOTORS.OSLP T1 ON OP.\"SlpCode\" = T1.\"SlpCode\"
                                                LEFT  JOIN SBOINALMOTORS.OQUT T2 ON T0.\"DocNumber\" = T2.\"DocNum\" and T0.\"ObjType\"='23'
                                                LEFT  JOIN SBOINALMOTORS.QUT1 T3 ON T2.\"DocEntry\" = T3.\"DocEntry\"

                                                
                                                LEFT JOIN SBOINALMOTORS.RDR1 T4
                                                    ON T3.\"TrgetEntry\" = T4.\"DocEntry\"
                                                    AND T3.\"TargetType\" = '17'
                                                    AND T3.\"LineNum\" = T4.\"BaseLine\"

                                                LEFT JOIN SBOINALMOTORS.ORDR X4
                                                    ON T4.\"DocEntry\" = X4.\"DocEntry\"
                                                
                                                LEFT JOIN SBOINALMOTORS.INV1 T5
                                                    ON T4.\"TrgetEntry\" = T5.\"DocEntry\"
                                                    AND T4.\"TargetType\" = '13'
                                                    AND T4.\"LineNum\" = T5.\"BaseLine\"

                                                LEFT JOIN SBOINALMOTORS.OINV T6
                                                    ON T5.\"DocEntry\" = T6.\"DocEntry\"
                                                    AND T6.\"isIns\" = 'Y'

                                                LEFT JOIN SBOINALMOTORS.DLN1 E5
                                                    ON T5.\"TrgetEntry\" = E5.\"DocEntry\"
                                                    AND T5.\"TargetType\" = '15'
                                                    AND T5.\"LineNum\" = E5.\"BaseLine\"

                                                LEFT JOIN SBOINALMOTORS.ODLN E6
                                                    ON E5.\"DocEntry\" = E6.\"DocEntry\"
                                                LEFT  JOIN SBOINALMOTORS.OITM T7 ON T3.\"ItemCode\" = T7.\"ItemCode\"
                                                LEFT  JOIN SBOINALMOTORS.OITW T8 ON T3.\"ItemCode\" = T8.\"ItemCode\" and T8.\"WhsCode\" = 'CM1002'

                                                WHERE T0.\"DocNumber\"<>0 and 
												T7.\"ItmsGrpCod\" in (100,101) and 
												OP.\"U_SF_SEND\"='N' and 
												T6.\"FolioNum\" is not null and
												B1.\"Street\" is not null
												")),true);
                                               // WHERE OP.\"OpprId\"='178'
    echo "<pre>" ;
    print_r($arrDat);                                          
    return $arrDat;                                             

}
function limpiar($txt) {
    $txt = mb_convert_encoding($txt, 'UTF-8', 'auto');
    $txt = str_replace(['Ñ', 'ñ'], ['N', 'n'], $txt);
    $txt = strtr($txt, [
        'Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U',
        'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u'
    ]);
    $txt = preg_replace('/\s+/', '', $txt); // ❗ quita todos los espacios
    $txt = preg_replace('/[\x00-\x1F\x7F\xA0]/u', '', $txt);
    $txt = mb_strtolower($txt, 'UTF-8');
    return $txt;
}

function buscaCodReg($strRegion){
    require_once('hana.php');
	$arrDat=json_decode(json_encode(Hana::Select("SELECT * FROM SBOINALMOTORS.OCST O  ")),true);
	$code =0;
	foreach ($arrDat as $id => $dato) {
		
		$nombre = limpiar($dato['Name']);
		$regionNorm = limpiar($strRegion);
		echo "<br>Comparando: [$nombre] == [$regionNorm]";
		if($nombre === $regionNorm){
			$code =$dato['Code'];
			break;
		}
		
	}
    return $code;
}
function buscaCodProd($oldMaterialNumber){
    require_once('hana.php');
    $arrDat=json_decode(json_encode(Hana::Select("SELECT O.\"ItemCode\" FROM SBOINALMOTORS.OITM O WHERE O.\"ItemCode\" = '$oldMaterialNumber' ")),true);
    $cod="";
    if(isset($arrDat[0]['ItemCode'])){
        $cod=$arrDat[0]['ItemCode'];
    }
    return $cod;
}
function buscaOldMaterialNumber($ItemCode){
    require_once('hana.php');
    $arrDat=json_decode(json_encode(Hana::Select("SELECT O.\"ItemCode\" FROM SBOINALMOTORS.OITM O WHERE O.\"ItemCode\"=$ItemCode ")),true);
    $cod="";
    if(isset($arrDat[0]['ItemCode'])){
        $cod=$arrDat[0]['ItemCode'];
    }
    return $cod;
}
function buscaOptunidadSap($opportunity){
    $id = "006RK00000MjwXqYAJ_____";//$opportunity->opportunity->id;
    require_once('hana.php');
    $arrDat=json_decode(json_encode(Hana::Select("SELECT  O.* FROM SBOINALMOTORS.OOPR O WHERE O.\"U_SF_ID\" = '$id' ")),true);

    return $arrDat;    
}
function buscaCotizacionSap($opportunity){
    return;
    $id = "006RK00000MjwXqYAJ____";//$opportunity->opportunity->id;
    require_once('hana.php');
    $arrDat=json_decode(json_encode(Hana::Select("SELECT  O.* FROM SBOINALMOTORS.OQUT O WHERE O.\"U_SF_ID\" = '$id' ")),true);

    return $arrDat;    
}
function buscaOpPerdida(){
    require_once('hana.php');
    $arrDat=json_decode(json_encode(Hana::Select("SELECT  O.\"U_SF_ID\", O.\"U_SF_MOTID\" FROM SBOINALMOTORS.OOPR O WHERE O.\"U_SF_SEND\" = 'N' AND O.\"U_SF_MOTID\" != '' ")),true);

    return $arrDat;      
}
function relacionaOpCt($opportunityDocEntry,$quotationDocEntry,$lineNumToUpdate){
    include_once('sap.php'); // Asegúrate de que tu clase Sap esté incluida
    include_once('class.php');
    $authDealerLog = new AuthDealer();
	$authDealerLog->guardaLog('RELACIONAMOS OPORTUNIDAD DocEntry:'.$opportunityDocEntry.' A LA COTIZACION DocEntry:'.$quotationDocEntry);
    // $opportunityDocEntry = 176;
    // $quotationDocEntry = 22132; // ¡DocEntry correcto de la cotización!
    // $lineNumToUpdate = 0;
    
    // 1. Obtener la oportunidad existente
    $currentOpportunity = Sap::Get('SalesOpportunities', $opportunityDocEntry);
    
    echo "<h3>Oportunidad Actual Recuperada:</h3>";
	$authDealerLog->guardaLog('Oportunidad Actual Recuperada: '.json_encode($currentOpportunity, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
	
    echo "<pre>";
    print_r($currentOpportunity);
    echo "</pre>";
    
    if (isset($currentOpportunity->error)) {
        echo "Error al obtener la oportunidad: " . $currentOpportunity->error->message->value . "\n";
		$authDealerLog->guardaLog("Error al obtener la oportunidad: " . $currentOpportunity->error->message->value . "\n");
		$authDealerLog->guardaLog(json_encode($currentOpportunity, JSON_PRETTY_PRINT));
        exit;
    }
    
    if (!isset($currentOpportunity->SalesOpportunitiesLines) || !is_array($currentOpportunity->SalesOpportunitiesLines)) {
        echo "La oportunidad no tiene líneas de oportunidad o la estructura es inválida.\n";
		$authDealerLog->guardaLog("La oportunidad no tiene líneas de oportunidad o la estructura es inválida.\n");
        exit;
    }
    
    $targetLine = null;
    $targetLineIndex = -1;
    foreach ($currentOpportunity->SalesOpportunitiesLines as $index => $line) {
        if ($line->LineNum == $lineNumToUpdate) {
            $targetLine = $line;
            $targetLineIndex = $index;
            break;
        }
    }
    
    if ($targetLine === null) {
        echo "No se encontró la línea de oportunidad con LineNum " . $lineNumToUpdate . ".\n";
		$authDealerLog->guardaLog("No se encontró la línea de oportunidad con LineNum " . $lineNumToUpdate . ".\n");
        exit;
    }
    
    // **¡CAMBIO CRUCIAL AQUÍ!**
    // Modificar las propiedades DocumentNumber y DocumentType de la línea de oportunidad
    // en lugar de usar RelatedDocuments.
    $targetLine->DocumentNumber = $quotationDocEntry; // Usar el DocEntry de la cotización
    $targetLine->DocumentType = 'bodt_Quotation';    // Tipo de documento para Oferta de Ventas
    
    // Asegurarse de que RelatedDocuments (si existiera previamente) no se envíe vacío o nulo
    // Si ya existía, se mantendrá en el PATCH, pero ahora la vinculación principal es por DocumentNumber/Type
    if (isset($targetLine->RelatedDocuments) && is_object($targetLine->RelatedDocuments) && empty((array)$targetLine->RelatedDocuments)) {
        // Si RelatedDocuments existe pero está vacío, podemos omitirlo para evitar problemas
        unset($targetLine->RelatedDocuments);
    }
    
    
    // Reconstruir el array de SalesOpportunitiesLines para el PATCH
    $updatedSalesOpportunitiesLines = [];
    foreach ($currentOpportunity->SalesOpportunitiesLines as $index => $line) {
        if ($index == $targetLineIndex) {
            // Asegurarse de que todas las propiedades de $targetLine se conviertan a un array asociativo
            $lineData = (array)$targetLine;
    
            // Eliminar 'RelatedDocuments' si no necesitamos enviarlo en esta ocasión
            // (ya que estamos usando DocumentNumber/Type)
            if (array_key_exists('RelatedDocuments', $lineData)) {
                unset($lineData['RelatedDocuments']);
            }
    
            $updatedSalesOpportunitiesLines[] = $lineData;
        } else {
            $otherLineData = (array)$line;
            // Si hay otras líneas, asegúrate de que RelatedDocuments no cause problemas si existe
            if (array_key_exists('RelatedDocuments', $otherLineData)) {
                unset($otherLineData['RelatedDocuments']); // Eliminarlo también para consistencia
            }
            $updatedSalesOpportunitiesLines[] = $otherLineData;
        }
    }
    
    // 3. Preparar los datos para el PATCH
    $datosParaPatch = [
        "SalesOpportunitiesLines" => $updatedSalesOpportunitiesLines
    ];
    
    echo "<h3>Datos a enviar en el PATCH (Modificado para usar DocumentNumber/Type):</h3>";
    echo "<pre>";
    print_r($datosParaPatch);
    echo "</pre>";
    
    // 4. Realizar la operación PATCH usando PatchFull
    $restOpp = Sap::PatchFull('SalesOpportunities', $opportunityDocEntry, $datosParaPatch);
    
    echo "<hr>" . "https://172.16.12.24:50000/b1s/v1/SalesOpportunities(" . $opportunityDocEntry . ")\n";
    echo "<pre>";
    print_r($restOpp);
    $xret='';
    if (isset($restOpp->error)) {
        $xret = "Error al vincular la cotización: " . $restOpp->error->message->value . "\n";
		$authDealerLog->guardaLog(json_encode($restOpp, JSON_PRETTY_PRINT));
        guardaError($opportunityDocEntry,$xret);
        echo $xret;
    } else {
        $xret = "¡Cotización " . $quotationDocEntry . " vinculada exitosamente a la oportunidad " . $opportunityDocEntry . "!\n";
		$authDealerLog->guardaLog($xret);
        echo $xret;
    }
        
}
function actualizamosDatCli($opportunity,$id){
    // echo "<pre>";
    // echo "<pre>secondSurname: ".$opportunity->client->secondSurname;
    // print_r($opportunity);
    require_once('hana.php');
    $arrDat=json_decode(json_encode(Hana::Select("UPDATE SBOINALMOTORS.OOPR O 
                                                    SET 
                                                        O.\"U_SF_firstname\" = '{$opportunity->client->firstName}',
                                                        O.\"U_SF_secondSureName\" = '{$opportunity->client->secondSurname}',
                                                        O.\"U_SF_sureName\" = '{$opportunity->client->firstSurname}'
                                                    WHERE O.\"OpprId\" = '{$id}'")),true);
    return $arrDat; 
}
function actualizaEstadoOp($oppId,$estado){
    require_once('hana.php');
    $arrDat=json_decode(json_encode(Hana::Execute("UPDATE SBOINALMOTORS.OOPR O SET O.\"U_SF_SEND\" = '$estado' WHERE O.\"U_SF_ID\"='$oppId'")),true);
    return $arrDat;
}
function buscaCodVendedor($rutVndd){
    require_once('hana.php');
    $SlpCode="";
    $arrDat=json_decode(json_encode(Hana::Select("select top 10 O.\"SlpCode\" from SBOINALMOTORS.OSLP O where O.\"Memo\" = '$rutVndd'")),true);
    if(isset($arrDat[0]['SlpCode'])){
        $SlpCode=$arrDat[0]['SlpCode'];
    }
    return $SlpCode;
}
function buscaStage(){
    require_once('hana.php');
    $stageCode="";
    $arrDat=json_decode(json_encode(Hana::Select("SELECT T0.\"Num\" FROM SBOINALMOTORS.OOST T0 ")),true);
    if(isset($arrDat[0]['Num'])){
        $stageCode=$arrDat[0]['Num'];
    }
    return $stageCode;
}
function guardaNuevoVendedor($opportunity){
    require_once('hana.php');
    $sellerName = addslashes($opportunity->quote->sellerName);
    $sellerRut = addslashes($opportunity->quote->sellerRut);

    //guardamos el vendedor nuevo
    $arrDat=json_decode(json_encode(Hana::Select("INSERT INTO SBOINALMOTORS.OSLP (\"SlpCode\", \"SlpName\", \"Memo\")
    SELECT 
    COALESCE(MAX(O.\"SlpCode\"), 0) + 1,
    '{$sellerName}',
    '{$sellerRut}'
    FROM SBOINALMOTORS.OSLP O")),true);

    //buscamos el código del vendedor creado
    $arrDat=json_decode(json_encode(Hana::Select("select O.\"SlpCode\" from SBOINALMOTORS.OSLP O where O.\"Memo\" = '{$sellerRut}'")),true);
    if(isset($arrDat[0]['SlpCode'])){
        $SlpCode=$arrDat[0]['SlpCode'];
    }
    return $SlpCode;
    

}
function guardaError($oppId,$U_SF_Error){
    require_once('hana.php');
    $U_SF_Error = print_r($U_SF_Error, true);
    $U_SF_Error = mb_substr($U_SF_Error, 0, 150);
    $U_SF_Error = str_replace("'", "''", $U_SF_Error); 
    echo "<hr>"."UPDATE SBOINALMOTORS.OOPR O SET O.\"U_SF_Error\" = '$U_SF_Error' WHERE O.\"U_SF_ID\"='$oppId'";
    $arrDat=json_decode(json_encode(Hana::Execute("UPDATE SBOINALMOTORS.OOPR O SET O.\"U_SF_Error\" = '$U_SF_Error' WHERE O.\"U_SF_ID\"='$oppId'")),true);
    echo "resultado: ".$arrDat;
    return $arrDat;
}
function buscaVehiculoEntregado(){
    require_once('hana.php');
    $arrDat=json_decode(json_encode(Hana::Select("SELECT 
                OP.\"U_SF_ID\",
                OP.\"U_SF_MOTID\",
                OP.\"OpprId\"       AS ID_Oportunidad,
                OP.\"Name\"         AS Nombre_Oportunidad,
                OP.\"CardCode\"     AS Codigo_cliente,
                OP.\"CardName\"     AS Nombre_cliente,
                OP.\"U_SF_firstname\",
                OP.\"U_SF_secondSureName\",
                OP.\"U_SF_sureName\",
                OP.\"U_SF_secondName\",
                OP.\"U_SF_ItemCodeVH\",                                              
                OP.\"SlpCode\"      AS Codigo_Vendedor,
                OP.\"U_SF_oldMaterialNumber\",
                OP.\"RealSumLoc\",

                BP.\"CardCode\"     AS CardCode_cliente,
                BP.\"CardName\"     AS CardName_cliente,
                BP.\"Address\"      AS Address_cliente,
                BP.\"GroupCode\"    AS GroupCode_cliente,
                BP.\"E_Mail\",
                BP.\"Phone1\",

                B1.\"Street\",
                B1.\"City\",
                B1.\"County\"       AS comuna,    

                T1.\"SlpName\"      AS Nombre_Vendedor,

                T2.\"DocNum\"       AS DocNum_Cot,
                T2.\"DocEntry\"     AS DocEntry_Cot,
                T3.\"ItemCode\"     AS ItemCode_Cot_producto,

                X4.\"DocNum\"       AS DocNum_OV,
                X4.\"DocEntry\"     AS DocEntry_OV,

                T5.\"ItemCode\"     AS ItemCode_Facturado,

                T6.\"DocNum\"       AS DocNum_Factura,
                T6.\"FolioNum\"     AS Folio_Factura,
                T6.\"DocEntry\"     AS DocEntry_Factura,
                T6.\"CardName\"     AS CardName_Factura,
                T6.\"DocDate\"      AS DocDate_Factura,

                T8.\"OnHand\"       AS Stock,
                T8.\"ItemCode\"     AS ItemCode_stock,
                E6.\"U_SF_Patente\" AS Patente,
                E6.\"DocDate\"	  AS Fecha_Entrega
            FROM SBOINALMOTORS.OOPR OP

            INNER JOIN SBOINALMOTORS.OCRD BP 
                ON OP.\"CardCode\" = BP.\"CardCode\"

            INNER JOIN SBOINALMOTORS.CRD1 B1 
                ON OP.\"CardCode\" = B1.\"CardCode\" 
            AND B1.\"CreateDate\" = (
                    SELECT MAX(BX.\"CreateDate\")
                    FROM SBOINALMOTORS.CRD1 BX
                    WHERE BX.\"CardCode\" = OP.\"CardCode\"
                )

            INNER JOIN SBOINALMOTORS.OPR1 T0
                ON OP.\"OpprId\" = T0.\"OpprId\"

            LEFT JOIN SBOINALMOTORS.OSLP T1
                ON OP.\"SlpCode\" = T1.\"SlpCode\"

            LEFT JOIN SBOINALMOTORS.OQUT T2
                ON T0.\"DocNumber\" = T2.\"DocNum\"
                AND T0.\"ObjType\" = '23'

            LEFT JOIN SBOINALMOTORS.QUT1 T3
                ON T2.\"DocEntry\" = T3.\"DocEntry\"

            LEFT JOIN SBOINALMOTORS.RDR1 T4
                ON T3.\"TrgetEntry\" = T4.\"DocEntry\"
                AND T3.\"TargetType\" = '17'
                AND T3.\"LineNum\" = T4.\"BaseLine\"

            LEFT JOIN SBOINALMOTORS.ORDR X4
                ON T4.\"DocEntry\" = X4.\"DocEntry\"
            
            LEFT JOIN SBOINALMOTORS.INV1 T5
                ON T4.\"TrgetEntry\" = T5.\"DocEntry\"
                AND T4.\"TargetType\" = '13'
                AND T4.\"LineNum\" = T5.\"BaseLine\"

            LEFT JOIN SBOINALMOTORS.OINV T6
                ON T5.\"DocEntry\" = T6.\"DocEntry\"
                AND T6.\"isIns\" = 'Y'

            LEFT JOIN SBOINALMOTORS.DLN1 E5
                ON T5.\"TrgetEntry\" = E5.\"DocEntry\"
                AND T5.\"TargetType\" = '15'
                AND T5.\"LineNum\" = E5.\"BaseLine\"

            LEFT JOIN SBOINALMOTORS.ODLN E6
                ON E5.\"DocEntry\" = E6.\"DocEntry\"

            LEFT JOIN SBOINALMOTORS.OITM T7
                ON T3.\"ItemCode\" = T7.\"ItemCode\"

            LEFT JOIN SBOINALMOTORS.OITW T8
                ON T3.\"ItemCode\" = T8.\"ItemCode\" AND T8.\"WhsCode\" = 'CM1002'

            WHERE 
                T0.\"DocNumber\" <> 0 
                AND T7.\"ItmsGrpCod\" IN (100, 101) 
                AND OP.\"U_SF_SEND\" = 'N'")),true);
    
    echo "<pre>";
    print_r($arrDat);
    if(isset($arrDat[0]['PATENTE'])){
        return $arrDat;
    }else{
        return [];
    }
    
}
?>