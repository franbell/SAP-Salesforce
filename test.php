<?php 
// phpinfo();
// die();
include('config.php');
include_once('sap.php');
$consultar = new Sap();

$sap_host =$arrParametros['SAP']['host'];
$sap_UserName =$arrParametros['SAP']['UserName'];
$sap_Password = $arrParametros['SAP']['Password'];
$sap_CompanyDB = $arrParametros['SAP']['CompanyDB'];

$hana_servername =$arrParametros['HANA']['servername']; 
$hana_userName =$arrParametros['HANA']['userName'];
$hana_password =$arrParametros['HANA']['password']; 
$hana_base = $arrParametros['HANA']['base'];

require_once('hana.php');


//ACTUALIZA ESTADO
// actualizaEstadoOp('006RM00000ZjyOrYAJ','Y');
// function actualizaEstadoOp($oppId,$estado){
    // require_once('hana.php');
    // $arrDat=json_decode(json_encode(Hana::Execute("UPDATE SBOINALMOTORS.OOPR O SET O.\"U_SF_SEND\" = '$estado' WHERE O.\"U_SF_ID\"='$oppId'")),true);
    // return $arrDat;
// } 
// die();


//$texto = "X18CVTHVSEG-25MY";
/* $partes = explode("-", $texto);
$resultado = $partes[0];


 */
// function limpiar($txt) {
    // $txt = mb_convert_encoding($txt, 'UTF-8', 'auto');
    // $txt = str_replace(['Ñ', 'ñ'], ['N', 'n'], $txt);
    // $txt = strtr($txt, [
        // 'Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U',
        // 'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u'
    // ]);
    // $txt = preg_replace('/\s+/', '', $txt); // ❗ quita todos los espacios
    // $txt = preg_replace('/[\x00-\x1F\x7F\xA0]/u', '', $txt);
    // $txt = mb_strtolower($txt, 'UTF-8');
    // return $txt;
// }

 // $region="Región Metropolitana de Santiago";
 // $arrDat=json_decode(json_encode(Hana::Select("SELECT * FROM SBOINALMOTORS.OCST O  ")),true);
	// foreach ($arrDat as $id => $dato) {
		// $nombre = limpiar($dato['Name']);
		// $regionNorm = limpiar($region);

		// echo "<br>Comparando: [$nombre] == [$regionNorm]";

		// if ($nombre === $regionNorm) {
			// echo "<br>✅ Encontrada: " . $dato['Code'];
			// break;
		// }
	// }
 // echo "<pre>";
// //print_r($arrDat);

 // die();

//================================================================== 
//PRUEBA BUSCA PRODUCTOS 
//==================================================================
  echo "<br>PRUEBA BUSCA PRODUCTOS ";
 $strProd='GRS44AT28H -25DCM';
 $arrDat=json_decode(json_encode(Hana::Select("SELECT * FROM SBOINALMOTORS.OITM O WHERE O.\"ItemCode\" = '$strProd' ")),true);
// //$arrDat=json_decode(json_encode(Hana::Select("SELECT * FROM SBOINALMOTORS.OITM O WHERE O.\"ItemName\" like '%12MTGASI%' ")),true);
 if(empty($arrDat)){
	 echo "<br>NO SE ECUENTRA PRODUCTO....==> ".$strProd;
 }
 echo "<pre>";
 print_r($arrDat);
 die() ;

//==================================================================
//PRUEBA BUSCA OPORTUNIDAD
//==================================================================
	// $consecutiveOpp='OP-202509-148111';
	// $arrDat=json_decode(json_encode(Hana::Select("SELECT TOP 1 O.\"OpprId\" AS \"ID_Oportunidad\" 
											      // FROM SBOINALMOTORS.OOPR O 
												  // WHERE O.\"U_SF_consecutiveOpp\" = '$consecutiveOpp' 
												  // ORDER BY O.\"OpprId\" DESC
												  
												  // ")),true);
	// echo "<pre>";
	// print_r($arrDat);
	// die();
	
//==================================================================
//PRUEBA BUSCA COTIZACION
//==================================================================
// $id='006RM00000YyPCrYAN';
// $consecutiveOpp='OP-202509-148111';
// $arrDat=json_decode(json_encode(Hana::Select("SELECT DISTINCT 
			// OP.\"U_SF_consecutiveOpp\",
            // OP.\"OpprId\"              AS \"ID_Oportunidad\",
            // OP.\"Name\"                AS \"Nombre_Oportunidad\",
            // OP.\"CardCode\"            AS \"Codigo_Cliente\",
            // OP.\"CardName\"            AS \"Nombre_Cliente\",
            // T1.\"SlpName\"             AS \"Nombre_Vendedor\",
            // T2.\"DocNum\"              AS \"Nro_Cotizacion\",
            // T2.\"DocEntry\"            AS \"DocEntry_Cotizacion\",
            // T2.\"DocDate\"             AS \"Fecha_Cotizacion\",
            // T2.\"CardName\"            AS \"Cliente_Cotizacion\",
			// T2.\"U_SF_consecutiveOpp\" AS \"consecutiveOpp\"
        // FROM SBOINALMOTORS.OOPR OP
        // INNER JOIN SBOINALMOTORS.OCRD BP 
            // ON OP.\"CardCode\" = BP.\"CardCode\"
        // LEFT JOIN SBOINALMOTORS.OSLP T1 
            // ON OP.\"SlpCode\" = T1.\"SlpCode\"
        // INNER JOIN SBOINALMOTORS.OPR1 T0 
            // ON OP.\"OpprId\" = T0.\"OpprId\"
        // LEFT JOIN SBOINALMOTORS.OQUT T2 
            // ON T0.\"DocNumber\" = T2.\"DocNum\" 
           // AND T0.\"ObjType\" = '23'
		// WHERE OP.\"U_SF_consecutiveOpp\" = '$consecutiveOpp'  and T2.\"DocEntry\" is not null 
        // ORDER BY OP.\"OpprId\", T2.\"DocNum\"

								// ")),true);
// echo "<br>".$arrDat[0]['DocEntry_Cotizacion'];								
// echo "<pre>";

// print_r($arrDat);
// die();
// $arrDat=json_decode(json_encode(Hana::Select("SELECT  OP.\"DocEntry\" , OP.\"DocNum\",OP.\"CardCode\" FROM SBOINALMOTORS.OOPR OP 
										      // WHERE OP.\"DocEntry\" = 126
								// ")),true);
// echo "<hr><pre>";
// print_r($arrDat);
// die();

//==================================================================
//PRUEBA BUSCA ENVIO FACTURA
//==================================================================
echo "<br>PRUEBA BUSCA ENVIO FACTURA";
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

                                                WHERE 
												T0.\"DocNumber\"<>0 and 
												T7.\"ItmsGrpCod\" in (100,101) 
												--and OP.\"U_SF_SEND\"='N' 
												--and T6.\"FolioNum\" is not null
												--and B1.\"Street\" is not null
												and OP.\"U_SF_consecutiveOpp\" = 'OP-202509-141701'
													
													")),true);
echo "<pre>";
print_r($arrDat);
die();



///====================================================================================================
///====================================================================================================
$clientes = json_decode(json_encode($consultar->Get('BusinessPartners','\'C070288300-8\'')),true);

echo "<h3>1.-PRUEBA COMUNICACION SAP</h3>";
if (isset($clientes['CardCode']) && !empty($clientes['CardCode'])) {
    echo "ESTADO DE COMUNIACION ES: OK";
}else{
    if($clientes['error']['code']!= -2028){
        echo "ESTADO DE COMUNIACION ES: NO OK<BR>";
        echo "<pre>";
        print_r($clientes);
        echo "</pre>";
    }else{
        echo "ESTADO DE COMUNIACION ES: OK";
    }
}
echo "<hr>";

/**-------------------------------------------------------------------------------------------- */

echo "<h3>2.-PRUEBA COMUNICACION HANNA</h3>";
require_once('hana.php');
$arrDat=json_decode(json_encode(Hana::Select("SELECT  * FROM SBOINALMOTORS.OOPR O  where O.\"OpprId\"='183' ")),true);
  
if (isset($arrDat[0]['CardCode']) || empty($arrDat)) {
    echo "ESTADO DE COMUNIACION ES: OK";
}else{
        echo " <pre>"; 
        echo "ESTADO DE COMUNIACION ES: NO OK<BR>";
        print_r($arrDat);
        echo " </pre>"; 

}
echo "<hr>";                                             

/**-------------------------------------------------------------------------------------------- */

include_once('class.php');

echo "<h3>3.-PRUEBA COMUNICACION API SALESFORCE</h3>";
try {
    $authDealer = new AuthDealer();
    $accessToken = $authDealer->getToken();
    if ($accessToken) {
        echo "TOKEN OBTENIDO CON EXITO ";
    }
} catch (Exception $e) {
    $msgTxt = "Error General: " . $e->getMessage();
    echo $msgTxt;
     

}    
die();
?>