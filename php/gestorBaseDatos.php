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

    /* Datos de conexión: servidor, usuario, contraseña y nombre de la base de datos */
    private string $server;
    private string $username;
    private string $password;
    private string $database;

    public function __construct()
    {
        $this->server = "localhost";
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
        /* __DIR__ = carpeta php/: la ruta funciona tanto desde admin.php (php/) como desde clasificaciones.php (raíz) */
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

    /* TODO: Crea la base de datos y todas sus tablas ejecutando el script SQL inicial */
    /* Requiere control de excepciones y finally */
    public function crearBaseDatos(): string
    {
        $conexion = null;
        try {
            $script = $this->leerScriptSQL("crearBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();

            /* El script contiene varias sentencias: se envían juntas y se recorren todos sus resultados */
            $conexion->multi_query($script);
            do {
                $resultado = $conexion->store_result();
                if ($resultado instanceof mysqli_result) {
                    $resultado->free();
                }
            } while ($conexion->more_results() && $conexion->next_result());

            return "Base de datos '{$this->database}' creada correctamente.";
        } catch (Exception $e) {
            return "Error al crear la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }

    /* TODO: Elimina por completo la base de datos (estructura y datos) ejecutando el script SQL de borrado */
    /* Requiere control de excepciones y finally */
    public function borrarBaseDatos(): string
    {
        $conexion = null;
        try {
            $script = $this->leerScriptSQL("borrarBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();

            $conexion->multi_query($script);
            do {
                $resultado = $conexion->store_result();
                if ($resultado instanceof mysqli_result) {
                    $resultado->free();
                }
            } while ($conexion->more_results() && $conexion->next_result());

            return "Base de datos '{$this->database}' borrada correctamente.";
        } catch (Exception $e) {
            return "Error al borrar la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }
    
    /* TODO: Vacía el contenido de todas las tablas ejecutando el script SQL de reinicialización */
    /* Es necesario rereactivar las claves foráneas antes de finalizar el método */ 
    /* Requiere control de excepciones y finally */
    public function inicializarBaseDatos(): string
    {
        $conexion = null;
        try {
            $script = $this->leerScriptSQL("reinicializarBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();

            $conexion->multi_query($script);
            do {
                $resultado = $conexion->store_result();
                if ($resultado instanceof mysqli_result) {
                    $resultado->free();
                }
            } while ($conexion->more_results() && $conexion->next_result());

            return "Base de datos '{$this->database}' reinicializada correctamente (tablas vacías).";
        } catch (Exception $e) {
            return "Error al reinicializar la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion instanceof mysqli) {
                /* Se reactivan las claves foráneas aunque el script haya fallado a mitad */
                try {
                    $conexion->query("SET FOREIGN_KEY_CHECKS = 1");
                } catch (Exception $e) {
                    /* La conexión se cierra igualmente a continuación */
                }
                $conexion->close();
            }
        }
    }
    
    /* TODO: Carga la información de las 21 etapas de la carrera desde el archivo en formato CSV (etapas.csv) */
    /* Requiere control de excepciones y finally */
    public function cargarCSV(): string
    {
        $archivo = null;
        $conexion = null;
        $sentencia = null;
        try {
            $sql = $this->leerScriptSQL("insertarEtapa.sql");

            $archivo = fopen("etapas.csv", "r");
            if ($archivo === false) {
                throw new Exception("No se pudo abrir el archivo 'etapas.csv'.");
            }

            $conexion = $this->conectarBaseDatos();
            $sentencia = $conexion->prepare($sql);

            /* Primera línea: cabecera (num;fecha;salida;llegada;distancia;tipo) */
            fgetcsv($archivo, 0, ";", "\"", "\\");

            $insertadas = 0;
            while (($fila = fgetcsv($archivo, 0, ";", "\"", "\\")) !== false) {
                if (count($fila) < 5) {
                    continue; /* Línea vacía */
                }
                $etapa = (int) $fila[0];
                $fecha = trim($fila[1]);
                $salida = trim($fila[2]);
                $llegada = trim($fila[3]);
                $kilometros = (float) str_replace("km", "", $fila[4]); /* "9.4 km" -> 9.4 */

                $sentencia->bind_param("isssd", $etapa, $fecha, $salida, $llegada, $kilometros);
                $sentencia->execute();
                $insertadas++;
            }

            return "Etapas cargadas correctamente desde etapas.csv: $insertadas etapas.";
        } catch (Exception $e) {
            return "Error al cargar las etapas (CSV): " . $e->getMessage()
                 . ". Si los datos ya estaban cargados, reinicializa la base de datos antes de volver a cargarlos.";
        } finally {
            if ($archivo !== null && $archivo !== false) {
                fclose($archivo);
            }
            if ($sentencia instanceof mysqli_stmt) {
                $sentencia->close();
            }
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }

    /* TODO: Carga los equipos y sus corredores desde el archivo en formato JSON (lavuelta.json) */
    /* Requiere control de excepciones y finally */
    public function cargarJSON(): string
    {
        $conexion = null;
        $sentenciaEquipo = null;
        $sentenciaCorredor = null;
        try {
            $sqlEquipo = $this->leerScriptSQL("insertarEquipo.sql");
            $sqlCorredor = $this->leerScriptSQL("insertarCorredor.sql");

            $contenido = file_get_contents("../js/lavuelta.json");
            if ($contenido === false) {
                throw new Exception("No se pudo leer el archivo 'lavuelta.json'.");
            }
            $datos = json_decode($contenido, true);
            if (!is_array($datos) || !isset($datos["equipos"])) {
                throw new Exception("El archivo 'lavuelta.json' no tiene el formato esperado.");
            }

            $conexion = $this->conectarBaseDatos();
            $sentenciaEquipo = $conexion->prepare($sqlEquipo);
            $sentenciaCorredor = $conexion->prepare($sqlCorredor);

            $numEquipos = 0;
            $numCorredores = 0;
            foreach ($datos["equipos"] as $indice => $equipo) {
                /* El JSON no trae identificador: se usa el orden del equipo en el archivo (1, 2, 3...) */
                $idEquipo = $indice + 1;
                $codigoUci = $equipo["codigo_uci"];
                $nombreEquipo = $equipo["nombre"];

                $sentenciaEquipo->bind_param("iss", $idEquipo, $codigoUci, $nombreEquipo);
                $sentenciaEquipo->execute();
                $numEquipos++;

                foreach ($equipo["corredores"] as $corredor) {
                    $dorsal = (int) $corredor["dorsal"];
                    $nombre = $corredor["nombre"] . " " . $corredor["apellidos"];
                    $nacionalidad = $corredor["nacionalidad_codigo"];

                    $sentenciaCorredor->bind_param("issi", $dorsal, $nombre, $nacionalidad, $idEquipo);
                    $sentenciaCorredor->execute();
                    $numCorredores++;
                }
            }

            return "Equipos y corredores cargados correctamente desde lavuelta.json: $numEquipos equipos y $numCorredores corredores.";
        } catch (Exception $e) {
            return "Error al cargar los equipos y corredores (JSON): " . $e->getMessage()
                 . ". Si los datos ya estaban cargados, reinicializa la base de datos antes de volver a cargarlos.";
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

    /* TODO: Carga los abandonos de la carrera desde el archivo en formato XML (abandonos.xml) */
    /* Requiere control de excepciones y finally */
    public function cargarXML(): string
    {
        $conexion = null;
        $sentencia = null;
        try {
            $sql = $this->leerScriptSQL("insertarAbandono.sql");

            $contenido = file_get_contents("abandonos.xml");
            if ($contenido === false) {
                throw new Exception("No se pudo leer el archivo 'abandonos.xml'.");
            }
            $xml = new SimpleXMLElement($contenido);

            $conexion = $this->conectarBaseDatos();
            $sentencia = $conexion->prepare($sql);

            $insertados = 0;
            foreach ($xml->etapa as $etapa) {
                $numEtapa = (int) $etapa["numero"];
                foreach ($etapa->abandono as $abandono) {
                    $dorsal = (int) $abandono["dorsal"];
                    $motivo = trim((string) $abandono);

                    $sentencia->bind_param("iis", $dorsal, $numEtapa, $motivo);
                    $sentencia->execute();
                    $insertados++;
                }
            }

            return "Abandonos cargados correctamente desde abandonos.xml: $insertados abandonos.";
        } catch (Exception $e) {
            return "Error al cargar los abandonos (XML): " . $e->getMessage()
                 . ". Si los datos ya estaban cargados, reinicializa la base de datos antes de volver a cargarlos.";
        } finally {
            if ($sentencia instanceof mysqli_stmt) {
                $sentencia->close();
            }
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }

    /* TODO */
    /* Llama al scraper para obtener los corredores clasificados en una etapa concreta */
    /* Para la etapa 21 los datos se leen de etapa21.csv */
    /* Requiere control de excepciones y finally en la lectura del fichero csv */
    private function descargarDatosEtapa(int $numEtapa): array
    {
        if ($numEtapa === 21) {
            /* Lee la información de la etapa 21 desde el fichero etapa21.csv y la devuelve */
            $archivo = null;
            try {
                $archivo = fopen("etapa21.csv", "r");
                if ($archivo === false) {
                    throw new Exception("No se pudo abrir el archivo 'etapa21.csv'.");
                }

                /* Primera línea: cabecera (Puesto;Corredor;Dorsal;Equipo;Tiempo;Diferencia;Bonificacion;Penalizacion) */
                fgetcsv($archivo, 0, ";", "\"", "\\");

                $corredores = [];
                while (($fila = fgetcsv($archivo, 0, ";", "\"", "\\")) !== false) {
                    if (count($fila) < 8) {
                        continue; /* Línea vacía */
                    }
                    $corredores[] = new Corredor(
                        trim($fila[0]), trim($fila[1]), trim($fila[2]), trim($fila[3]),
                        trim($fila[4]), trim($fila[5]), trim($fila[6]), trim($fila[7])
                    );
                }
                return $corredores;
            } catch (Exception $e) {
                throw new Exception("Error al leer la etapa 21 desde etapa21.csv: " . $e->getMessage());
            } finally {
                if ($archivo !== null && $archivo !== false) {
                    fclose($archivo);
                }
            }
        }

        /* Procesa la información de la etapa desde ScraperVuelta y la devuelve */
        $scraper = new ScraperVuelta($this->urlBaseEtapa . $numEtapa);
        return $scraper->procesar();
    }
    
    /* TODO: Vacía las clasificaciones previas y carga desde la etapa 1 hasta la etapa indicada utilizando el método descargarDatosEtapa */
    /* Se debe configurar el tiempo limite con set_time_limit para evitar el limite de tiempo de PHP para operaciones largas */
    /* Requiere control de excepciones y finally */
    public function obtenerClasificacionEtapas(int $etapa): string
    {
        /* Descargar varias etapas puede superar el límite por defecto de PHP (30 s): se elimina el límite */
        set_time_limit(0);

        $conexion = null;
        $sentencia = null;
        try {
            $sqlVaciar = $this->leerScriptSQL("vaciarClasificacionEtapa.sql");
            $sqlInsertar = $this->leerScriptSQL("insertarClasificacionEtapa.sql");

            /* 1º Se descargan todas las etapas SIN tener abierta la conexión con MySQL,
                  ya que la descarga puede tardar bastante y la conexión quedaría inactiva */
            $datosEtapas = [];
            for ($numEtapa = 1; $numEtapa <= $etapa; $numEtapa++) {
                $datosEtapas[$numEtapa] = $this->descargarDatosEtapa($numEtapa);
            }

            /* 2º Con todos los datos ya descargados, se vacía la tabla y se insertan */
            $conexion = $this->conectarBaseDatos();
            $conexion->query($sqlVaciar);
            $sentencia = $conexion->prepare($sqlInsertar);

            $insertados = 0;
            $etapasSinDatos = [];

            foreach ($datosEtapas as $numEtapa => $corredores) {
                $insertadosEtapa = 0;

                foreach ($corredores as $corredor) {
                    /* Se saltan las filas sin un corredor real (p. ej. el registro 'Sin datos' con dorsal 0) */
                    $dorsal = filter_var($corredor->dorsal, FILTER_VALIDATE_INT);
                    if ($dorsal === false || $dorsal <= 0) {
                        continue;
                    }

                    $posicion = (int) $corredor->puesto;
                    $tiempo = $this->tiempoEnSegundos($corredor->tiempo);
                    $bonificacion = $this->tiempoEnSegundos($corredor->bonificacion);
                    $penalizacion = $this->tiempoEnSegundos($corredor->penalizacion);

                    $sentencia->bind_param("iiiiii", $numEtapa, $dorsal, $posicion, $tiempo, $bonificacion, $penalizacion);
                    $sentencia->execute();
                    $insertadosEtapa++;
                }

                if ($insertadosEtapa === 0) {
                    $etapasSinDatos[] = $numEtapa;
                }
                $insertados += $insertadosEtapa;
            }

            $mensaje = "Clasificaciones cargadas correctamente de la etapa 1 a la $etapa: $insertados registros.";
            if (!empty($etapasSinDatos)) {
                $mensaje .= " Etapas sin clasificación publicada: " . implode(", ", $etapasSinDatos) . ".";
            }
            return $mensaje;
        } catch (Exception $e) {
            return "Error al obtener las clasificaciones de las etapas: " . $e->getMessage();
        } finally {
            if ($sentencia instanceof mysqli_stmt) {
                $sentencia->close();
            }
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }
    
    /* TODO: Método que abre una única conexión, detecta cual es la última etapa y devuelve todos los datos de las clasificaciones */
    /* Requiere control de excepciones y finally */
    public function obtenerDatosClasificaciones(): array
    {
        $datos = [
            'etapaActual' => 0,
            'infoEtapa'   => '',
            'etapa'       => [],
            'general'     => [],
            'equipos'     => []
        ];

        $conexion = null;
        try {
            $conexion = $this->conectarBaseDatos();

            /* Última etapa con clasificaciones cargadas (NULL si la tabla está vacía) */
            $resultado = $conexion->query($this->leerScriptSQL("consultarUltimaEtapa.sql"));
            $fila = $resultado->fetch_assoc();
            $resultado->free();

            if ($fila === null || $fila['ultima'] === null) {
                return $datos; /* etapaActual = 0: el controlador muestra "Sin datos disponibles" */
            }

            $etapa = (int) $fila['ultima'];

            $datos['etapaActual'] = $etapa;
            $datos['infoEtapa']   = $this->obtenerInfoEtapa($conexion, $etapa);
            $datos['etapa']       = $this->obtenerClasificacionEtapaIndividual($conexion, $etapa);
            $datos['general']     = $this->obtenerClasificacionGeneral($conexion, $etapa);
            $datos['equipos']     = $this->obtenerClasificacionEquipos($conexion, $etapa);

            return $datos;
        } catch (Exception $e) {
            /* El controlador captura la excepción y muestra el aviso en la vista */
            throw new Exception("Error al consultar las clasificaciones: " . $e->getMessage());
        } finally {
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }

    /* Devuelve el texto ("Salida > Llegada - dd/mm/aaaa") de una etapa concreta */
    private function obtenerInfoEtapa(mysqli $conexion, int $etapa): string
    {
        $sentencia = $conexion->prepare($this->leerScriptSQL("consultarInfoEtapa.sql"));
        try {
            $sentencia->bind_param("i", $etapa);
            $sentencia->execute();
            $fila = $sentencia->get_result()->fetch_assoc();

            if ($fila === null) {
                return "";
            }

            $fecha = DateTime::createFromFormat("Y-m-d", (string) $fila['fecha']);
            $fechaTexto = $fecha !== false ? $fecha->format("d/m/Y") : (string) $fila['fecha'];

            return $fila['salida'] . " > " . $fila['llegada'] . " - " . $fechaTexto;
        } finally {
            $sentencia->close();
        }
    }

    /* Clasificación individual de una etapa concreta */
    private function obtenerClasificacionEtapaIndividual(mysqli $conexion, int $etapa): array
    {
        $sentencia = $conexion->prepare($this->leerScriptSQL("consultarClasificacionEtapa.sql"));
        try {
            $sentencia->bind_param("i", $etapa);
            $sentencia->execute();
            $resultado = $sentencia->get_result();

            $clasificacion = [];
            while ($fila = $resultado->fetch_assoc()) {
                $clasificacion[] = [
                    'posicion'     => (int) $fila['posicion'],
                    'dorsal'       => (int) $fila['dorsal'],
                    'ciclista'     => (string) $fila['ciclista'],
                    'nacionalidad' => (string) $fila['nacionalidad'],
                    'equipo'       => (string) $fila['equipo'],
                    'tiempo'       => (string) $fila['tiempo']
                ];
            }
            return $clasificacion;
        } finally {
            $sentencia->close();
        }
    }

    /* Clasificación general individual acumulada hasta $hastaEtapa */
    private function obtenerClasificacionGeneral(mysqli $conexion, int $hastaEtapa): array
    {
        $sentencia = $conexion->prepare($this->leerScriptSQL("consultarClasificacionGeneral.sql"));
        try {
            /* La consulta usa la etapa dos veces: etapas disputadas y abandonos hasta esa etapa */
            $sentencia->bind_param("ii", $hastaEtapa, $hastaEtapa);
            $sentencia->execute();
            $resultado = $sentencia->get_result();

            /* La consulta ya viene ordenada por tiempo total (con bonificaciones y penalizaciones) */
            $clasificacion = [];
            $posicion = 1;
            while ($fila = $resultado->fetch_assoc()) {
                $clasificacion[] = [
                    'posicion'     => $posicion++,
                    'dorsal'       => (int) $fila['dorsal'],
                    'ciclista'     => (string) $fila['ciclista'],
                    'nacionalidad' => (string) $fila['nacionalidad'],
                    'equipo'       => (string) $fila['equipo'],
                    'tiempo'       => (string) $fila['tiempo_total']
                ];
            }
            return $clasificacion;
        } finally {
            $sentencia->close();
        }
    }

    /* Clasificación general por equipos hasta $hastaEtapa (suma de los 3 mejores tiempos por etapa) */
    private function obtenerClasificacionEquipos(mysqli $conexion, int $hastaEtapa): array
    {
        $sentencia = $conexion->prepare($this->leerScriptSQL("consultarClasificacionEquipos.sql"));
        try {
            $sentencia->bind_param("i", $hastaEtapa);
            $sentencia->execute();
            $resultado = $sentencia->get_result();

            /* 1º Agrupar los tiempos por etapa y equipo (vienen ordenados de menor a mayor) */
            $tiemposPorEtapa = [];
            $infoEquipos = [];
            while ($fila = $resultado->fetch_assoc()) {
                $idEquipo = (int) $fila['id_equipo'];
                $tiemposPorEtapa[(int) $fila['etapa']][$idEquipo][] = (int) $fila['tiempo_segundos'];
                $infoEquipos[$idEquipo] = [
                    'codigo_uci' => (string) $fila['codigo_uci'],
                    'equipo'     => (string) $fila['equipo']
                ];
            }

            /* 2º Sumar los 3 mejores tiempos de cada equipo en cada etapa y acumular todas las etapas
                  (si un equipo tiene menos de 3 corredores en una etapa, se suman los que haya) */
            $totales = [];
            foreach ($tiemposPorEtapa as $equiposEtapa) {
                foreach ($equiposEtapa as $idEquipo => $tiempos) {
                    sort($tiempos);
                    $totales[$idEquipo] = ($totales[$idEquipo] ?? 0) + array_sum(array_slice($tiempos, 0, 3));
                }
            }

            /* 3º Ordenar de menor a mayor tiempo total y componer la clasificación */
            asort($totales);

            $clasificacion = [];
            $posicion = 1;
            foreach ($totales as $idEquipo => $segundos) {
                $clasificacion[] = [
                    'posicion'   => $posicion++,
                    'codigo_uci' => $infoEquipos[$idEquipo]['codigo_uci'],
                    'equipo'     => $infoEquipos[$idEquipo]['equipo'],
                    'tiempo'     => sprintf("%02d:%02d:%02d", intdiv($segundos, 3600), intdiv($segundos % 3600, 60), $segundos % 60)
                ];
            }
            return $clasificacion;
        } finally {
            $sentencia->close();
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
