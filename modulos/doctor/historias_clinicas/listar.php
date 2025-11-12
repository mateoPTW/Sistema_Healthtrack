<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
verificarSesionDoctor();

$doctor_id = $_SESSION['doctor_id'];
$especialidad = $_SESSION['especialidad'];

// Parámetros de búsqueda y paginación
$busqueda = $_GET['busqueda'] ?? '';
$pagina = $_GET['pagina'] ?? 1;
$por_pagina = 10;

try {
    // Consulta base
    $sql = "SELECT h.id, h.fecha_creacion, h.motivo_consulta, h.diagnostico,
                   p.nombre as paciente_nombre, pac.dni as paciente_dni
            FROM historias_clinicas h
            JOIN usuarios p ON h.paciente_id = p.id
            JOIN pacientes pac ON p.id = pac.usuario_id
            WHERE h.doctor_id = ?";
    
    $params = [$doctor_id];
    
    // Aplicar filtro de búsqueda si existe
    if (!empty($busqueda)) {
        $sql .= " AND (p.nombre LIKE ? OR pac.dni LIKE ? OR h.motivo_consulta LIKE ? OR h.diagnostico LIKE ?)";
        $paramBusqueda = "%$busqueda%";
        array_push($params, $paramBusqueda, $paramBusqueda, $paramBusqueda, $paramBusqueda);
    }
    
    // Ordenación
    $sql .= " ORDER BY h.fecha_creacion DESC";
    
    // Consulta para contar total de registros (sin LIMIT)
    $sqlCount = "SELECT COUNT(*) as total FROM ($sql) as subquery";
    $stmtTotal = $pdo->prepare($sqlCount);
    $stmtTotal->execute($params);
    $total = $stmtTotal->fetchColumn();
    $paginas = ceil($total / $por_pagina);
    
    // Consulta paginada (agregamos LIMIT al final)
    $sql .= " LIMIT " . (int)$por_pagina . " OFFSET " . (int)(($pagina - 1) * $por_pagina);
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $historias = $stmt->fetchAll();
    
} catch (PDOException $e) {
    die("Error al obtener historias clínicas: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historias Clínicas | <?= ucfirst($especialidad) ?> | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .historia-card {
            border-left: 4px solid #dc3545;
            transition: all 0.3s;
        }
        .historia-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .badge-diagnostico {
            max-width: 200px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .search-box {
            max-width: 400px;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-file-medical me-2"></i> Historias Clínicas</h2>
            <a href="crear.php" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i> Nueva Historia
            </a>
        </div>
        
        <!-- Barra de búsqueda -->
        <form method="GET" class="mb-4">
            <div class="input-group search-box">
                <input type="text" class="form-control" name="busqueda" value="<?= htmlspecialchars($busqueda) ?>" 
                       placeholder="Buscar por paciente, DNI, motivo o diagnóstico">
                <button class="btn btn-outline-secondary" type="submit">
                    <i class="fas fa-search"></i>
                </button>
                <?php if (!empty($busqueda)): ?>
                    <a href="listar.php" class="btn btn-outline-danger">
                        <i class="fas fa-times"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
        
        <?php if (count($historias) > 0): ?>
            <div class="row">
                <?php foreach ($historias as $historia): ?>
                <div class="col-md-6 mb-4">
                    <div class="card historia-card h-100">
                        <div class="card-header bg-light">
                            <div class="d-flex justify-content-between">
                                <h5 class="mb-0">HC #<?= $historia['id'] ?></h5>
                                <small class="text-muted"><?= date('d/m/Y', strtotime($historia['fecha_creacion'])) ?></small>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <h6 class="text-primary"><i class="fas fa-user me-2"></i> Paciente</h6>
                                <p><?= htmlspecialchars($historia['paciente_nombre']) ?></p>
                                <small class="text-muted">DNI: <?= htmlspecialchars($historia['paciente_dni']) ?></small>
                            </div>
                            
                            <div class="mb-3">
                                <h6 class="text-primary"><i class="fas fa-comment-medical me-2"></i> Motivo</h6>
                                <p><?= htmlspecialchars($historia['motivo_consulta']) ?></p>
                            </div>
                            
                            <?php if (!empty($historia['diagnostico'])): ?>
                            <div class="mb-3">
                                <h6 class="text-primary"><i class="fas fa-diagnoses me-2"></i> Diagnóstico</h6>
                                <span class="badge bg-secondary badge-diagnostico" title="<?= htmlspecialchars($historia['diagnostico']) ?>">
                                    <?= htmlspecialchars(substr($historia['diagnostico'], 0, 50)) ?>
                                    <?= strlen($historia['diagnostico']) > 50 ? '...' : '' ?>
                                </span>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer bg-white">
                            <div class="d-flex justify-content-end">
                                <a href="ver.php?id=<?= $historia['id'] ?>" class="btn btn-sm btn-outline-primary me-2">
                                    <i class="fas fa-eye me-1"></i> Ver
                                </a>
                                <a href="editar.php?id=<?= $historia['id'] ?>" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-edit me-1"></i> Editar
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Paginación -->
            <?php if ($paginas > 1): ?>
            <nav aria-label="Paginación">
                <ul class="pagination justify-content-center">
                    <?php if ($pagina > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?pagina=<?= $pagina-1 ?>&busqueda=<?= urlencode($busqueda) ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $paginas; $i++): ?>
                        <li class="page-item <?= $i == $pagina ? 'active' : '' ?>">
                            <a class="page-link" href="?pagina=<?= $i ?>&busqueda=<?= urlencode($busqueda) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($pagina < $paginas): ?>
                        <li class="page-item">
                            <a class="page-link" href="?pagina=<?= $pagina+1 ?>&busqueda=<?= urlencode($busqueda) ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i> 
                <?= empty($busqueda) ? 'No hay historias clínicas registradas.' : 'No se encontraron resultados para tu búsqueda.' ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>