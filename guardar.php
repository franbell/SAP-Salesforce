<?php
require_once('../../lib/manager.php');
$consulta = new Sap();
$edicion = '';

if($_SESSION['edicion']=='N'){
    $edicion = 'disabled';
}
$usuario = $_SESSION['usuario'];
$datos = [
        'CardCode'=>'C'.str_replace('-','',$_POST['CardCode']),
        'FederalTaxID'=>$_POST['CardCode'],
        'CardName'=>$_POST['CardName'],
        'Notes'=>$_POST['Notes'],
        'EmailAddress'=>$_POST['EmailAddress'],
        'Phone1'=>$_POST['Phone1'],
        'Phone2'=>$_POST['Phone2'],
        'Cellular'=>$_POST['Cellular'],
        'Website'=>$_POST['Website'],
        'GroupCode'=>$_POST['GroupCode'],
        'PayTermsGrpCode'=>$_POST['PayTermsGrpCode'],
        'BPAddresses' => $_POST['BPAddresses'],
        'ContactEmployees' => $_POST['ContactEmployees']
];

$clientes =json_decode(json_encode($consulta->Post('/b1s/v1/BusinessPartners',$datos)),true);
if(isset($clientes['error'])){
    print_r('Error: '.$clientes['error']['message']['value']);
}else{ 
  
    print_r(json_encode($clientes)); 
}

    
 
?>