<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../../includes/conexion.php';
verificarSesionSecretaria();

// Búsqueda de pacientes
$busqueda = $_GET['busqueda'] ?? '';
$query = "SELECT u.id, u.nombre, u.email, p.telefono 
          FROM usuarios u 
          JOIN pacientes p ON u.id = p.usuario_id 
          WHERE u.nombre LIKE ? OR u.email LIKE ? 
          LIMIT 20";
$stmt = $pdo->prepare($query);
$stmt->execute(["%$busqueda%", "%$busqueda%"]);
$pacientes = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Buscar Paciente | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include __DIR__ . '/navbar.php'; ?>
    
    <div class="container mt-4">
        <h2><i class="fas fa-search me-2"></i> Buscar Paciente</h2>
        
        <form method="GET" class="mb-4">
            <div class="input-group">
                <input type="text" class="form-control" name="busqueda" 
                       value="<?= htmlspecialchars($busqueda) ?>" placeholder="Nombre o email">
                <button class="btn btn-primary" type="submit">Buscar</button>
            </div>
            <div class="mt-4">
            <a href="dashboard.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i> Volver al menu
            </a>
            </div>
        </form>

        <?php if (count($pacientes) > 0): ?>
            <div class="list-group">
                <?php foreach ($pacientes as $p): ?>
                <a href="historial_paciente.php?id=<?= $p['id'] ?>" 
                   class="list-group-item list-group-item-action">
                    <div class="d-flex w-100 justify-content-between">
                        <h5 class="mb-1"><?= htmlspecialchars($p['nombre']) ?></h5>
                        <small>ID: <?= $p['id'] ?></small>
                    </div>
                    <p class="mb-1"><?= htmlspecialchars($p['email']) ?></p>
                    <small>Tel: <?= htmlspecialchars($p['telefono']) ?></small>
                </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-warning">No se encontraron pacientes</div>
        <?php endif; ?>
    </div>
</body>
</html>