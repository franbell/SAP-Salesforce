<?php

class Hana {
    private static $connection;

    // Método para obtener la conexión persistente
    private static function connect() {
        global $hana_servername, $hana_userName, $hana_password, $hana_base;

        if (!self::$connection) {
            $driver = "HDBODBC";
            $dsn = "Driver=$driver;ServerNode=$hana_servername;Database=$hana_base;CHAR_AS_UTF8=true;";

            self::$connection = odbc_connect($dsn, $hana_userName, $hana_password, SQL_CUR_USE_ODBC);
            if (!self::$connection) {
                throw new Exception("Error al conectar a HANA: " . odbc_errormsg());
            }
        }
        return self::$connection;
    }

    // Método para cerrar la conexión manualmente (si es necesario)
    public static function close() {
        if (self::$connection) {
            odbc_close(self::$connection);
            self::$connection = null;
        }
    }

    // Método para ejecutar consultas
	public static function Select($sql) {
		try {
			$conn = self::connect();
			$result = odbc_exec($conn, $sql);

			if (!$result) {
				throw new Exception("Error en la consulta: " . odbc_errormsg($conn));
			}

			$output = [];
			// Iterar filas: si no hay filas, no se agrega nada
			while (true) {
				$row = @odbc_fetch_object($result); // @ evita warning
				if ($row === false) break;
				$output[] = $row;
			}

			odbc_free_result($result);
			return $output;

		} catch (Exception $e) {
			return "Error: " . $e->getMessage();
		}
	}


    public static function Execute($sql) {
        try {
            $conn = self::connect();
            $result = odbc_exec($conn, $sql);
    
            if (!$result) {
                throw new Exception("Error en la consulta: " . odbc_errormsg($conn));
            }
    
            // Opcional: contar filas afectadas (no siempre confiable con HANA)
            $rowsAffected = odbc_num_rows($result);
            odbc_free_result($result);
            return $rowsAffected; // o simplemente return true;
        } catch (Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }
}


?>
