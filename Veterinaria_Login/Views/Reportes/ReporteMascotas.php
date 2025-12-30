<?php
/**
 * REPORTEMASCOTAS.PHP - Reporte de Mascotas Registradas
 * Sistema de Gestión Veterinaria VetCare Plus
 */

session_start();
require_once '../../Includes/functions.php';

// Verificar autenticación
requireLogin();

$user_name = $_SESSION['user_name'] ?? 'Usuario';

// Conexión BD
try {
    $pdo = new PDO("mysql:host=localhost;dbname=veterinaria;charset=utf8", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Filtros
$especie = $_GET['especie'] ?? "";
$estado = $_GET['estado'] ?? "";
$id_dueno = $_GET['id_dueno'] ?? "";

// Consulta principal
$sql = "SELECT 
            m.id_mascota,
            m.nombre,
            m.especie,
            m.raza,
            m.sexo,
            m.fecha_nacimiento,
            m.estado,
            CONCAT(d.primer_nombre, ' ', d.primer_apellido) AS dueno
        FROM mascota m
        INNER JOIN dueno d ON m.id_dueno = d.id_dueno
        WHERE 1=1";

if (!empty($especie)) {
    $sql .= " AND m.especie = :especie";
}

if (!empty($estado)) {
    $sql .= " AND m.estado = :estado";
}

if (!empty($id_dueno)) {
    $sql .= " AND m.id_dueno = :id_dueno";
}

$sql .= " ORDER BY m.nombre ASC";

// Ejecutar consulta
try {
    $stmt = $pdo->prepare($sql);

    if (!empty($especie)) $stmt->bindParam(':especie', $especie);
    if (!empty($estado)) $stmt->bindParam(':estado', $estado);
    if (!empty($id_dueno)) $stmt->bindParam(':id_dueno', $id_dueno);

    $stmt->execute();
    $mascotas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Estadísticas
    $total_mascotas = $pdo->query("SELECT COUNT(*) FROM mascota")->fetchColumn();

    $total_activos = $pdo->query("SELECT COUNT(*) FROM mascota WHERE estado='Activo'")->fetchColumn();
    $total_inactivos = $pdo->query("SELECT COUNT(*) FROM mascota WHERE estado='Inactivo'")->fetchColumn();

    // Filtros auxiliares
    $lista_duenos = $pdo->query("SELECT id_dueno, primer_nombre, primer_apellido FROM dueno ORDER BY primer_nombre")->fetchAll(PDO::FETCH_ASSOC);
    $lista_especies = $pdo->query("SELECT DISTINCT especie FROM mascota ORDER BY especie")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = "Error al cargar datos: " . $e->getMessage();
    $mascotas = [];
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Mascotas Registradas - VetCare Plus</title>

    <link rel="stylesheet" href="../../Assets/Css/Dashboard.css">
    <link rel="stylesheet" href="../../Assets/Css/Reportes.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>

<!-- NAV -->
<nav class="navbar">
    <div class="nav-container">
        <div class="nav-left">
            <a href="index.php" class="btn-back">
                <i class="fas fa-arrow-left"></i>
                <span>Volver a Reportes</span>
            </a>
        </div>

        <div class="nav-center">
            <h1 class="page-title">
                <i class="fas fa-paw"></i>
                Reporte de Mascotas Registradas
            </h1>
        </div>

        <div class="nav-right">
            <div class="user-badge">
                <i class="fas fa-user-circle"></i>
                <span><?= $user_name ?></span>
            </div>
        </div>
    </div>
</nav>

<main class="main-content">
    <div class="container">

        <!-- ESTADÍSTICAS -->
        <section style="margin-bottom: 2rem;">
            <h3 class="section-title">
                <i class="fas fa-chart-pie"></i> Estadísticas Generales
            </h3>

            <div class="stats-grid">

                <div class="stat-card">
                    <div class="stat-icon blue">
                        <i class="fas fa-paw"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number"><?= $total_mascotas ?></div>
                        <div class="stat-label">Total Mascotas</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon green">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number"><?= $total_activos ?></div>
                        <div class="stat-label">Activas</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon orange">
                        <i class="fas fa-ban"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number"><?= $total_inactivos ?></div>
                        <div class="stat-label">Inactivas</div>
                    </div>
                </div>

            </div>
        </section>

        <!-- FILTROS -->
        <div class="filters-card">
            <h3><i class="fas fa-filter"></i> Filtros de Búsqueda</h3>

            <form method="GET">
                <div class="filters-row">

                    <div class="filter-group">
                        <label>Especie</label>
                        <select name="especie">
                            <option value="">Todas</option>
                            <?php foreach ($lista_especies as $e): ?>
                                <option value="<?= $e['especie'] ?>" <?= $especie == $e['especie'] ? 'selected' : '' ?>>
                                    <?= $e['especie'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Estado</label>
                        <select name="estado">
                            <option value="">Todos</option>
                            <option value="Activo" <?= $estado == "Activo" ? "selected" : "" ?>>Activo</option>
                            <option value="Inactivo" <?= $estado == "Inactivo" ? "selected" : "" ?>>Inactivo</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Dueño</label>
                        <select name="id_dueno">
                            <option value="">Todos</option>
                            <?php foreach ($lista_duenos as $d): ?>
                                <option value="<?= $d['id_dueno'] ?>" <?= $id_dueno == $d['id_dueno'] ? "selected" : "" ?>>
                                    <?= $d['primer_nombre'] . " " . $d['primer_apellido'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                </div>

                <div class="filter-actions">
                    <button class="btn-filter primary"><i class="fas fa-search"></i> Buscar</button>
                    <a href="ReporteMascotas.php" class="btn-filter secondary"><i class="fas fa-undo"></i> Limpiar</a>
                </div>
            </form>
        </div>

        <!-- TABLA -->
        <div class="table-container">
            <div class="table-header">
                <div class="table-title">
                    <i class="fas fa-table"></i> Mascotas Registradas
                </div>

                <div style="display: flex; gap: .5rem;">
                    <button onclick="window.print()" class="btn-icon btn-view">
                        <i class="fas fa-print"></i>
                    </button>
                    <button onclick="exportarExcel()" class="btn-icon btn-edit">
                        <i class="fas fa-file-excel"></i>
                    </button>
                </div>
            </div>

            <?php if (empty($mascotas)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>No se encontraron mascotas con los filtros aplicados.</p>
                </div>
            <?php else: ?>

            <table class="data-table" id="tablaReporte">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Especie</th>
                        <th>Raza</th>
                        <th>Sexo</th>
                        <th>Nacimiento</th>
                        <th>Estado</th>
                        <th>Dueño</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($mascotas as $m): ?>
                    <tr>
                        <td><?= $m['id_mascota'] ?></td>
                        <td><?= htmlspecialchars($m['nombre']) ?></td>
                        <td><?= $m['especie'] ?></td>
                        <td><?= $m['raza'] ?></td>
                        <td><?= $m['sexo'] ?></td>
                        <td><?= date('d/m/Y', strtotime($m['fecha_nacimiento'])) ?></td>
                        <td>
                            <span class="badge <?= $m['estado'] == 'Activo' ? 'badge-success' : 'badge-warning' ?>">
                                <?= $m['estado'] ?>
                            </span>
                        </td>
                        <td><?= $m['dueno'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php endif; ?>
        </div>

    </div>
</main>

<script>
function exportarExcel() {
    const tabla = document.getElementById('tablaReporte');
    if (!tabla) return alert("No hay datos para exportar");

    let csv = [];
    const filas = tabla.querySelectorAll('tr');

    filas.forEach(f => {
        let row = [];
        f.querySelectorAll('td,th').forEach(c => {
            row.push('"' + c.innerText.replace(/"/g,'""') + '"');
        });
        csv.push(row.join(","));
    });

    const blob = new Blob(['\ufeff' + csv.join("\n")], {type: "text/csv;charset=utf-8;"});
    const link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.download = "reporte_mascotas.csv";
    link.click();
}
</script>

</body>
</html>
