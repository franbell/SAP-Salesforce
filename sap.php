<?php

class Sap {
    
    private static function host(){    
        global $sap_host ;
        //$sap_host = "https://172.16.12.24:50000/b1s/v1/";
        return $sap_host;
     }
     
    

    private static function Conexion(){    
      global $sap_UserName;
      global $sap_Password;
      global $sap_CompanyDB;

        $parametros = [
                      "UserName" => $sap_UserName,
                      "Password" => $sap_Password,
                      "CompanyDB" => $sap_CompanyDB
                     ];
        $curl = curl_init();      
        curl_setopt($curl, CURLOPT_URL, self::host().'Login');
        curl_setopt($curl, CURLOPT_VERBOSE, 0);
        curl_setopt($curl, CURLOPT_POST, 1);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST,false);
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($parametros));
        $respuesta = curl_exec($curl);
        $session_sap = json_decode($respuesta);
         echo "<pre>";
          print_r( $respuesta);
         print_r($session_sap);
        // die();
        if(!curl_errno($curl)){
          //$info = curl_getinfo($curl);   
          
          if(isset($session_sap->{'SessionId'})) {
            
            $sessionId = $session_sap->{'SessionId'};
          } 
          else{
           
            $sessionId = $session_sap->{'error'}->{'message'}->{'value'};
          }
         
        } else {
          
          echo 'Error: ' . curl_error($curl);
        
        }
        curl_close($curl);
    
        return $sessionId; 
    
      }

      private static function Salir(){
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, self::host().'Logout');
        curl_setopt($curl, CURLOPT_VERBOSE, 0);
        curl_setopt($curl, CURLOPT_POST, 1);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST,false);
        curl_exec($curl);
        curl_close($curl);
      
      }

      public static function Get($servicio,$busqueda){
        $sesion = self::Conexion();
        $routeId = '.node2';
        $headers[] = 'Cookie: B1SESSION='. $sesion . '; ROUTEID=' . $routeId . ';';
        $idcl = "(".$busqueda.")";   
   
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curl, CURLOPT_URL, self::host().$servicio.$idcl);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST,false);
        $response = curl_exec($curl);
        $respuesta = json_decode($response);
        self::Salir();
        return $respuesta;
      }
      public static function GetSin($servicio){
        $sesion = self::Conexion();
        $routeId = '.node2';
        $headers[] = 'Cookie: B1SESSION='. $sesion . '; ROUTEID=' . $routeId . ';';
        // $idcl = "(".$busqueda.")";   
        echo  self::host().$servicio;
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curl, CURLOPT_URL, self::host().$servicio);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST,false);
        $response = curl_exec($curl);
        $respuesta = json_decode($response);
        self::Salir();
        return $respuesta;
      }      
      public static function GetCampos($servicio,$campos){
        $sesion = self::Conexion();
        $routeId = '.node2';
        $headers[] = 'Cookie: B1SESSION='. $sesion . '; ROUTEID=' . $routeId . ';';
        $filter = '?$select=' . rawurlencode($campos);
        $curl = curl_init();        
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curl, CURLOPT_URL, self::host().$servicio.$filter);
        curl_setopt($curl, CURLOPT_VERBOSE, 0);
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, 'GET');
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST,false);
        $response = curl_exec($curl);    
        $respuesta = json_decode($response);
        self::Salir();
        return $respuesta;
      }
      

      public static function PostNoId($servicio,$datos){
         $dato_envio = json_encode($datos);
        $sesion = self::Conexion();
        $headers[0] = 'Cookie: B1SESSION=' . $sesion . '; ROUTEID=.node2;';
        $curlinsert = curl_init();
    
        curl_setopt($curlinsert, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curlinsert, CURLOPT_URL, self::host() . $servicio);
        curl_setopt($curlinsert, CURLOPT_VERBOSE, true);  // Optional, useful for debugging
        curl_setopt($curlinsert, CURLOPT_POST, true);
        curl_setopt($curlinsert, CURLOPT_SSL_VERIFYPEER, true);  // Consider enabling SSL verification
        curl_setopt($curlinsert, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curlinsert, CURLOPT_POSTFIELDS, $dato_envio);
        curl_setopt($curlinsert, CURLOPT_SSL_VERIFYHOST,false);
    
        $response = curl_exec($curlinsert);
    
        if(curl_errno($curlinsert)) {
            // Capture cURL error if any
           /*  echo 'cURL Error: ' . curl_error($curlinsert); */
            curl_close($curlinsert);
            self::Salir();
            return null;  // Return null or an error message if needed
        }
    
        // Decode the response if it's valid
        $resultado = json_decode($response);
    
        if (json_last_error() !== JSON_ERROR_NONE) {
            /* echo 'Error decoding JSON response: ' . json_last_error_msg(); */
            curl_close($curlinsert);
            self::Salir();
            return null;  // Return null or handle the error
        }
    
        curl_close($curlinsert);
        self::Salir();
    
        return $resultado;
       
      }
      public static function Post($servicio,$datos){
      
       
        $dato_envio = json_encode($datos);
        $sesion = self::Conexion();    
        $headers[0] = 'Cookie: B1SESSION='. $sesion . '; ROUTEID=.node2;';        
        // $idcl = "(".$id.")";
        $curlinsert = curl_init();  
        // echo self::host().$servicio.$idcl;        
        // echo $dato_envio."<br>";

        curl_setopt($curlinsert, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curlinsert, CURLOPT_URL, self::host().$servicio);
        curl_setopt($curlinsert, CURLOPT_VERBOSE, true);
        curl_setopt($curlinsert, CURLOPT_POST, true);
        curl_setopt($curlinsert, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($curlinsert, CURLOPT_SSL_VERIFYHOST,false);
        curl_setopt($curlinsert, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curlinsert, CURLOPT_POSTFIELDS, $dato_envio);     
        
        try {
          $response = curl_exec($curlinsert); 
         
        } catch (Exception $e) {
             echo 'Excepción capturada: ',  $e->getMessage(), "\n";
        }
         
        $resultado = json_decode($response);        
        curl_close($curlinsert);   
        
        self::Salir();
        return $resultado;
       
      }
      public static function PatchFull($servicio,$paramertro,$datos){
        
        $sesion = self::Conexion();  
        $routeId = '.node2';
        $headers[0] = 'Cookie: B1SESSION='. $sesion . '; ROUTEID=' . $routeId . ';';
        $headers[1] = 'B1S-ReplaceCollectionsOnPatch: true';        
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curl, CURLOPT_URL, self::host().$servicio.'('.$paramertro.')');
        curl_setopt($curl, CURLOPT_VERBOSE, 0);
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, 'PATCH');
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);   
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST,false);
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($datos)); 
        $response = curl_exec($curl);       
        curl_close($curl);
        $resultado = json_decode($response);       
        self::Salir();
        return $resultado;     
       
      }

      public static function Patch($servicio,$paramertro,$datos){
        
        $sesion = self::Conexion();  
        $routeId = '.node2';
        $headers[0] = 'Cookie: B1SESSION='. $sesion . '; ROUTEID=' . $routeId . ';';
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        echo "<hr>".self::host().$servicio.'('.$paramertro.')';
        curl_setopt($curl, CURLOPT_URL, self::host().$servicio.'('.$paramertro.')');
        curl_setopt($curl, CURLOPT_VERBOSE, 0);
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, 'PATCH');
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);   
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST,false);
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($datos)); 
        $response = curl_exec($curl);
        curl_close($curl);
        $resultado = json_decode($response);
        if(isset($resultado->{'error'})) {
            $salida = $resultado;//'Error: '.$resultado->{'error'}->{'message'}->{'value'};
        } 
        else{
            $salida = $resultado;//'OK';
        }        
        self::Salir();
        return $salida;     
       
      }
      
      

      

}
?>