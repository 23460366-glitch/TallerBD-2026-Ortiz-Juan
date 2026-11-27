<?php
require_once 'config/conexion.php';
$mensaje = '';
$equipoEditar = null;

// ELIMINAR (DELETE)
if (isset($_GET['eliminar'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM equipos WHERE id_inventario = ?");
        $stmt->execute([$_GET['eliminar']]);
        $mensaje = "Equipo eliminado correctamente.";
    } catch (PDOException $e) {
        $mensaje = "No se puede eliminar el equipo porque tiene préstamos históricos registrados.";
    }
}

// CARGAR DATOS PARA EDITAR
if (isset($_GET['editar'])) {
    $stmt = $pdo->prepare("SELECT * FROM equipos WHERE id_inventario = ?");
    $stmt->execute([$_GET['editar']]);
    $equipoEditar = $stmt->fetch();
}

// GUARDAR (INSERT o UPDATE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_inventario = trim($_POST['id_inventario']);
    $descripcion   = trim($_POST['descripcion']);
    $categoria     = trim($_POST['categoria']);
    $marca_modelo  = trim($_POST['marca_modelo']) ?: null;
    $condicion     = $_POST['condicion'];
    $modo_edicion  = $_POST['modo_edicion'] ?? '0';

    try {
        if ($modo_edicion === '1') {
            $sql = "UPDATE equipos SET descripcion = ?, categoria = ?, marca_modelo = ?, condicion = ? WHERE id_inventario = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$descripcion, $categoria, $marca_modelo, $condicion, $id_inventario]);
            $mensaje = "Equipo actualizado correctamente.";
        } else {
            $sql = "INSERT INTO equipos (id_inventario, descripcion, categoria, marca_modelo, condicion) VALUES (?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id_inventario, $descripcion, $categoria, $marca_modelo, $condicion]);
            $mensaje = "Equipo registrado correctamente.";
        }
    } catch (PDOException $e) {
        $mensaje = "Error al guardar equipo: " . $e->getMessage();
    }
}

// CONSULTAR (SELECT)
$equipos = $pdo->query("SELECT * FROM equipos ORDER BY id_inventario ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Equipos - Control de Préstamos</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <header>
        <h1>Soporte y Servicios Tecnológicos</h1>
        <nav>
            <ul>
                <li><a href="index.php">Inicio</a></li>
                <li><a href="prestamos.php">Préstamos y Devoluciones</a></li>
                <li><a href="equipos.php" class="activo">Equipos</a></li>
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
            <h2><?= $equipoEditar ? 'Actualizar Equipo' : 'Registrar Nuevo Equipo' ?></h2>
            <form action="equipos.php" method="POST">
                <input type="hidden" name="modo_edicion" value="<?= $equipoEditar ? '1' : '0' ?>">
                <div class="form-grid">
                    <div class="campo">
                        <label for="id_inventario">ID Inventario *</label>
                        <input type="text" id="id_inventario" name="id_inventario" 
                               value="<?= htmlspecialchars($equipoEditar['id_inventario'] ?? '') ?>" 
                               <?= $equipoEditar ? 'readonly' : 'required' ?> placeholder="Ej. EQ-LAP-05">
                    </div>
                    <div class="campo">
                        <label for="descripcion">Descripción *</label>
                        <input type="text" id="descripcion" name="descripcion" 
                               value="<?= htmlspecialchars($equipoEditar['descripcion'] ?? '') ?>" required>
                    </div>
                    <div class="campo">
                        <label for="categoria">Categoría *</label>
                        <select id="categoria" name="categoria" required>
                            <?php $cat = $equipoEditar['categoria'] ?? ''; ?>
                            <option value="">Seleccione...</option>
                            <option value="Computo" <?= $cat === 'Computo' ? 'selected' : '' ?>>Cómputo</option>
                            <option value="Proyeccion" <?= $cat === 'Proyeccion' ? 'selected' : '' ?>>Proyección</option>
                            <option value="Redes" <?= $cat === 'Redes' ? 'selected' : '' ?>>Equipos de Red</option>
                            <option value="Electronica" <?= $cat === 'Electronica' ? 'selected' : '' ?>>Kit de Electrónica</option>
                            <option value="Accesorios" <?= $cat === 'Accesorios' ? 'selected' : '' ?>>Accesorios / Adaptadores</option>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="marca_modelo">Marca / Modelo</label>
                        <input type="text" id="marca_modelo" name="marca_modelo" 
                               value="<?= htmlspecialchars($equipoEditar['marca_modelo'] ?? '') ?>">
                    </div>
                    <div class="campo">
                        <label for="condicion">Condición Actual</label>
                        <select id="condicion" name="condicion">
                            <?php $cond = $equipoEditar['condicion'] ?? 'disponible'; ?>
                            <option value="disponible" <?= $cond === 'disponible' ? 'selected' : '' ?>>Disponible</option>
                            <option value="prestado" <?= $cond === 'prestado' ? 'selected' : '' ?>>Prestado</option>
                            <option value="mantenimiento" <?= $cond === 'mantenimiento' ? 'selected' : '' ?>>Fuera de servicio (Mantenimiento)</option>
                        </select>
                    </div>
                </div>
                <div class="acciones-form">
                    <button type="submit"><?= $equipoEditar ? 'Actualizar Cambios' : 'Guardar Equipo' ?></button>
                    <?php if ($equipoEditar): ?>
                        <a href="equipos.php" class="btn btn-peligro">Cancelar</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="tarjeta">
            <h2>Inventario General de Equipos</h2>
            <div class="tabla-contenedor">
                <table>
                    <thead>
                        <tr>
                            <th>ID Inventario</th>
                            <th>Descripción</th>
                            <th>Categoría</th>
                            <th>Marca / Modelo</th>
                            <th>Condición</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($equipos as $eq): ?>
                            <tr>
                                <td><?= htmlspecialchars($eq['id_inventario']) ?></td>
                                <td><?= htmlspecialchars($eq['descripcion']) ?></td>
                                <td><?= htmlspecialchars($eq['categoria']) ?></td>
                                <td><?= htmlspecialchars($eq['marca_modelo'] ?? '-') ?></td>
                                <td>
                                    <?php
                                        $claseBadge = 'badge-disponible';
                                        if ($eq['condicion'] === 'prestado') $claseBadge = 'badge-prestado';
                                        if ($eq['condicion'] === 'mantenimiento') $claseBadge = 'badge-mantenimiento';
                                    ?>
                                    <span class="badge <?= $claseBadge ?>"><?= htmlspecialchars(ucfirst($eq['condicion'])) ?></span>
                                </td>
                                <td>
                                    <a href="equipos.php?editar=<?= urlencode($eq['id_inventario']) ?>" class="btn btn-sm">Editar</a>
                                    <a href="equipos.php?eliminar=<?= urlencode($eq['id_inventario']) ?>" 
                                       class="btn btn-sm btn-peligro" 
                                       onclick="return confirm('¿Seguro que deseas eliminar este equipo?');">Eliminar</a>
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
