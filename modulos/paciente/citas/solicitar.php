<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../../includes/conexion.php';
verificarSesionPaciente();

// Obtener lista de doctores con sus especialidades
$doctores = $pdo->query("
    SELECT u.id, u.nombre, d.especialidad 
    FROM usuarios u 
    JOIN doctores d ON u.id = d.usuario_id
    ORDER BY u.nombre
")->fetchAll();

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctor_id = (int)$_POST['doctor_id'];
    $fecha = $_POST['fecha'];
    $hora = $_POST['hora'];
    $motivo = filter_input(INPUT_POST, 'motivo', FILTER_SANITIZE_STRING);

    try {
        // Verificar disponibilidad
        $stmt = $pdo->prepare("SELECT id FROM citas 
                             WHERE doctor_id = ? AND fecha = ? AND hora = ? 
                             AND estado != 'cancelada'");
        $stmt->execute([$doctor_id, $fecha, $hora]);
        
        if ($stmt->fetch()) {
            $error = "El doctor no está disponible en ese horario";
        } else {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("INSERT INTO citas 
                                 (paciente_id, doctor_id, fecha, hora, motivo, estado) 
                                 VALUES (?, ?, ?, ?, ?, 'pendiente')");
            $stmt->execute([
                $_SESSION['paciente_id'], 
                $doctor_id, 
                $fecha, 
                $hora, 
                $motivo
            ]);
            
            $pdo->commit();
            
            $_SESSION['toast'] = [
                'tipo' => 'success',
                'mensaje' => 'Cita agendada para el '.date('d/m/Y', strtotime($fecha)).' a las '.substr($hora, 0, 5).' hrs'
            ];
            header("Location: ../dashboard.php");
            exit;
        }
    } catch (PDOException $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = "Error al agendar cita: ".$e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Solicitar Cita | HealthTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .card-cita {
            max-width: 800px;
            margin: 0 auto;
            border-left: 4px solid #0d6efd;
        }
        .doctor-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 50%;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../navbar.php'; ?>
    
    <div class="container py-4">
        <div class="card card-cita shadow mb-4">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="fas fa-calendar-plus me-2"></i> Solicitar Nueva Cita</h4>
            </div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Doctor</label>
                            <select class="form-select" name="doctor_id" required>
                                <option value="">Seleccione un doctor</option>
                                <?php foreach ($doctores as $doctor): ?>
                                    <option value="<?= $doctor['id'] ?>">
                                        Dr. <?= htmlspecialchars($doctor['nombre']) ?> - <?= ucfirst($doctor['especialidad']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Fecha</label>
                            <input type="date" class="form-control" name="fecha" 
                                   min="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Hora</label>
                            <select class="form-select" name="hora" required>
                                <?php 
                                // Horas de 8:00 a 18:00 cada 30 minutos
                                for ($h = 8; $h <= 18; $h++): 
                                    for ($m = 0; $m < 60; $m += 30):
                                        if ($h == 18 && $m > 0) break;
                                        $timeValue = sprintf('%02d:%02d:00', $h, $m);
                                        $timeDisplay = sprintf('%02d:%02d', $h, $m);
                                ?>
                                    <option value="<?= $timeValue ?>"><?= $timeDisplay ?> hrs</option>
                                <?php endfor; endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Duración estimada</label>
                            <input type="text" class="form-control" value="30 minutos" disabled>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Motivo de consulta</label>
                        <textarea class="form-control" name="motivo" rows="3" required 
                                  placeholder="Describa brevemente el motivo de su consulta"></textarea>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="../dashboard.php" class="btn btn-secondary me-md-2">
                            <i class="fas fa-times me-1"></i> Cancelar
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-calendar-check me-1"></i> Solicitar Cita
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-seleccionar primera hora disponible al elegir fecha
        document.querySelector('input[name="fecha"]').addEventListener('change', function() {
            if(this.value === new Date().toISOString().split('T')[0]) {
                // Si es hoy, seleccionar hora posterior a la hora actual
                const now = new Date();
                const currentHour = now.getHours();
                const currentMinutes = now.getMinutes();
                
                let horaSeleccionada = '08:00';
                if(currentHour >= 8 && currentHour < 18) {
                    const nextSlot = currentMinutes < 30 ? 
                        `${currentHour}:30` : 
                        `${currentHour+1}:00`;
                    horaSeleccionada = nextSlot.padStart(5, '0');
                }
                
                document.querySelector('select[name="hora"]').value = horaSeleccionada + ':00';
            }
        });
    </script>
</body>
</html>