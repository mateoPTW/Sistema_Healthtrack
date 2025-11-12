<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../../includes/conexion.php';

// Procesar nueva cita
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['crear_cita'])) {
    $paciente_id = (int)$_POST['paciente_id'];
    $doctor_id = (int)$_POST['doctor_id'];
    $fecha = $_POST['fecha'];
    $hora = $_POST['hora'];
    $motivo = filter_input(INPUT_POST, 'motivo', FILTER_SANITIZE_STRING);

    try {
        // Validar disponibilidad
        $stmt = $pdo->prepare("SELECT id FROM citas 
                             WHERE doctor_id = ? AND fecha = ? AND hora = ? 
                             AND estado != 'cancelada'");
        $stmt->execute([$doctor_id, $fecha, $hora]);
        
        if ($stmt->fetch()) {
            $error = "❌ El doctor ya tiene una cita programada en ese horario";
        } else {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("INSERT INTO citas 
                                 (paciente_id, doctor_id, fecha, hora, motivo, estado) 
                                 VALUES (?, ?, ?, ?, ?, 'pendiente')");
            $stmt->execute([$paciente_id, $doctor_id, $fecha, $hora, $motivo]);
            
            $pdo->commit();
            
            // Prepara datos para el calendario
            $_SESSION['new_event'] = [
                'title' => 'Nueva cita',
                'start' => "$fecha"."T"."$hora",
                'color' => '#ffc107'
            ];
            
            $success = "✅ Cita agendada para " . date('d/m/Y', strtotime($fecha)) . " a las " . substr($hora, 0, 5) . " hrs";
            
            // Redirigir para evitar reenvío del formulario
            header("Location: ".$_SERVER['PHP_SELF']);
            exit;
        }
    } catch (PDOException $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = "❌ Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Gestión de Citas | HealthTrack</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
  <!-- FullCalendar CSS -->
  <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css' rel='stylesheet' />
</head>
<body>
  <div class="container mt-4">
    <h2 class="mb-4"><i class="fas fa-calendar-check me-2"></i> Gestión de Citas</h2>

    <!-- Alertas -->
    <?php if (isset($success)): ?>
      <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
      <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <!-- Formulario Nueva Cita -->
    <div class="card shadow mb-4">
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Agendar Nueva Cita</h5>
      </div>
      <div class="card-body">
        <form method="POST">
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Paciente</label>
              <select class="form-select" name="paciente_id" required>
                <?php
                $pacientes = $pdo->query("SELECT u.id, u.nombre FROM usuarios u JOIN pacientes p ON u.id = p.usuario_id")->fetchAll();
                foreach ($pacientes as $p): ?>
                  <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nombre']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Doctor</label>
              <select class="form-select" name="doctor_id" required>
                <?php
                $doctores = $pdo->query("SELECT u.id, u.nombre FROM usuarios u JOIN doctores d ON u.id = d.usuario_id")->fetchAll();
                foreach ($doctores as $d): ?>
                  <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['nombre']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Fecha</label>
              <input type="date" class="form-control" name="fecha" id="fecha" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Hora</label>
              <input type="time" class="form-control" name="hora" min="08:00" max="18:00" step="900" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Motivo de Consulta</label>
            <textarea class="form-control" name="motivo" rows="2" required></textarea>
          </div>
          <button type="submit" name="crear_cita" class="btn btn-primary">
            <i class="fas fa-save me-1"></i> Guardar Cita
          </button>
          <a href="dashboard.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Volver al menu
       </a>
        </form>
      </div>
    </div>

    <!-- Calendario Interactivo -->
    <div class="card shadow mb-4">
      <div class="card-header bg-light">
        <h5 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Calendario de Citas</h5>
      </div>
      <div class="card-body">
        <div id="calendar"></div>
      </div>
    </div>

    <!-- Modal para Detalles -->
    <div class="modal fade" id="eventModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="modalTitle"></h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <p><strong>Motivo:</strong> <span id="modalMotivo"></span></p>
            <p><strong>Estado:</strong> <span id="modalEstado" class="badge"></span></p>
          </div>
          <div class="modal-footer">
            <a id="modalEditBtn" href="#" class="btn btn-primary">
              <i class="fas fa-edit me-1"></i> Editar
            </a>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
  <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/es.js"></script>
  <!-- FullCalendar JS -->
  <script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js'></script>
  <script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/locales/es.min.js'></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

  <script>
    flatpickr("#fecha", {
      locale: "es",
      minDate: "today",
      dateFormat: "Y-m-d"
    });

    document.addEventListener('DOMContentLoaded', function() {
      const calendarEl = document.getElementById('calendar');
      const calendar = new FullCalendar.Calendar(calendarEl, {
        locale: 'es',
        initialView: 'dayGridMonth',
        headerToolbar: {
          left: 'prev,next today',
          center: 'title',
          right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        events: 'api/citas.php',
        eventClick: function(info) {
          const evento = info.event;
          $('#modalTitle').text(evento.title);
          $('#modalMotivo').text(evento.extendedProps.motivo);

          const estado = evento.extendedProps.estado;
          const badgeClass = estado === 'pendiente' ? 'bg-warning' :
                            (estado === 'completada' ? 'bg-success' : 'bg-danger');
          $('#modalEstado').text(estado.charAt(0).toUpperCase() + estado.slice(1))
                           .attr('class', 'badge ' + badgeClass);

          $('#modalEditBtn').attr('href', 'editar_cita.php?id=' + evento.id);
          new bootstrap.Modal(document.getElementById('eventModal')).show();
        },
        dateClick: function(info) {
          document.getElementById('fecha').value = info.dateStr;
          document.getElementById('fecha').dispatchEvent(new Event('change'));
        }
      });
      calendar.render();

      $('form').on('submit', function() {
        setTimeout(() => { calendar.refetchEvents(); }, 1000);
      });
    });
  </script>
</body>
</html>
