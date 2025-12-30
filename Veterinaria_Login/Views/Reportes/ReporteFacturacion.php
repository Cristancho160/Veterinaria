<?php
/**
 * REPORTEFACTURACION.PHP - Reporte de Facturación
 * Sistema de Gestión Veterinaria VetCare Plus
 */

session_start();
require_once '../../Includes/functions.php';

// Verificar autenticación
requireLogin();

$user_name = $_SESSION['user_name'] ?? 'Usuario';

// Conexión a la BD
try {
    $pdo = new PDO("mysql:host=localhost;dbname=veterinaria;charset=utf8", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error al conectar a la BD: " . $e->getMessage());
}

// Filtros
$fecha_desde = $_GET['fecha_desde'] ?? date('Y-m-01');
$fecha_hasta = $_GET['fecha_hasta'] ?? date('Y-m-d');
$estado = $_GET['estado'] ?? '';
$id_dueno = $_GET['id_dueno'] ?? '';

// Consulta SQL
$sql = "SELECT 
            f.id_factura,
            f.fecha_factura,
            f.total,
            f.estado,
            f.metodo_pago,
            CONCAT(d.primer_nombre, ' ', d.primer_apellido) AS cliente
        FROM factura f
        INNER JOIN dueno d ON f.id_dueno = d.id_dueno
        WHERE f.fecha_factura BETWEEN :desde AND :hasta";

if (!empty($estado)) {
    $sql .= " AND f.estado = :estado";
}

if (!empty($id_dueno)) {
    $sql .= " AND f.id_dueno = :id_dueno";
}

$sql .= " ORDER BY f.fecha_factura DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':desde', $fecha_desde);
    $stmt->bindParam(':hasta', $fecha_hasta);

    if (!empty($estado))
        $stmt->bindParam(':estado', $estado);

    if (!empty($id_dueno))
        $stmt->bindParam(':id_dueno', $id_dueno);

    $stmt->execute();
    $facturas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Estadísticas
    $stmt = $pdo->query("SELECT SUM(total) as total FROM factura WHERE MONTH(fecha_factura)=MONTH(CURRENT_DATE())");
    $ingresos_mes = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM factura WHERE estado='Pagada'");
    $pagadas = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM factura WHERE estado='Pendiente'");
    $pendientes = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

    $stmt_duenos = $pdo->query("SELECT id_dueno, primer_nombre, primer_apellido FROM dueno ORDER BY primer_nombre");
    $duenos = $stmt_duenos->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = "Error al obtener datos: " . $e->getMessage();
    $facturas = [];
    $duenos = [];
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Facturación - VetCare Plus</title>

    <!-- Estilos -->
    <link rel="stylesheet" href="../../Assets/Css/Dashboard.css">
    <link rel="stylesheet" href="../../Assets/Css/Reportes.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<!-- NAVBAR -->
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
                <i class="fas fa-file-invoice-dollar"></i>
                Reporte de Facturación
            </h1>
        </div>
        <div class="nav-right">
            <div class="user-badge">
                <i class="fas fa-user-circle"></i>
                <span><?php echo $user_name; ?></span>
            </div>
        </div>
    </div>
</nav>

<!-- CONTENIDO -->
<main class="main-content">
    <div class="container">

        <!-- ESTADÍSTICAS -->
        <section style="margin-bottom: 2rem;">
            <h3 class="section-title">
                <i class="fas fa-chart-line"></i>
                Estadísticas de Facturación
            </h3>

            <div class="stats-grid">

                <div class="stat-card">
                    <div class="stat-icon green">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number">$<?php echo number_format($ingresos_mes, 0, ',', '.'); ?></div>
                        <div class="stat-label">Ingresos del mes</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon blue">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number"><?php echo $pagadas; ?></div>
                        <div class="stat-label">Facturas pagadas</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon orange">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number"><?php echo $pendientes; ?></div>
                        <div class="stat-label">Facturas pendientes</div>
                    </div>
                </div>

            </div>
        </section>

        <!-- FILTROS -->
        <div class="filters-card">
            <h3 style="margin-bottom: 1.5rem;">
                <i class="fas fa-filter"></i> Filtros de Facturación
            </h3>

            <form method="GET">
                <div class="filters-row">

                    <div class="filter-group">
                        <label for="fecha_desde"><i class="fas fa-calendar-alt"></i> Fecha desde</label>
                        <input type="date" name="fecha_desde" value="<?= $fecha_desde ?>" required>
                    </div>

                    <div class="filter-group">
                        <label for="fecha_hasta"><i class="fas fa-calendar-check"></i> Fecha hasta</label>
                        <input type="date" name="fecha_hasta" value="<?= $fecha_hasta ?>" required>
                    </div>

                    <div class="filter-group">
                        <label for="estado"><i class="fas fa-info-circle"></i> Estado</label>
                        <select name="estado">
                            <option value="">Todos</option>
                            <option value="Pagada" <?= $estado == "Pagada" ? "selected" : "" ?>>Pagada</option>
                            <option value="Pendiente" <?= $estado == "Pendiente" ? "selected" : "" ?>>Pendiente</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="id_dueno"><i class="fas fa-user"></i> Cliente</label>
                        <select name="id_dueno">
                            <option value="">Todos</option>
                            <?php foreach ($duenos as $d): ?>
                                <option value="<?= $d['id_dueno'] ?>" <?= $id_dueno == $d['id_dueno'] ? "selected" : "" ?>>
                                    <?= $d['primer_nombre'] . " " . $d['primer_apellido'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn-filter primary">
                        <i class="fas fa-search"></i> Generar Reporte
                    </button>

                    <a href="ReporteFacturacion.php" class="btn-filter secondary">
                        <i class="fas fa-undo"></i> Limpiar
                    </a>
                </div>
            </form>

        </div>

        <!-- TABLA -->
        <div class="table-container">
            <div class="table-header">
                <div class="table-title">
                    <i class="fas fa-table"></i>
                    Resultados del Reporte
                </div>

                <div style="display:flex; gap: .5rem;">
                    <button onclick="window.print()" class="btn-icon btn-view">
                        <i class="fas fa-print"></i>
                    </button>

                    <button onclick="exportarExcel()" class="btn-icon btn-edit">
                        <i class="fas fa-file-excel"></i>
                    </button>
                </div>
            </div>

            <?php if (empty($facturas)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>No hay facturas con los filtros seleccionados.</p>
                </div>
            <?php else: ?>

            <table class="data-table" id="tablaReporte">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Fecha</th>
                        <th>Cliente</th>
                        <th>Total</th>
                        <th>Estado</th>
                        <th>Método de Pago</th>
                    </tr>
                </thead>

                <tbody>
                <?php foreach ($facturas as $f): ?>
                    <tr>
                        <td><?= $f['id_factura'] ?></td>
                        <td><?= date('d/m/Y', strtotime($f['fecha_factura'])) ?></td>
                        <td><?= $f['cliente'] ?></td>
                        <td>$<?= number_format($f['total'], 0, ',', '.') ?></td>
                        <td>
                            <span class="badge <?= $f['estado'] == 'Pagada' ? 'badge-success' : 'badge-warning' ?>">
                                <?= $f['estado'] ?>
                            </span>
                        </td>
                        <td><?= $f['metodo_pago'] ?></td>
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
    if (!tabla) { alert("No hay datos para exportar"); return; }

    let csv = [];
    const filas = tabla.querySelectorAll('tr');

    filas.forEach(f => {
        const cols = f.querySelectorAll('td, th');
        let row = [];
        cols.forEach(col => row.push('"' + col.innerText.replace(/"/g, '""') + '"'));
        csv.push(row.join(','));
    });

    const blob = new Blob(['\ufeff' + csv.join('\n')], { type: "text/csv;charset=utf-8;" });
    const url = URL.createObjectURL(blob);

    const link = document.createElement("a");
    link.href = url;
    link.download = "reporte_facturacion.csv";
    link.click();
}
</script>

</body>
</html>
