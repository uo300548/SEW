<?php
declare(strict_types=1);

require_once 'controladorAdmin.php';

$controlador = new ControladorAdmin();
$contenidoMain = $controlador->obtenerContenidoMain();
?>
<!DOCTYPE HTML>

<html lang="es">
<head>
    <!-- Datos que describen el documento -->
    <meta charset="UTF-8" />
    <title>LaVuelta2026: Administración</title>

    <meta name="author" content="Rodrigo García López" />
    <meta name="description" content="Documento admin.php del proyecto LaVuelta2026: administración de la base de datos" />

    <meta name ="viewport" content ="width=device-width, initial-scale=1.0" />

    <!--Enlace a las hojas de estilo-->
    <link rel="stylesheet" type="text/css" href="../estilo/estilo.css" />
    <link rel="stylesheet" type="text/css" href="../estilo/layout.css" />
    <link rel="icon" href="../multimedia/favicon.ico" type="image/x-icon" />
    <script src="../js/menu.js" defer></script>
    <script src="../js/buscador.js" defer></script>
</head>

<body>
   <header>
      <h1><a href="../index.html">LaVuelta2026</a></h1>
      <button type="button" aria-label="Abrir menú de navegación" aria-expanded="false">☰</button>
      <nav>
         <a href="../index.html" title="Página principal del proyecto">Inicio</a>
         <a href="../ciclista.html" title="Información del ciclista destacado">Ciclista</a>
         <a href="../equipo.html" title="Detalles del equipo participante">Equipo</a>
         <a href="../etapa.html" title="Datos de la etapa">Etapa</a>
         <a href="../meteorologia.html" title="Pronóstico meteorológico de la carrera">Meteorología</a>
         <a href="../clasificaciones.php" title="Clasificaciones generales y por etapa">Clasificaciones</a>
         <a href="../juegos.html" title="Juego del proyecto">Juegos</a>
         <a href="../ayuda.html" title="Página de ayuda e información adicional">Ayuda</a>
      </nav>
   </header>
   <!-- Herramientas -->
   <div>
      <search aria-label="Buscador">
         <label for="busqueda"><img src="../multimedia/buscador.png" alt="icono lupa" width="16" height="16" /></label>
         <input type="search" id="busqueda" aria-label="Buscar" placeholder="Buscar..." />
      </search>
      <a href="admin.php" title="Zona privada de administración" aria-current="page"><img src="../multimedia/admin.png" alt="icono admin" width="16" height="16" /> Admin</a>
   </div>
   <nav aria-label="migas">
      <ol>
         <li><a href="../index.html">Inicio >></a></li>
         <li>Admin</li>
      </ol>
   </nav>
   <main>
      <?= $contenidoMain ?>
   </main>

   <footer>
      <p>Rodrigo García López</p>
      <address>
         <a href="mailto:UO300548@uniovi.es">UO300548@uniovi.es</a>
      </address>
   </footer>
</body>
</html>
