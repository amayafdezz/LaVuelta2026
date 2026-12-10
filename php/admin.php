<?php
//Declarar el uso estricto de tipos
declare(strict_types=1);
//Cargar controladorAdmin.php
require_once 'controladorAdmin.php';
//Crear instancia de la clase ControladorAdmin
$controlador = new ControladorAdmin();
//Invocar al metodo para obtener el contenido completo que se incorpora a <main> de Admin
$contenidoMain = $controlador->obtenerContenidoMain();
?>

<!DOCTYPE HTML>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>LaVuelta2026: Administración</title>

    
    <meta name="author" content="Amaya Fernandez Suarez">
    <meta name="description" content="Documento de administración de la base de datos del proyecto LaVuelta2026"> 
    
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    
    <link rel="icon" href="../multimedia/faviconBici.ico" type="image/x-icon"/>
    <link rel="stylesheet" type="text/css" href="../estilo/estilo.css"/>
    <link rel="stylesheet" type="text/css" href="../estilo/layout.css"/>

    <script src="../js/buscador.js" defer></script>
    <script src="../js/menu.js" defer></script>
</head>

<body>

<header>
    
    <h1><a href="../index.html" title="Página de inicio de LaVuelta2026">LaVuelta2026</a></h1>
    <button type="button" aria-label="Abrir menú de navegación" aria-expanded="false">☰</button>
    <nav>
        <a href="../index.html" title="Página de inicio de LaVuelta2026">Inicio</a>
        <a href="../ciclista.html" title="Información sobre los ciclistas de la Vuelta">Ciclista</a>
        <a href="../equipo.html" title="Información sobre los equipos participantes">Equipo</a>
        <a href="../etapa.html" title="Detalles de las etapas de la Vuelta">Etapa</a>
        <a href="../meteorologia.html" title="Previsión meteorológica de las etapas">Meteorología</a>
        <a href="../clasificaciones.php" title="Clasificaciones de la Vuelta 2026">Clasificaciones</a>
        <a href="../juegos.html" title="Juegos relacionados con la Vuelta">Juegos</a>
        <a href="../ayuda.html" title="Ayuda para usar el sitio web">Ayuda</a>
    </nav>
</header>

<nav aria-label="migas">
    <ol>
        <li><a href="../index.html" title="Página de inicio de LaVuelta2026">Inicio</a></li>
        <li aria-hidden="true">&gt;&gt;</li>
        <li aria-current="page">Admin</li>
    </ol>
</nav>
<!-- Herramientas -->
<div>
    <search aria-label="Buscador">
        <label for="busqueda"><img src="../multimedia/buscador.png" alt="icono lupa"/></label>
        <input type="search" id="busqueda" aria-label="Buscar" placeholder="Buscar…"/>
    </search>
    <a href="admin.php" title="Zona de administración de LaVuelta2026" aria-current="page"><img src="../multimedia/admin.png" alt="icono admin" width="16" height="16"/>Admin</a>
</div>

<main>
    <!--Muestra el resultado obtenido de la invocación del método obtenerContenidoMain() de la Clase ControladorClasificaciones-->
    <?= $contenidoMain ?>
</main>

<footer>
    <p>Amaya Fernández Suárez</p>
    <address>
        <a href="mailto:UO299862@uniovi.es">UO299862@uniovi.es</a>
    </address>
</footer>

</body>
</html>
