<?php
// Configuración inicial
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/conexion.php';
require_once __DIR__ . '/../includes/auth.php';

// Configuración de errores (diferente para producción/desarrollo)
ini_set('display_errors', 0);
error_reporting(E_ALL);

try {
    // Verificar sesión y rol
    verificarSesionPaciente();
    
    // Validar que el paciente_id existe en sesión
    if (empty($_SESSION['paciente_id'])) {
        throw new Exception('Identificación de paciente no disponible', 401);
    }

    // Consulta mejorada con JOIN para obtener más información
    $stmt = $pdo->prepare("
        SELECT 
            c.id, 
            c.fecha, 
            c.hora, 
            c.motivo, 
            c.estado,
            u.nombre as doctor_nombre,
            d.especialidad
        FROM citas c
        JOIN usuarios u ON c.doctor_id = u.id
        JOIN doctores d ON u.id = d.usuario_id
        WHERE c.paciente_id = ?
        ORDER BY c.fecha DESC, c.hora DESC
    ");
    
    $stmt->execute([$_SESSION['paciente_id']]);
    $citas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Procesamiento de datos
    $eventos = array_map(function($cita) {
        return [
            'id' => (int)$cita['id'],
            'title' => "Cita con Dr. {$cita['doctor_nombre']} ({$cita['especialidad']})",
            'start' => "{$cita['fecha']}T{$cita['hora']}",
            'color' => $this->getColorEstado($cita['estado']),
            'extendedProps' => [
                'estado' => $cita['estado'],
                'motivo' => $cita['motivo'],
                'doctor' => $cita['doctor_nombre'],
                'especialidad' => $cita['especialidad']
            ],
            'className' => 'cita-' . $cita['estado']
        ];
    }, $citas);

    // Encabezados de seguridad
    header('Access-Control-Allow-Origin: ' . $_SERVER['HTTP_ORIGIN'] ?? '*');
    header('Access-Control-Allow-Credentials: true');
    header('Cache-Control: no-cache, must-revalidate');
    
    // Respuesta exitosa
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'data' => $eventos,
        'count' => count($eventos),
        'generated_at' => date('Y-m-d H:i:s')
    ]);

} catch (PDOException $e) {
    // Error de base de datos
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Error en la base de datos',
        'message' => $e->getMessage(),
        'code' => $e->getCode()
    ]);
    
} catch (Exception $e) {
    // Otros errores
    http_response_code($e->getCode() ?: 400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'code' => $e->getCode()
    ]);
}

// Función auxiliar para determinar color según estado
function getColorEstado($estado) {
    $colores = [
        'pendiente' => '#ffc107',
        'completada' => '#28a745',
        'cancelada' => '#dc3545',
        'reprogramada' => '#17a2b8'
    ];
    
    return $colores[strtolower($estado)] ?? '#6c757d';
}

exit; // Terminación limpia