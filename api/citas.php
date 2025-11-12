<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../modulos/secretaria/auth.php'; // Para auth.php de secretaria
require_once __DIR__ . '/../includes/conexion.php'; // Para conexión a DB

try {
    $query = "SELECT 
                c.id,
                p.nombre AS paciente,
                d.nombre AS doctor,
                c.fecha,
                c.hora,
                c.motivo,
                c.estado,
                CONCAT(c.fecha, 'T', c.hora) AS start
              FROM citas c
              JOIN usuarios p ON c.paciente_id = p.id
              JOIN usuarios d ON c.doctor_id = d.id
              ORDER BY c.fecha";

    $stmt = $pdo->query($query);
    $citas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Formatear para FullCalendar
    $eventos = [];
    foreach ($citas as $cita) {
        $eventos[] = [
            'id' => $cita['id'],
            'title' => $cita['paciente'] . ' - ' . $cita['doctor'],
            'start' => $cita['start'],
            'extendedProps' => [
                'motivo' => $cita['motivo'],
                'estado' => $cita['estado']
            ],
            'color' => $cita['estado'] == 'pendiente' ? '#ffc107' : 
                      ($cita['estado'] == 'completada' ? '#28a745' : '#dc3545')
        ];
    }

    echo json_encode($eventos);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}