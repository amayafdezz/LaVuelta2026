<?php
/*
 * Clase GestorBaseDatos - Capa de Modelo y Persistencia (LaVuelta2026)
 * 
 * Gestiona la conexión con el servidor MySQL, la creación y mantenimiento de la
 * base de datos en Tercera Forma Normal (3FN), la importación de datos desde
 * ficheros heterogéneos (SQL, CSV, JSON y XML), la extracción web mediante scraping
 * y las consultas SQL necesarias para generar las clasificaciones oficiales de LaVuelta 2026.
 *
 * v1 - Jaime Solís Martínez 
 * v2 - B. Cristina Pelayo García-Bustelo
 */

declare(strict_types=1);
require_once 'scraper.php';

class GestorBaseDatos
{
    /* URL base que contiene las clasificaciones para usar en el scraper */
    private string $urlBaseEtapa = "https://www.lavuelta.es/es/clasificaciones/etapa-";

    /* Datos de conexión con la base de datos */
    private string $server;     // Nombre del servidor donde está la base de datos 
    private string $username;   // Usuario de conexión a la base de datos 
    private string $password;   // Contraseña de conexión a la base de datos 
    private string $database;   // Nombre de la base de datos a utilizar 

    public function __construct()
    {
        $this->server   = "localhost";
        $this->username = "DBUSERSEW";
        $this->password = "DBPSWDSEW";
        $this->database = "lavuelta2026";
    }
    
    /* Establece una conexión con el servidor de bases de datos MySQL */
    private function conectarServidor(): mysqli
    {
        try {
            return new mysqli($this->server, $this->username, $this->password);
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con el servidor de base de datos: " . $e->getMessage());
        }
    }   

    /* Establece una conexión con la base de datos */
    private function conectarBaseDatos(): mysqli
    {
        try {
            $conexion = new mysqli($this->server, $this->username, $this->password, $this->database);
            $conexion->set_charset("utf8mb4"); /* Codificación de caracteres para nombres con tildes */
            return $conexion;
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con la base de datos '{$this->database}': " . $e->getMessage());
        }
    }

    /* Lee y valida el contenido de un archivo .sql ubicado en la carpeta scripts-SQL */
    private function leerScriptSQL(string $nombreScript): string
    {
        $ruta = __DIR__ . "/scripts-SQL/" . $nombreScript;

        if (!file_exists($ruta)) {
            throw new Exception("No se encuentra el archivo '$ruta'.");
        }

        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            throw new Exception("No se pudo leer el contenido de '$ruta'.");
        }

        return $contenido;
    }

    
    public function crearBaseDatos(): string
    {
        $conexion = null;

        try {
            /* Lee el script con la creación de la base de datos y sus tablas */
            $script = $this->leerScriptSQL("crearBD-Lavuelta2026.sql");

            /* Conexión al servidor (todavía no existe la base de datos) */
            $conexion = $this->conectarServidor();

            /* El script tiene varias sentencias SQL: se envían todas con multi_query */
            $conexion->multi_query($script);

            /* Se recorren los resultados de todas las sentencias para que se ejecuten
               y para que salte la excepción si alguna de ellas falla */
            do {
                $resultado = $conexion->store_result();
                if ($resultado instanceof mysqli_result) {
                    $resultado->free();
                }
            } while ($conexion->more_results() && $conexion->next_result());

            return "Base de datos 'lavuelta2026' creada correctamente.";
        } catch (mysqli_sql_exception $e) {
            return "Error MySQL al crear la base de datos: " . $e->getMessage();
        } catch (Exception $e) {
            return "Error al crear la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }



    public function borrarBaseDatos(): string
    {
        $conexion = null;

        try {
            /* Lee el script de borrado (DROP DATABASE IF EXISTS lavuelta2026) */
            $script = rtrim(trim($this->leerScriptSQL("borrarBD-Lavuelta2026.sql")), ";");

            /* Conexión al servidor: no se conecta a la base de datos porque se va a eliminar */
            $conexion = $this->conectarServidor();

            $conexion->query($script);

            return "Base de datos 'lavuelta2026' borrada correctamente.";
        } catch (mysqli_sql_exception $e) {
            return "Error MySQL al borrar la base de datos: " . $e->getMessage();
        } catch (Exception $e) {
            return "Error al borrar la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }


    
    public function inicializarBaseDatos(): string
    {
        $conexion = null;

        try {
            /* Lee el script que vacía todas las tablas manteniendo su estructura */
            $script = $this->leerScriptSQL("reinicializarBD-Lavuelta2026.sql");

            /* Conexión al servidor: el propio script selecciona la base de datos con USE */
            $conexion = $this->conectarServidor();

            /* El script tiene varias sentencias: se envían todas con multi_query */
            $conexion->multi_query($script);

            /* Se recorren los resultados para que se ejecuten todas las sentencias
               y para que salte la excepción si alguna falla */
            do {
                $resultado = $conexion->store_result();
                if ($resultado instanceof mysqli_result) {
                    $resultado->free();
                }
            } while ($conexion->more_results() && $conexion->next_result());

            return "Base de datos 'lavuelta2026' reinicializada correctamente: se han vaciado todas las tablas.";
        } catch (mysqli_sql_exception $e) {
            return "Error MySQL al reinicializar la base de datos: " . $e->getMessage();
        } catch (Exception $e) {
            return "Error al reinicializar la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion instanceof mysqli) {
                /* Se reactivan las claves foráneas aunque el script haya fallado a mitad */
                try {
                    while ($conexion->more_results() && $conexion->next_result()) {
                        /* Descarta resultados pendientes para poder lanzar otra consulta */
                    }
                    $conexion->query("SET FOREIGN_KEY_CHECKS = 1");
                } catch (mysqli_sql_exception $e) {
                    /* Si falla, se cierra igualmente la conexión */
                }
                $conexion->close();
            }
        }
    }
    
    
    
    public function cargarCSV(): string
    {
        $conexion = null;
        $sentencia = null;
        $archivo = null;

        try {
            /* Sentencia preparada de inserción (se quita el ; final, prepare admite una sola sentencia) */
            $sql = rtrim(trim($this->leerScriptSQL("insertarEtapa.sql")), ";");

            /* Apertura del archivo CSV */
            $rutaCSV = __DIR__ . "/etapas.csv";
            if (!file_exists($rutaCSV)) {
                throw new Exception("No se encuentra el archivo '$rutaCSV'.");
            }
            $archivo = fopen($rutaCSV, "r");
            if ($archivo === false) {
                throw new Exception("No se pudo abrir el archivo '$rutaCSV'.");
            }

            $conexion = $this->conectarBaseDatos();
            $sentencia = $conexion->prepare($sql);

            /* La primera línea es la cabecera (num;fecha;salida;llegada;distancia;tipo): se descarta */
            fgetcsv($archivo, 0, ";", "\"", "\\");

            $insertadas = 0;

            /* Recorrido del CSV línea a línea, insertando las etapas de una en una */
            while (($linea = fgetcsv($archivo, 0, ";", "\"", "\\")) !== false) {
                if ($linea === [null]) {
                    continue; /* Línea vacía */
                }

                $etapa = (int) $linea[0];
                $fecha = trim($linea[1]);
                $salida = trim($linea[2]);
                $llegada = trim($linea[3]);
                $kilometros = (float) str_replace("km", "", $linea[4]); /* "9.4 km" -> 9.4 */

                $sentencia->bind_param("isssd", $etapa, $fecha, $salida, $llegada, $kilometros);
                $sentencia->execute();
                $insertadas++;
            }

            return "Etapas cargadas correctamente desde etapas.csv: $insertadas etapas insertadas.";
        } catch (mysqli_sql_exception $e) {
            return "Error MySQL al cargar las etapas: " . $e->getMessage();
        } catch (Exception $e) {
            return "Error al cargar las etapas: " . $e->getMessage();
        } finally {
            if ($sentencia instanceof mysqli_stmt) {
                $sentencia->close();
            }
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
            if (is_resource($archivo)) {
                fclose($archivo);
            }
        }
    }

    


    public function cargarJSON(): string
    {
        $conexion = null;
        $sentenciaEquipo = null;
        $sentenciaCorredor = null;

        try {
            /* Sentencias preparadas de inserción (se quita el ; final, prepare admite una sola sentencia) */
            $sqlEquipo = rtrim(trim($this->leerScriptSQL("insertarEquipo.sql")), ";");
            $sqlCorredor = rtrim(trim($this->leerScriptSQL("insertarCorredor.sql")), ";");

            /* Lectura y decodificación del archivo JSON */
            $rutaJSON = __DIR__ . "/../js/recursos/lavuelta.json";
            if (!file_exists($rutaJSON)) {
                throw new Exception("No se encuentra el archivo '$rutaJSON'.");
            }
            $contenido = file_get_contents($rutaJSON);
            if ($contenido === false) {
                throw new Exception("No se pudo leer el archivo '$rutaJSON'.");
            }
            $datos = json_decode($contenido, true);
            if (!is_array($datos) || !isset($datos["equipos"])) {
                throw new Exception("El archivo lavuelta.json no tiene un formato JSON válido.");
            }

            $conexion = $this->conectarBaseDatos();
            $sentenciaEquipo = $conexion->prepare($sqlEquipo);
            $sentenciaCorredor = $conexion->prepare($sqlCorredor);

            $numEquipos = 0;
            $numCorredores = 0;

            foreach ($datos["equipos"] as $equipo) {
                /* El JSON no trae identificador de equipo: se numeran en orden (1, 2, 3...) */
                $idEquipo = $numEquipos + 1;
                $codigoUci = $equipo["codigo_uci"];
                $nombreEquipo = $equipo["nombre"];

                $sentenciaEquipo->bind_param("iss", $idEquipo, $codigoUci, $nombreEquipo);
                $sentenciaEquipo->execute();
                $numEquipos++;

                foreach ($equipo["corredores"] as $corredor) {
                    $dorsal = (int) $corredor["dorsal"];
                    $nombre = $corredor["nombre"] . " " . $corredor["apellidos"];
                    $nacionalidad = $corredor["nacionalidad_codigo"]; /* CHAR(3): código del país */

                    $sentenciaCorredor->bind_param("issi", $dorsal, $nombre, $nacionalidad, $idEquipo);
                    $sentenciaCorredor->execute();
                    $numCorredores++;
                }
            }

            return "Datos cargados correctamente desde lavuelta.json: $numEquipos equipos y $numCorredores corredores.";
        } catch (mysqli_sql_exception $e) {
            return "Error MySQL al cargar equipos y corredores: " . $e->getMessage();
        } catch (Exception $e) {
            return "Error al cargar equipos y corredores: " . $e->getMessage();
        } finally {
            if ($sentenciaEquipo instanceof mysqli_stmt) {
                $sentenciaEquipo->close();
            }
            if ($sentenciaCorredor instanceof mysqli_stmt) {
                $sentenciaCorredor->close();
            }
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }



    
    public function cargarXML(): string
    {
        $conexion = null;
        $sentencia = null;

        try {
            /* Sentencia preparada de inserción (se quita el ; final, prepare admite una sola sentencia) */
            $sql = rtrim(trim($this->leerScriptSQL("insertarAbandono.sql")), ";");

            /* Lectura del archivo XML y creación del objeto SimpleXMLElement */
            $rutaXML = __DIR__ . "/abandonos.xml";
            if (!file_exists($rutaXML)) {
                throw new Exception("No se encuentra el archivo '$rutaXML'.");
            }
            $contenido = file_get_contents($rutaXML);
            if ($contenido === false) {
                throw new Exception("No se pudo leer el archivo '$rutaXML'.");
            }
            $xml = new SimpleXMLElement($contenido); /* Lanza Exception si el XML no es válido */

            $conexion = $this->conectarBaseDatos();
            $sentencia = $conexion->prepare($sql);

            $insertados = 0;

            /* <abandonos> -> <etapa numero="N"> -> <abandono dorsal="D">motivo</abandono> */
            foreach ($xml->etapa as $etapa) {
                $etapaAbandono = (int) $etapa["numero"];

                foreach ($etapa->abandono as $abandono) {
                    $dorsal = (int) $abandono["dorsal"];
                    $motivo = trim((string) $abandono);

                    $sentencia->bind_param("iis", $dorsal, $etapaAbandono, $motivo);
                    $sentencia->execute();
                    $insertados++;
                }
            }

            return "Abandonos cargados correctamente desde abandonos.xml: $insertados abandonos insertados.";
        } catch (mysqli_sql_exception $e) {
            return "Error MySQL al cargar los abandonos: " . $e->getMessage();
        } catch (Exception $e) {
            return "Error al cargar los abandonos: " . $e->getMessage();
        } finally {
            if ($sentencia instanceof mysqli_stmt) {
                $sentencia->close();
            }
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }





    private function descargarDatosEtapa(int $numEtapa): array
    {
        if ($numEtapa === 21) {
            /* Lee la información de la etapa 21 desde el fichero etapa21.csv y la devuelve */
            $archivo = null;
            $corredores = [];

            try {
                $rutaCSV = __DIR__ . "/etapa21.csv";
                if (!file_exists($rutaCSV)) {
                    throw new Exception("No se encuentra el archivo '$rutaCSV'.");
                }
                $archivo = fopen($rutaCSV, "r");
                if ($archivo === false) {
                    throw new Exception("No se pudo abrir el archivo '$rutaCSV'.");
                }

                /* Primera línea: cabecera (Puesto;Corredor;Dorsal;Equipo;Tiempo;Diferencia;Bonificacion;Penalizacion) */
                fgetcsv($archivo, 0, ";", "\"", "\\");

                while (($linea = fgetcsv($archivo, 0, ";", "\"", "\\")) !== false) {
                    if ($linea === [null] || count($linea) < 8) {
                        continue; /* Línea vacía o incompleta */
                    }
                    $corredores[] = new Corredor(
                        trim($linea[0]), trim($linea[1]), trim($linea[2]), trim($linea[3]),
                        trim($linea[4]), trim($linea[5]), trim($linea[6]), trim($linea[7])
                    );
                }

                return $corredores;
            } catch (Exception $e) {
                throw new Exception("Error al leer la etapa 21 desde etapa21.csv: " . $e->getMessage());
            } finally {
                if (is_resource($archivo)) {
                    fclose($archivo);
                }
            }
        }

        /* Procesa la información de la etapa desde ScraperVuelta y la devuelve */
        $scraper = new ScraperVuelta($this->urlBaseEtapa . $numEtapa);
        return $scraper->procesar();
    }



    public function obtenerClasificacionEtapas(int $etapa): string
    {
        $conexion = null;
        $sentencia = null;

        try {
            /* Descargar 21 etapas puede tardar más que el límite por defecto de PHP (30 s) */
            set_time_limit(600);

            /* Sentencias: vaciado de la tabla e inserción preparada (sin el ; final) */
            $sqlVaciar = rtrim(trim($this->leerScriptSQL("vaciarClasificacionEtapa.sql")), ";");
            $sqlInsertar = rtrim(trim($this->leerScriptSQL("insertarClasificacionEtapa.sql")), ";");

            $conexion = $this->conectarBaseDatos();

            /* Se vacían las clasificaciones previas */
            $conexion->query($sqlVaciar);

            $sentencia = $conexion->prepare($sqlInsertar);
            $insertados = 0;

            /* Se cargan todas las etapas desde la 1 hasta la etapa indicada (incluida) */
            for ($numEtapa = 1; $numEtapa <= $etapa; $numEtapa++) {
                $corredores = $this->descargarDatosEtapa($numEtapa);

                foreach ($corredores as $corredor) {
                    $dorsal = (int) $corredor->dorsal;
                    if ($dorsal === 0) {
                        continue; /* Etapa sin clasificación publicada ("Sin datos") */
                    }

                    $posicion = (int) $corredor->puesto;
                    $tiempo = $this->tiempoEnSegundos($corredor->tiempo);
                    $bonificacion = $this->tiempoEnSegundos($corredor->bonificacion);
                    $penalizacion = $this->tiempoEnSegundos($corredor->penalizacion);

                    $sentencia->bind_param("iiiiii", $numEtapa, $dorsal, $posicion, $tiempo, $bonificacion, $penalizacion);
                    $sentencia->execute();
                    $insertados++;
                }
            }

            return "Clasificaciones cargadas correctamente de las etapas 1 a $etapa: $insertados registros insertados.";
        } catch (mysqli_sql_exception $e) {
            return "Error MySQL al cargar las clasificaciones: " . $e->getMessage();
        } catch (Exception $e) {
            return "Error al cargar las clasificaciones: " . $e->getMessage();
        } finally {
            if ($sentencia instanceof mysqli_stmt) {
                $sentencia->close();
            }
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }
    
    
    
        public function obtenerDatosClasificaciones(): array
    {
        $conexion = null;

        try {
            /* Una única conexión para todas las consultas */
            $conexion = $this->conectarBaseDatos();

            /* Última etapa con clasificaciones cargadas (la etapa asignada) */
            $sqlUltima = rtrim(trim($this->leerScriptSQL("consultarUltimaEtapa.sql")), ";");
            $fila = $conexion->query($sqlUltima)->fetch_assoc();
            $etapaActual = (int) ($fila['ultima'] ?? 0); /* MAX() devuelve NULL si la tabla está vacía */

            if ($etapaActual === 0) {
                /* No hay clasificaciones cargadas todavía */
                return [
                    'etapaActual' => 0,
                    'infoEtapa'   => '',
                    'etapa'       => [],
                    'general'     => [],
                    'equipos'     => []
                ];
            }

            return [
                'etapaActual' => $etapaActual,
                'infoEtapa'   => $this->obtenerInfoEtapa($conexion, $etapaActual),
                'etapa'       => $this->obtenerClasificacionEtapaIndividual($conexion, $etapaActual),
                'general'     => $this->obtenerClasificacionGeneral($conexion, $etapaActual),
                'equipos'     => $this->obtenerClasificacionEquipos($conexion, $etapaActual)
            ];
        } catch (mysqli_sql_exception $e) {
            /* ControladorClasificaciones captura la excepción y muestra el aviso en la vista */
            throw new Exception("Error MySQL al obtener las clasificaciones: " . $e->getMessage());
        } catch (Exception $e) {
            throw new Exception("Error al obtener las clasificaciones: " . $e->getMessage());
        } finally {
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }

    
    
    private function obtenerInfoEtapa(mysqli $conexion, int $etapa): string
    {
        $sentencia = null;

        try {
            /* Consulta preparada: SELECT salida, llegada, fecha FROM etapas WHERE etapa = ? */
            $sql = rtrim(trim($this->leerScriptSQL("consultarInfoEtapa.sql")), ";");

            $sentencia = $conexion->prepare($sql);
            $sentencia->bind_param("i", $etapa);
            $sentencia->execute();

            $fila = $sentencia->get_result()->fetch_assoc();

            if ($fila === null) {
                return ""; /* La etapa no existe en la tabla etapas */
            }

            /* La fecha llega de MySQL como aaaa-mm-dd y se muestra como dd/mm/aaaa */
            $fecha = DateTime::createFromFormat("Y-m-d", $fila["fecha"]);
            $fechaFormateada = ($fecha !== false) ? $fecha->format("d/m/Y") : $fila["fecha"];

            return $fila["salida"] . " > " . $fila["llegada"] . " – " . $fechaFormateada;
        } finally {
            if ($sentencia instanceof mysqli_stmt) {
                $sentencia->close();
            }
        }
    }

    
    
    private function obtenerClasificacionEtapaIndividual(mysqli $conexion, int $etapa): array
    {
        $sentencia = null;

        try {
            /* Consulta preparada con la clasificación de la etapa (WHERE ce.etapa = ?) */
            $sql = rtrim(trim($this->leerScriptSQL("consultarClasificacionEtapa.sql")), ";");

            $sentencia = $conexion->prepare($sql);
            $sentencia->bind_param("i", $etapa);
            $sentencia->execute();

            $resultado = $sentencia->get_result();
            $clasificacion = [];

            /* Un array por corredor: posicion, dorsal, ciclista, nacionalidad, equipo y tiempo */
            while ($fila = $resultado->fetch_assoc()) {
                $clasificacion[] = [
                    'posicion'     => $fila['posicion'],
                    'dorsal'       => $fila['dorsal'],
                    'ciclista'     => $fila['ciclista'],
                    'nacionalidad' => $fila['nacionalidad'],
                    'equipo'       => $fila['equipo'],
                    'tiempo'       => $fila['tiempo']
                ];
            }

            return $clasificacion;
        } finally {
            if ($sentencia instanceof mysqli_stmt) {
                $sentencia->close();
            }
        }
    }



    private function obtenerClasificacionGeneral(mysqli $conexion, int $hastaEtapa): array
    {
        $sentencia = null;

        try {
            /* Consulta preparada con la general acumulada (etapa <= ? y sin abandonos hasta ?) */
            $sql = rtrim(trim($this->leerScriptSQL("consultarClasificacionGeneral.sql")), ";");

            $sentencia = $conexion->prepare($sql);
            /* La consulta tiene dos ?: los dos se rellenan con la etapa hasta la que se calcula */
            $sentencia->bind_param("ii", $hastaEtapa, $hastaEtapa);
            $sentencia->execute();

            $resultado = $sentencia->get_result();
            $clasificacion = [];
            $posicion = 1;

            /* La consulta viene ordenada por tiempo total (con bonificaciones y penalizaciones):
               la posición es el orden en que llegan las filas */
            while ($fila = $resultado->fetch_assoc()) {
                $clasificacion[] = [
                    'posicion'     => $posicion,
                    'dorsal'       => $fila['dorsal'],
                    'ciclista'     => $fila['ciclista'],
                    'nacionalidad' => $fila['nacionalidad'],
                    'equipo'       => $fila['equipo'],
                    'tiempo'       => $fila['tiempo_total']
                ];
                $posicion++;
            }

            return $clasificacion;
        } finally {
            if ($sentencia instanceof mysqli_stmt) {
                $sentencia->close();
            }
        }
    }



    private function obtenerClasificacionEquipos(mysqli $conexion, int $hastaEtapa): array
    {
        $sentencia = null;

        try {
            /* Consulta preparada: tiempos de cada corredor por etapa y equipo hasta la etapa indicada */
            $sql = rtrim(trim($this->leerScriptSQL("consultarClasificacionEquipos.sql")), ";");

            $sentencia = $conexion->prepare($sql);
            $sentencia->bind_param("i", $hastaEtapa);
            $sentencia->execute();

            $resultado = $sentencia->get_result();

            /* 1. Agrupar los tiempos por etapa y equipo */
            $tiemposPorEtapaEquipo = [];   /* [etapa][id_equipo] => [tiempos] */
            $datosEquipos = [];            /* [id_equipo] => [codigo_uci, equipo] */

            while ($fila = $resultado->fetch_assoc()) {
                $etapa = (int) $fila['etapa'];
                $idEquipo = (int) $fila['id_equipo'];

                $tiemposPorEtapaEquipo[$etapa][$idEquipo][] = (int) $fila['tiempo_segundos'];
                $datosEquipos[$idEquipo] = [
                    'codigo_uci' => $fila['codigo_uci'],
                    'equipo'     => $fila['equipo']
                ];
            }

            /* 2. En cada etapa, sumar los 3 mejores tiempos de cada equipo
               3. Acumular esa suma de todas las etapas en el tiempo total del equipo */
            $totalPorEquipo = [];          /* [id_equipo] => segundos */

            foreach ($tiemposPorEtapaEquipo as $equiposEtapa) {
                foreach ($equiposEtapa as $idEquipo => $tiempos) {
                    sort($tiempos);        /* De menor a mayor tiempo */
                    $tresMejores = array_sum(array_slice($tiempos, 0, 3));
                    $totalPorEquipo[$idEquipo] = ($totalPorEquipo[$idEquipo] ?? 0) + $tresMejores;
                }
            }

            /* 4. Ordenar los equipos de menor a mayor tiempo total */
            asort($totalPorEquipo);

            $clasificacion = [];
            $posicion = 1;

            foreach ($totalPorEquipo as $idEquipo => $segundos) {
                $clasificacion[] = [
                    'posicion'   => $posicion,
                    'codigo_uci' => $datosEquipos[$idEquipo]['codigo_uci'],
                    'equipo'     => $datosEquipos[$idEquipo]['equipo'],
                    'tiempo'     => sprintf("%02d:%02d:%02d", intdiv($segundos, 3600), intdiv($segundos % 3600, 60), $segundos % 60)
                ];
                $posicion++;
            }

            return $clasificacion;
        } finally {
            if ($sentencia instanceof mysqli_stmt) {
                $sentencia->close();
            }
        }
    }


    /* Convierte cadenas de tiempo ("04h 58' 01''", "B : 10''") a segundos enteros */
    private function tiempoEnSegundos(string $tiempo): int
    {
        $limpio = trim(str_replace(['B :', 'P :', '+', 'h', "''", "'"], ' ', $tiempo));

        if ($limpio === '' || $limpio === '-') {
            return 0;
        }

        $partes = array_map('intval', preg_split('/\s+/', $limpio));

        if (count($partes) === 3) {
            return ($partes[0] * 3600) + ($partes[1] * 60) + $partes[2];
        }
        if (count($partes) === 2) {
            return ($partes[0] * 60) + $partes[1];
        }

        return $partes[0] ?? 0;
    }

} // Fin de la clase GestorBaseDatos
