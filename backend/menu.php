<nav class="menu">
    <h1 class="logo">Tikray</h1>
    <ul class="menu-lista">
        <li><a href="index.php" class="menu-link">Inicio</a></li>
        <li><a href="../tikray-search.html" class="menu-link">Explorar</a></li>
        <li><a href="../tikraynoti.html" class="menu-link">Notificaciones</a></li>
        <li><a href="perfil.php" class="menu-link">Perfil</a></li>
        <li><a href="logout.php" class="menu-link">Cerrar sesión (<?= e($_SESSION['usuario']) ?>)</a></li>
    </ul>
    <button type="button" class="boton-postear" id="boton-postear">Postear</button>
</nav>