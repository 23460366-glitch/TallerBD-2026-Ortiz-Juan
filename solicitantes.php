<?php
require_once 'config/conexion.php';
$mensaje = '';
$solEditar = null;

if (isset($_GET['eliminar'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM solicitantes WHERE id_solicitante = ?");
        $stmt->execute([$_GET['eliminar']]);
        $mensaje = "Solicitante eliminado.";
    } catch (PDOException $e) {
        $mensaje = "No se puede eliminar: el solicitante tiene préstamos registrados.";
    }
}

if (isset($_GET['editar'])) {
    $stmt = $pdo->prepare("SELECT * FROM solicitantes WHERE id_solicitante = ?");
    $stmt->execute([$_GET['editar']]);
    $solEditar = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_solicitante  = trim($_POST['id_solicitante']);
    $nombre_completo = trim($_POST['nombre_completo']);
    $departamento    = trim($_POST['departamento']);
    $modo_edicion    = $_POST['modo_edicion'] ?? '0';

    try {
        if ($modo_edicion === '1') {
            $stmt = $pdo->prepare("UPDATE solicitantes SET nombre_completo = ?, departamento = ? WHERE id_solicitante = ?");
            $stmt->execute([$nombre_completo, $departamento, $id_solicitante]);
            $mensaje = "Solicitante actualizado.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO solicitantes (id_solicitante, nombre_completo, departamento) VALUES (?, ?, ?)");
            $stmt->execute([$id_solicitante, $nombre_completo, $departamento]);
            $mensaje = "Solicitante registrado.";
        }
    } catch (PDOException $e) {
        $mensaje = "Error: " . $e->getMessage();
    }
}

$solicitantes = $pdo->query("SELECT * FROM solicitantes ORDER BY nombre_completo ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitantes - Control de Préstamos</title>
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
                <li><a href="solicitantes.php" class="activo">Solicitantes</a></li>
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
            <h2><?= $solEditar ? 'Editar Solicitante' : 'Registrar Solicitante' ?></h2>
            <form action="solicitantes.php" method="POST">
                <input type="hidden" name="modo_edicion" value="<?= $solEditar ? '1' : '0' ?>">
                <div class="form-grid">
                    <div class="campo">
                        <label for="id_solicitante">ID / Matrícula / No. Empleado *</label>
                        <input type="text" id="id_solicitante" name="id_solicitante" 
                               value="<?= htmlspecialchars($solEditar['id_solicitante'] ?? '') ?>" 
                               <?= $solEditar ? 'readonly' : 'required' ?> placeholder="Ej. EMP-1024">
                    </div>
                    <div class="campo">
                        <label for="nombre_completo">Nombre Completo *</label>
                        <input type="text" id="nombre_completo" name="nombre_completo" 
                               value="<?= htmlspecialchars($solEditar['nombre_completo'] ?? '') ?>" required>
                    </div>
                    <div class="campo">
                        <label for="departamento">Departamento o Área *</label>
                        <input type="text" id="departamento" name="departamento" 
                               value="<?= htmlspecialchars($solEditar['departamento'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="acciones-form">
                    <button type="submit"><?= $solEditar ? 'Actualizar' : 'Guardar Solicitante' ?></button>
                    <?php if ($solEditar): ?>
                        <a href="solicitantes.php" class="btn btn-peligro">Cancelar</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="tarjeta">
            <h2>Directorio de Solicitantes</h2>
            <div class="tabla-contenedor">
                <table>
                    <thead>
                        <tr>
                            <th>ID Institucional</th>
                            <th>Nombre Completo</th>
                            <th>Departamento</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($solicitantes as $s): ?>
                            <tr>
                                <td><?= htmlspecialchars($s['id_solicitante']) ?></td>
                                <td><?= htmlspecialchars($s['nombre_completo']) ?></td>
                                <td><?= htmlspecialchars($s['departamento']) ?></td>
                                <td>
                                    <a href="solicitantes.php?editar=<?= urlencode($s['id_solicitante']) ?>" class="btn btn-sm">Editar</a>
                                    <a href="solicitantes.php?eliminar=<?= urlencode($s['id_solicitante']) ?>" 
                                       class="btn btn-sm btn-peligro" 
                                       onclick="return confirm('¿Eliminar solicitante?');">Eliminar</a>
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
