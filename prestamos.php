<?php
require_once 'config/conexion.php';
$mensaje = '';

// REGISTRAR PRÉSTAMO (INSERT + UPDATE en Transacción)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'prestar') {
    $id_inventario = $_POST['id_inventario'];
    $id_solicitante = $_POST['id_solicitante'];
    $id_encargado = $_POST['id_encargado'];
    $fecha_prevista = str_replace('T', ' ', $_POST['fecha_devolucion_prevista']) . ':00';

    try {
        $pdo->beginTransaction();

        // Bloquear fila para evitar préstamo duplicado simultáneo
        $check = $pdo->prepare("SELECT condicion FROM equipos WHERE id_inventario = ? FOR UPDATE");
        $check->execute([$id_inventario]);
        $estadoActual = $check->fetchColumn();

        if ($estadoActual !== 'disponible') {
            throw new Exception("El equipo seleccionado ya no está disponible.");
        }

        $stmtInsert = $pdo->prepare("INSERT INTO prestamos (id_inventario, id_solicitante, id_encargado, fecha_devolucion_prevista) VALUES (?, ?, ?, ?)");
        $stmtInsert->execute([$id_inventario, $id_solicitante, $id_encargado, $fecha_prevista]);

        $stmtUpdate = $pdo->prepare("UPDATE equipos SET condicion = 'prestado' WHERE id_inventario = ?");
        $stmtUpdate->execute([$id_inventario]);

        $pdo->commit();
        $mensaje = "Préstamo registrado exitosamente.";
    } catch (Exception $e) {
        $pdo->rollBack();
        $mensaje = "Error al registrar préstamo: " . $e->getMessage();
    }
}

// REGISTRAR DEVOLUCIÓN (UPDATE en Transacción)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'devolver') {
    $id_prestamo = $_POST['id_prestamo'];
    $id_inventario = $_POST['id_inventario'];
    $nueva_condicion = $_POST['nueva_condicion']; // 'disponible' o 'mantenimiento'

    try {
        $pdo->beginTransaction();

        $stmtDev = $pdo->prepare("UPDATE prestamos SET fecha_devolucion_real = NOW() WHERE id_prestamo = ?");
        $stmtDev->execute([$id_prestamo]);

        $stmtEq = $pdo->prepare("UPDATE equipos SET condicion = ? WHERE id_inventario = ?");
        $stmtEq->execute([$nueva_condicion, $id_inventario]);

        $pdo->commit();
        $mensaje = "Devolución registrada. Estado del equipo actualizado a: " . $nueva_condicion;
    } catch (Exception $e) {
        $pdo->rollBack();
        $mensaje = "Error al registrar devolución: " . $e->getMessage();
    }
}

// Consultas para llenar listas desplegables (<select>)
$equiposDisp  = $pdo->query("SELECT id_inventario, descripcion, marca_modelo FROM equipos WHERE condicion = 'disponible' ORDER BY id_inventario")->fetchAll();
$solicitantes = $pdo->query("SELECT id_solicitante, nombre_completo, departamento FROM solicitantes ORDER BY nombre_completo")->fetchAll();
$encargados   = $pdo->query("SELECT id_encargado, nombre, rol FROM encargados ORDER BY nombre")->fetchAll();

// Consulta JOIN completa para el historial
$sqlHistorial = "SELECT p.id_prestamo, p.id_inventario, e.descripcion AS equipo_desc,
                        s.nombre_completo AS solicitante, en.nombre AS encargado,
                        p.fecha_prestamo, p.fecha_devolucion_prevista, p.fecha_devolucion_real
                 FROM prestamos p
                 INNER JOIN equipos e ON p.id_inventario = e.id_inventario
                 INNER JOIN solicitantes s ON p.id_solicitante = s.id_solicitante
                 INNER JOIN encargados en ON p.id_encargado = en.id_encargado
                 ORDER BY p.id_prestamo DESC";
$historial = $pdo->query($sqlHistorial)->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Préstamos - Control de Préstamos</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <header>
        <h1>Soporte y Servicios Tecnológicos</h1>
        <nav>
            <ul>
                <li><a href="index.php">Inicio</a></li>
                <li><a href="prestamos.php" class="activo">Préstamos y Devoluciones</a></li>
                <li><a href="equipos.php">Equipos</a></li>
                <li><a href="solicitantes.php">Solicitantes</a></li>
                <li><a href="encargados.php">Encargados</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <?php if ($mensaje): ?>
            <div class="tarjeta" style="border-left: 5px solid var(--secundario); padding: 1rem;">
                <strong><?= htmlspecialchars($mensaje) ?></strong>
            </div>
        <?php endif; ?>

        <section class="tarjeta">
            <h2>Registrar Nuevo Préstamo</h2>
            <form action="prestamos.php" method="POST">
                <input type="hidden" name="accion" value="prestar">
                <div class="form-grid">
                    <div class="campo">
                        <label for="id_inventario">Equipo Disponible *</label>
                        <select id="id_inventario" name="id_inventario" required>
                            <option value="">Seleccione equipo...</option>
                            <?php foreach ($equiposDisp as $eq): ?>
                                <option value="<?= htmlspecialchars($eq['id_inventario']) ?>">
                                    <?= htmlspecialchars($eq['id_inventario'] . ' - ' . $eq['descripcion']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="id_solicitante">Solicitante *</label>
                        <select id="id_solicitante" name="id_solicitante" required>
                            <option value="">Seleccione solicitante...</option>
                            <?php foreach ($solicitantes as $sol): ?>
                                <option value="<?= htmlspecialchars($sol['id_solicitante']) ?>">
                                    <?= htmlspecialchars($sol['id_solicitante'] . ' - ' . $sol['nombre_completo']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="id_encargado">Encargado que entrega *</label>
                        <select id="id_encargado" name="id_encargado" required>
                            <option value="">Seleccione encargado...</option>
                            <?php foreach ($encargados as $enc): ?>
                                <option value="<?= htmlspecialchars($enc['id_encargado']) ?>">
                                    <?= htmlspecialchars($enc['nombre'] . ' (' . $enc['rol'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="fecha_devolucion_prevista">Devolución Prevista *</label>
                        <input type="datetime-local" id="fecha_devolucion_prevista" name="fecha_devolucion_prevista" required>
                    </div>
                </div>
                <div class="acciones-form">
                    <button type="submit">Registrar Salida</button>
                </div>
            </form>
        </section>

        <section class="tarjeta">
            <h2>Historial y Control de Devoluciones</h2>
            <div class="tabla-contenedor">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Equipo</th>
                            <th>Solicitante</th>
                            <th>Encargado</th>
                            <th>Salida</th>
                            <th>Devolución Prevista</th>
                            <th>Devolución Real</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($historial as $h): ?>
                            <tr>
                                <td><?= htmlspecialchars($h['id_prestamo']) ?></td>
                                <td><?= htmlspecialchars($h['id_inventario'] . ' - ' . $h['equipo_desc']) ?></td>
                                <td><?= htmlspecialchars($h['solicitante']) ?></td>
                                <td><?= htmlspecialchars($h['encargado']) ?></td>
                                <td><?= htmlspecialchars($h['fecha_prestamo']) ?></td>
                                <td><?= htmlspecialchars($h['fecha_devolucion_prevista']) ?></td>
                                <td><?= htmlspecialchars($h['fecha_devolucion_real'] ?? 'Pendiente') ?></td>
                                <td>
                                    <?php if ($h['fecha_devolucion_real'] === null): ?>
                                        <form action="prestamos.php" method="POST" style="display:flex; gap:0.3rem; flex-wrap:wrap;">
                                            <input type="hidden" name="accion" value="devolver">
                                            <input type="hidden" name="id_prestamo" value="<?= $h['id_prestamo'] ?>">
                                            <input type="hidden" name="id_inventario" value="<?= htmlspecialchars($h['id_inventario']) ?>">
                                            <select name="nueva_condicion" style="padding:0.25rem; font-size:0.8rem;">
                                                <option value="disponible">Buen estado</option>
                                                <option value="mantenimiento">Con falla (Mantenimiento)</option>
                                            </select>
                                            <button type="submit" class="btn-sm btn-exito">Devolver</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="badge badge-disponible">Devuelto</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
