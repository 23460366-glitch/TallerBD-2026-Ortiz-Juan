<?php
require_once 'config/conexion.php';
$mensaje = '';
$encEditar = null;

if (isset($_GET['eliminar'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM encargados WHERE id_encargado = ?");
        $stmt->execute([$_GET['eliminar']]);
        $mensaje = "Encargado eliminado.";
    } catch (PDOException $e) {
        $mensaje = "No se puede eliminar: el encargado tiene préstamos registrados.";
    }
}

if (isset($_GET['editar'])) {
    $stmt = $pdo->prepare("SELECT * FROM encargados WHERE id_encargado = ?");
    $stmt->execute([$_GET['editar']]);
    $encEditar = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_encargado = $_POST['id_encargado'] ?? '';
    $nombre       = trim($_POST['nombre']);
    $rol          = $_POST['rol'];

    try {
        if (!empty($id_encargado)) {
            $stmt = $pdo->prepare("UPDATE encargados SET nombre = ?, rol = ? WHERE id_encargado = ?");
            $stmt->execute([$nombre, $rol, $id_encargado]);
            $mensaje = "Encargado actualizado.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO encargados (nombre, rol) VALUES (?, ?)");
            $stmt->execute([$nombre, $rol]);
            $mensaje = "Encargado registrado.";
        }
    } catch (PDOException $e) {
        $mensaje = "Error: " . $e->getMessage();
    }
}

$encargados = $pdo->query("SELECT * FROM encargados ORDER BY id_encargado ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Encargados - Control de Préstamos</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <header>
        <h1>Soporte y Servicios Tecnológicos</h1>
        <nav>
            <ul>
                <li><a href="index.php">Inicio</a></li>
                <li><a href="prestamos.php">Préstamos y Devoluciones</a></li>
                <li><a href="equipos.php">Equipos</a></li>
                <li><a href="solicitantes.php">Solicitantes</a></li>
                <li><a href="encargados.php" class="activo">Encargados</a></li>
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
            <h2><?= $encEditar ? 'Editar Encargado' : 'Registrar Encargado de Soporte' ?></h2>
            <form action="encargados.php" method="POST">
                <input type="hidden" name="id_encargado" value="<?= htmlspecialchars($encEditar['id_encargado'] ?? '') ?>">
                <div class="form-grid">
                    <div class="campo">
                        <label for="nombre">Nombre del Encargado *</label>
                        <input type="text" id="nombre" name="nombre" 
                               value="<?= htmlspecialchars($encEditar['nombre'] ?? '') ?>" required>
                    </div>
                    <div class="campo">
                        <label for="rol">Rol en el Sistema</label>
                        <select id="rol" name="rol">
                            <?php $rolActual = $encEditar['rol'] ?? 'soporte'; ?>
                            <option value="soporte" <?= $rolActual === 'soporte' ? 'selected' : '' ?>>Soporte (Operativo)</option>
                            <option value="administrador" <?= $rolActual === 'administrador' ? 'selected' : '' ?>>Administrador</option>
                            <option value="consulta" <?= $rolActual === 'consulta' ? 'selected' : '' ?>>Solo Consulta</option>
                        </select>
                    </div>
                </div>
                <div class="acciones-form">
                    <button type="submit"><?= $encEditar ? 'Actualizar' : 'Guardar Encargado' ?></button>
                    <?php if ($encEditar): ?>
                        <a href="encargados.php" class="btn btn-peligro">Cancelar</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="tarjeta">
            <h2>Personal Registrado</h2>
            <div class="tabla-contenedor">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Rol</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($encargados as $e): ?>
                            <tr>
                                <td><?= htmlspecialchars($e['id_encargado']) ?></td>
                                <td><?= htmlspecialchars($e['nombre']) ?></td>
                                <td><?= htmlspecialchars($e['rol']) ?></td>
                                <td>
                                    <a href="encargados.php?editar=<?= $e['id_encargado'] ?>" class="btn btn-sm">Editar</a>
                                    <a href="encargados.php?eliminar=<?= $e['id_encargado'] ?>" 
                                       class="btn btn-sm btn-peligro" 
                                       onclick="return confirm('¿Eliminar encargado?');">Eliminar</a>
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
