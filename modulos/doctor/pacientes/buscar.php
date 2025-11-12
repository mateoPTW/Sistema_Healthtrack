<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
verificarSesionDoctor();

$busqueda = $_GET['busqueda'] ?? '';

try {
    $sql = "SELECT p.id, p.nombre, p.email, 
                   MAX(c.fecha) as ultima_visita,
                   COUNT(c.id) as total_citas
            FROM usuarios p
            LEFT JOIN citas c ON p.id = c.paciente_id AND c.doctor_id = ?
            WHERE p.rol = 'paciente' AND (p.nombre LIKE ? OR p.email LIKE ?)
            GROUP BY p.id
            ORDER BY p.nombre";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $_SESSION['doctor_id'],
        "%$busqueda%",
        "%$busqueda%"
    ]);
    $pacientes = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Buscar Pacientes | <?= ucfirst($_SESSION['especialidad']) ?> | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include __DIR__ . '/../navbar.php'; ?>
    
    <div class="container mt-4">
        <h2><i class="fas fa-search me-2"></i> Buscar Pacientes</h2>
        
        <div class="card mt-4">
            <div class="card-header">
                <form method="GET" class="row g-3">
                    <div class="col-md-8">
                        <input type="text" class="form-control" name="busqueda" value="<?= 
                            htmlspecialchars($busqueda) 
                        ?>" placeholder="Nombre o email del paciente">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary">Buscar</button>
                    </div>
                </form>
            </div>
            <div class="card-body">
                <?php if (count($pacientes) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Email</th>
                                    <th>Última Visita</th>
                                    <th>Citas</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pacientes as $paciente): ?>
                                <tr>
                                    <td><?= htmlspecialchars($paciente['nombre']) ?></td>
                                    <td><?= htmlspecialchars($paciente['email']) ?></td>
                                    <td><?= $paciente['ultima_visita'] ? date('d/m/Y', strtotime($paciente['ultima_visita'])) : 'Nunca' ?></td>
                                    <td><?= $paciente['total_citas'] ?></td>
                                    <td>
                                        <a href="ficha.php?id=<?= $paciente['id'] ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-file-medical"></i> Ficha
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">No se encontraron pacientes</div>
                <?php endif; ?>
            </div>
            
        </div>
         <a href="../dashboard.php" class="btn btn-outline-primary me-2">
            <i class="fas fa-tachometer-alt me-1"></i> Volver al menu
        </a>
        <a href="buscar.php" class="btn btn-outline-secondary">
            <i class="fas fa-sync-alt me-1"></i> Actualizar
        </a>
    </div>
</body>
</html> 