<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
verificarSesionDoctor();

$historia_id = $_GET['id'] ?? null;
$doctor_id = $_SESSION['doctor_id'];

if (!$historia_id) {
    header("Location: listar.php");
    exit;
}

try {
    // Obtener la historia clínica con información de paciente y doctor
    $stmt = $pdo->prepare("
        SELECT h.*, 
               p.nombre as paciente_nombre,
               p.email as paciente_email,
               pac.dni as paciente_dni,
               pac.telefono as paciente_telefono,
               pac.direccion as paciente_direccion,
               pac.fecha_nacimiento as paciente_nacimiento,
               d.nombre as doctor_nombre,
               doc.especialidad
        FROM historias_clinicas h
        JOIN usuarios p ON h.paciente_id = p.id
        JOIN pacientes pac ON p.id = pac.usuario_id
        JOIN usuarios d ON h.doctor_id = d.id
        JOIN doctores doc ON d.id = doc.usuario_id
        WHERE h.id = ? AND h.doctor_id = ?
    ");
    $stmt->execute([$historia_id, $doctor_id]);
    $historia = $stmt->fetch();

    if (!$historia) {
        $_SESSION['error'] = 'Historia clínica no encontrada o no tienes permiso para verla';
        header("Location: listar.php");
        exit;
    }

    // Calcular edad del paciente
    $edad = '';
    if ($historia['paciente_nacimiento']) {
        $fechaNac = new DateTime($historia['paciente_nacimiento']);
        $hoy = new DateTime();
        $edad = $fechaNac->diff($hoy)->y;
    }

} catch (PDOException $e) {
    die("Error al obtener historia clínica: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historia Clínica #<?= $historia['id'] ?> | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .historia-header {
            border-bottom: 2px solid #dee2e6;
            margin-bottom: 20px;
        }
        .historia-section {
            margin-bottom: 30px;
        }
        .section-title {
            border-left: 4px solid #dc3545;
            padding-left: 10px;
            margin-bottom: 15px;
        }
        .datos-paciente .card {
            border-left: 4px solid #0d6efd;
        }
        .print-only {
            display: none;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            .print-only {
                display: block !important;
            }
            body {
                padding: 20px;
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <h2><i class="fas fa-file-medical me-2"></i> Historia Clínica #<?= $historia['id'] ?></h2>
            <div>
                <button onclick="window.print()" class="btn btn-outline-primary me-2">
                    <i class="fas fa-print me-1"></i> Imprimir
                </button>
                <a href="listar.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Volver
                </a>
            </div>
        </div>

        <div class="print-only text-center mb-4">
            <h2>HealthTrack - Historia Clínica</h2>
            <p>N° <?= $historia['id'] ?> - Fecha: <?= date('d/m/Y H:i', strtotime($historia['fecha_creacion'])) ?></p>
        </div>

        <div class="historia-header">
            <div class="row">
                <div class="col-md-6">
                    <h4 class="section-title">Datos del Paciente</h4>
                    <div class="card datos-paciente mb-3">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Nombre:</strong> <?= htmlspecialchars($historia['paciente_nombre']) ?></p>
                                    <p><strong>Edad:</strong> <?= $edad ?> años</p>
                                    <p><strong>DNI:</strong> <?= htmlspecialchars($historia['paciente_dni']) ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Teléfono:</strong> <?= htmlspecialchars($historia['paciente_telefono']) ?></p>
                                    <p><strong>Dirección:</strong> <?= htmlspecialchars($historia['paciente_direccion']) ?></p>
                                    <p><strong>Nacimiento:</strong> <?= date('d/m/Y', strtotime($historia['paciente_nacimiento'])) ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <h4 class="section-title">Datos del Médico</h4>
                    <div class="card mb-3">
                        <div class="card-body">
                            <p><strong>Médico:</strong> Dr. <?= htmlspecialchars($historia['doctor_nombre']) ?></p>
                            <p><strong>Especialidad:</strong> <?= ucfirst($historia['especialidad']) ?></p>
                            <p><strong>Fecha:</strong> <?= date('d/m/Y H:i', strtotime($historia['fecha_creacion'])) ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="historia-section">
            <h4 class="section-title">Motivo de Consulta</h4>
            <div class="p-3 bg-light rounded">
                <?= nl2br(htmlspecialchars($historia['motivo_consulta'])) ?>
            </div>
        </div>

        <?php if (!empty($historia['historia_enfermedad'])): ?>
        <div class="historia-section">
            <h4 class="section-title">Historia de la Enfermedad Actual</h4>
            <div class="p-3 bg-light rounded">
                <?= nl2br(htmlspecialchars($historia['historia_enfermedad'])) ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($historia['antecedentes'])): ?>
        <div class="historia-section">
            <h4 class="section-title">Antecedentes</h4>
            <div class="p-3 bg-light rounded">
                <?= nl2br(htmlspecialchars($historia['antecedentes'])) ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($historia['examen_fisico'])): ?>
        <div class="historia-section">
            <h4 class="section-title">Examen Físico</h4>
            <div class="p-3 bg-light rounded">
                <?= nl2br(htmlspecialchars($historia['examen_fisico'])) ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($historia['diagnostico'])): ?>
        <div class="historia-section">
            <h4 class="section-title">Diagnóstico</h4>
            <div class="p-3 bg-light rounded">
                <?= nl2br(htmlspecialchars($historia['diagnostico'])) ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($historia['tratamiento'])): ?>
        <div class="historia-section">
            <h4 class="section-title">Tratamiento</h4>
            <div class="p-3 bg-light rounded">
                <?= nl2br(htmlspecialchars($historia['tratamiento'])) ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($historia['observaciones'])): ?>
        <div class="historia-section">
            <h4 class="section-title">Observaciones</h4>
            <div class="p-3 bg-light rounded">
                <?= nl2br(htmlspecialchars($historia['observaciones'])) ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="no-print mt-4 border-top pt-3">
            <a href="editar.php?id=<?= $historia['id'] ?>" class="btn btn-primary me-2">
                <i class="fas fa-edit me-1"></i> Editar
            </a>
            <a href="listar.php" class="btn btn-outline-secondary">
                <i class="fas fa-list me-1"></i> Ver todas
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>