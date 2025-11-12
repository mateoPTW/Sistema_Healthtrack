<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
verificarSesionDoctor();

$receta_id = $_GET['id'] ?? null;
$doctor_id = $_SESSION['doctor_id'];

if (!$receta_id) {
    header("Location: historial.php");
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT r.*, 
                          p.nombre as paciente, 
                          pac.dni,
                          d.nombre as doctor, 
                          doc.especialidad,
                          c.fecha as fecha_cita, 
                          c.motivo
                          FROM recetas r
                          JOIN usuarios p ON r.paciente_id = p.id
                          JOIN pacientes pac ON p.id = pac.usuario_id
                          JOIN usuarios d ON r.doctor_id = d.id
                          JOIN doctores doc ON d.id = doc.usuario_id
                          LEFT JOIN citas c ON r.cita_id = c.id
                          WHERE r.id = ? AND r.doctor_id = ?");
    $stmt->execute([$receta_id, $doctor_id]);
    $receta = $stmt->fetch();

    if (!$receta) {
        header("Location: historial.php");
        exit;
    }
} catch (PDOException $e) {
    die("Error al obtener receta: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Receta Médica #<?= $receta['id'] ?> | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            body { padding: 20px; }
            .no-print { display: none !important; }
            .print-section { border: none !important; }
        }
        .receta-header {
            border-bottom: 2px solid #dee2e6;
            margin-bottom: 20px;
        }
        .receta-body {
            min-height: 400px;
        }
        .receta-footer {
            border-top: 2px solid #dee2e6;
            margin-top: 40px;
            padding-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container print-section">
        <div class="text-end no-print mb-3">
            <button onclick="window.print()" class="btn btn-primary me-2">
                <i class="fas fa-print me-1"></i> Imprimir
            </button>
            <button onclick="window.close()" class="btn btn-secondary">
                <i class="fas fa-times me-1"></i> Cerrar
            </button>
        </div>

        <div class="receta-header">
            <div class="row">
                <div class="col-6">
                    <h2>HealthTrack</h2>
                    <p>Sistema de Gestión Médica</p>
                </div>
                <div class="col-6 text-end">
                    <h4>RECETA MÉDICA</h4>
                    <p>N° <?= $receta['id'] ?></p>
                    <p>Fecha: <?= date('d/m/Y', strtotime($receta['fecha'])) ?></p>
                </div>
            </div>
        </div>

        <div class="receta-body">
            <div class="row mb-4">
                <div class="col-md-6">
                    <h5>Paciente:</h5>
                    <p><?= htmlspecialchars($receta['paciente']) ?></p>
                    <p>DNI: <?= htmlspecialchars($receta['dni']) ?></p>
                </div>
                <div class="col-md-6">
                    <h5>Médico:</h5>
                    <p>Dr. <?= htmlspecialchars($receta['doctor']) ?></p>
                    <p>Especialidad: <?= ucfirst($receta['especialidad']) ?></p>
                </div>
            </div>

            <?php if ($receta['cita_id']): ?>
            <div class="mb-4">
                <h5>Motivo de Consulta:</h5>
                <p><?= htmlspecialchars($receta['motivo']) ?></p>
            </div>
            <?php endif; ?>

            <div class="mb-4">
                <h5>Medicamentos:</h5>
                <div class="border p-3">
                    <?= nl2br(htmlspecialchars($receta['medicamentos'])) ?>
                </div>
            </div>

            <div class="mb-4">
                <h5>Instrucciones:</h5>
                <div class="border p-3">
                    <?= nl2br(htmlspecialchars($receta['instrucciones'])) ?>
                </div>
            </div>
        </div>

        <div class="receta-footer">
            <div class="row">
                <div class="col-md-6">
                    <p>Firma del Paciente:</p>
                    <p class="mt-4">__________________________</p>
                </div>
                <div class="col-md-6 text-end">
                    <p>Firma y Sello del Médico:</p>
                    <p class="mt-4">__________________________</p>
                    <p>Dr. <?= htmlspecialchars($receta['doctor']) ?></p>
                    <p><?= htmlspecialchars($receta['especialidad']) ?></p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>