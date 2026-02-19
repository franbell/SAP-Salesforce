<?php
require_once('config.php');
class AuthDealer
{
    private $clientId;
    private $clientSecret;
    private $tokenUrl;
    private $opportunitiesUrl;
    private $winOppUrl;
    private $lostOppUrl;
    private $pnOppUrl;
    private $pjOppUrl;
    private $directorio         = 'oppLeida'; 
    private $directorioProcesada = 'oppProcesada'; 
    private $dirLog ='log';

    public function __construct()
    {
        $this->clientId = $GLOBALS['clientId'];
        $this->clientSecret = $GLOBALS['clientSecret'];
        $this->tokenUrl = $GLOBALS['tokenUrl'];
        $this->opportunitiesUrl = $GLOBALS['opportunitiesUrl'];
        $this->winOppUrl = $GLOBALS['winOppUrl'];
        $this->lostOppUrl = $GLOBALS['lostOppUrl'];
        $this->pnOppUrl = $GLOBALS['pnOppUrl'];
        $this->pjOppUrl = $GLOBALS['pjOppUrl'];

        // Crear el directorio si no existe
        if (!file_exists($this->directorio)) {
            mkdir($this->directorio, 0777, true);
        }        
        if (!file_exists($this->dirLog)) {
            mkdir($this->dirLog, 0777, true);
        }
        if (!file_exists($this->directorioProcesada)) {
            mkdir($this->directorioProcesada, 0777, true);
        }        
    }
    public function getToken()
    {
        $headers = [
            'client_id: ' . $this->clientId,
            'client_secret: ' . $this->clientSecret,
            'grant_type: CLIENT_CREDENTIALS',
            'scope: DEALER',
        ];

        $curl = curl_init();

        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curl, CURLOPT_URL, $this->tokenUrl);
        curl_setopt($curl, CURLOPT_VERBOSE, false); // Puedes cambiar a true para depuración
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);

        try {
            $response = curl_exec($curl);
            if ($response === false) {
                throw new Exception(curl_error($curl), curl_errno($curl));
            }
            $resultado = json_decode($response);
        } catch (Exception $e) {
            echo 'Excepción capturada: ', $e->getMessage(), "\n";
            $resultado = null;
        } finally {
            curl_close($curl);
        }

        if ($resultado && isset($resultado->access_token)) {
            return $resultado->access_token;
        }

        return null;
    }
    public function getOpportunities($accessToken, $sucursal)
    {
        $url = $this->opportunitiesUrl . '?sucursal=' . $sucursal;
        $headers = [
            'Authorization: Bearer ' . $accessToken,
            'client_id: ' . $this->clientId,
            'client_secret: ' . $this->clientSecret,
            'Content-Type: application/json',
        ];

        $curl = curl_init();

        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);

        try {
            $response = curl_exec($curl);
             if ($response === false) {
                throw new Exception(curl_error($curl), curl_errno($curl));
            }
            $resultado = json_decode($response);
        } catch (Exception $e) {
            echo 'Excepción capturada: ', $e->getMessage(), "\n";
            $resultado = null;
        } finally {
            curl_close($curl);
        }

        return $resultado;
    }
    public function winOpp($accessToken,$bodyData) 
    {
        $headers = [
            'Authorization: Bearer ' . $accessToken,
            'client_id: ' . $this->clientId,
            'client_secret: ' . $this->clientSecret,
            'Content-Type: application/json',
        ];

        $body = json_encode($bodyData);

        $curl = curl_init();

        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curl, CURLOPT_URL, $this->winOppUrl);
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, 'PATCH'); // Usar el método PATCH
        curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);

        try {
            $response = curl_exec($curl);
            if ($response === false) {
                throw new Exception(curl_error($curl), curl_errno($curl));
            }
            $resultado = json_decode($response);
        } catch (Exception $e) {
            echo 'Excepción capturada: ', $e->getMessage(), "\n";
            $resultado = null;
        } finally {
            curl_close($curl);
        }

        return $resultado;
    } 
    public function lostOpp($accessToken,$bodyData) 
    {
        $headers = [
            'Authorization: Bearer ' . $accessToken,
            'client_id: ' . $this->clientId,
            'client_secret: ' . $this->clientSecret,
            'Content-Type: application/json',
        ];

        $body = json_encode($bodyData);

        $curl = curl_init();
        // echo "--- REQUEST DETAILS ---\n";
        // echo "URL: " .  $this->lostOppUrl . "\n";
        // echo "Headers: \n";
        // print_r($headers);
        // echo "Body: \n";
        // print_r($body);
        // echo "\n-----------------------\nRESPONSE";
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curl, CURLOPT_URL, $this->lostOppUrl);
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, 'PATCH'); // Usar el método PATCH
        curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);

        try {
            $response = curl_exec($curl);
            if ($response === false) {
                throw new Exception(curl_error($curl), curl_errno($curl));
            }
            $resultado = json_decode($response);
        } catch (Exception $e) {
            echo 'Excepción capturada: ', $e->getMessage(), "\n";
            $resultado = null;
        } finally {
            curl_close($curl);
        }

        return $resultado;
    }  
    public function closeOppPN($accessToken,$bodyData) 
    {
        $headers = [
            'Authorization: Bearer ' . $accessToken,
            'client_id: ' . $this->clientId,
            'client_secret: ' . $this->clientSecret,
            'Content-Type: application/json',
        ];

        $body = json_encode($bodyData);

        $curl = curl_init();
        echo "<pre>";
        print_r($headers);
        print_r($this->pnOppUrl);
        print_r($body);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curl, CURLOPT_URL, $this->pnOppUrl);
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, 'PATCH'); // Usar el método PATCH
        curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);

        try {
            $response = curl_exec($curl);
            if ($response === false) {
                throw new Exception(curl_error($curl), curl_errno($curl));
            }
            $resultado = json_decode($response);
        } catch (Exception $e) {
            echo 'Excepción capturada: ', $e->getMessage(), "\n";
            $resultado = null;
        } finally {
            curl_close($curl);
        }

        return $resultado;
    }  
    public function closeOppPJ($accessToken,$bodyData) 
    {
        $headers = [
            'Authorization: Bearer ' . $accessToken,
            'client_id: ' . $this->clientId,
            'client_secret: ' . $this->clientSecret,
            'Content-Type: application/json',
        ];

        $body = json_encode($bodyData);

        $curl = curl_init();

        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curl, CURLOPT_URL, $this->pjOppUrl);
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, 'PATCH'); // Usar el método PATCH
        curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);

        try {
            $response = curl_exec($curl);
            if ($response === false) {
                throw new Exception(curl_error($curl), curl_errno($curl));
            }
            $resultado = json_decode($response);
        } catch (Exception $e) {
            echo 'Excepción capturada: ', $e->getMessage(), "\n";
            $resultado = null;
        } finally {
            curl_close($curl);
        }

        return $resultado;
    }          
    public function guardaJson($opportunities)
    {
        if (isset($opportunities->data) && is_array($opportunities->data)) {
            foreach ($opportunities->data as $opportunityData) {
                if (isset($opportunityData->opportunity->id)) {
                    $id = $opportunityData->opportunity->id;
                    $nombreArchivo = $this->directorio . '/' . $id . '.json';
                    $contenidoJson = json_encode($opportunityData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

                    if (file_put_contents($nombreArchivo, $contenidoJson) !== false) {
                        $resultado = "Archivo JSON '$nombreArchivo' creado con éxito.\n";
                    } else {
                        $resultado = "Error al crear el archivo JSON '$nombreArchivo'.\n";
                    }
                } else {
                    $resultado = "La oportunidad no tiene un 'id', no se creará el archivo JSON.\n";
                }
            }
        } else {
            $resultado = "No se pudieron obtener las oportunidades o el formato de la respuesta es incorrecto.\n";
        }
        return $resultado;
    }   
    public function mueveArchivo($nombreArchivo)
    {
        $nuevoNombre = $this->directorioProcesada . '/' . basename($nombreArchivo);
        if (rename($this->directorio.'/'.$nombreArchivo, $nuevoNombre)) {
            return "Archivo '$nombreArchivo' movido a '$nuevoNombre' con éxito.\n";
        } else {
            return "Error al mover el archivo '$nombreArchivo' a '$nuevoNombre'.\n";
        }
    }  
    public function guardaLog($logData)
    {
        $fechaActual = date('d_m_Y');
        $horaActual = date('H_i:s');
        $nombreArchivo = $this->dirLog . '/log_' . $fechaActual . '.log';

        $lineaLog = str_replace('_','-',$fechaActual) . ' ' . str_replace('_',':',$horaActual) . ' -> ';
        $lineaLog .= $logData; // Concatena los campos del array con ';'
        $lineaLog .= "\n"; // Agrega un salto de línea al final

        try {
            if (file_put_contents($nombreArchivo, $lineaLog, FILE_APPEND | LOCK_EX) !== false) {
                return "OK";
            } else {
                return "ERROR: No se pudo escribir en el archivo de log '$nombreArchivo'.";
            }
        } catch (Exception $e) {
            return "ERROR: " . $e->getMessage();
        }
    }      
}



?>