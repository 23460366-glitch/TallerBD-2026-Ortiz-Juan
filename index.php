<?php
require_once 'config/conexion.php';

// Consultas de resumen
$totalEquipos = $pdo->query("SELECT COUNT(*) FROM equipos")->fetchColumn();
$disponibles  = $pdo->query("SELECT COUNT(*) FROM equipos WHERE condicion = 'disponible'")->fetchColumn();
$prestados    = $pdo->query("SELECT COUNT(*) FROM equipos WHERE condicion = 'prestado'")->fetchColumn();
$vencidos     = $pdo->query("SELECT COUNT(*) FROM prestamos WHERE fecha_devolucion_real IS NULL AND fecha_devolucion_prevista < NOW()")->fetchColumn();

// Consulta JOIN para préstamos activos y vencidos
$sqlActivos = "SELECT p.id_prestamo, e.id_inventario, e.descripcion, s.nombre_completo, s.departamento,
                      p.fecha_prestamo, p.fecha_devolucion_prevista,
                      CASE WHEN p.fecha_devolucion_prevista < NOW() THEN 'Vencido' ELSE 'Activo' END AS estado
               FROM prestamos p
               INNER JOIN equipos e ON p.id_inventario = e.id_inventario
               INNER JOIN solicitantes s ON p.id_solicitante = s.id_solicitante
               WHERE p.fecha_devolucion_real IS NULL
               ORDER BY p.fecha_devolucion_prevista ASC";
$listaActivos = $pdo->query($sqlActivos)->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio - Control de Préstamos</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <header>
        <h1>Soporte y Servicios Tecnológicos</h1>
        <nav>
            <ul>
                <li><a href="index.php" class="activo">Inicio</a></li>
                <li><a href="prestamos.php">Préstamos y Devoluciones</a></li>
                <li><a href="equipos.php">Equipos</a></li>
                <li><a href="solicitantes.php">Solicitantes</a></li>
                <li><a href="encargados.php">Encargados</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <section class="grid-resumen">
            <div class="stat-card">
                <h3>Total de Equipos</h3>
                <p><?= $totalEquipos ?></p>
            </div>
            <div class="stat-card disponible">
                <h3>Disponibles</h3>
                <p><?= $disponibles ?></p>
            </div>
            <div class="stat-card prestado">
                <h3>En Préstamo Activo</h3>
                <p><?= $prestados ?></p>
            </div>
            <div class="stat-card vencido">
                <h3>Préstamos Vencidos</h3>
                <p><?= $vencidos ?></p>
            </div>
        </section>

        <section class="tarjeta">
            <h2>Préstamos Activos y Vencidos (Seguimiento)</h2>
            <div class="tabla-contenedor">
                <table>
                    <thead>
                        <tr>
                            <th>ID Préstamo</th>
                            <th>Equipo</th>
                            <th>Solicitante</th>
                            <th>Fecha Préstamo</th>
                            <th>Devolución Prevista</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($listaActivos) > 0): ?>
                            <?php foreach ($listaActivos as $fila): ?>
                                <tr>
                                    <td>#<?= htmlspecialchars($fila['id_prestamo']) ?></td>
                                    <td><?= htmlspecialchars($fila['id_inventario'] . ' - ' . $fila['descripcion']) ?></td>
                                    <td><?= htmlspecialchars($fila['nombre_completo'] . ' (' . $fila['departamento'] . ')') ?></td>
                                    <td><?= htmlspecialchars($fila['fecha_prestamo']) ?></td>
                                    <td><?= htmlspecialchars($fila['fecha_devolucion_prevista']) ?></td>
                                    <td>
                                        <?php if ($fila['estado'] === 'Vencido'): ?>
                                            <span class="badge badge-mantenimiento">Vencido</span>
                                        <?php else: ?>
                                            <span class="badge badge-prestado">Activo</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6">No hay préstamos activos registrados actualmente.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
