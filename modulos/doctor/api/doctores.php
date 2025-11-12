<?php
// Evitar cualquier salida antes de los headers
if (ob_get_level()) ob_clean();

header('Content-Type: application/json');
require_once __DIR__ . '/../../../includes/conexion.php';

// Deshabilitar visualización de errores en producción
ini_set('display_errors', 0);
error_reporting(0);

try {
    // Validar método HTTP
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        throw new Exception('Método no permitido', 405);
    }

    // Verificar parámetro
    if (!isset($_GET['especialidad'])) {
        throw new Exception('Parámetro "especialidad" es requerido', 400);
    }

    $especialidad = strtolower($_GET['especialidad']);
    $especialidadesValidas = ['cardiologia', 'pediatria', 'oncologia'];

    // Validar especialidad
    if (!in_array($especialidad, $especialidadesValidas)) {
        throw new Exception('Especialidad no válida', 400);
    }

    // Consulta segura con PDO
    $stmt = $pdo->prepare("SELECT u.id, u.nombre, d.especialidad 
                          FROM doctores d
                          JOIN usuarios u ON d.usuario_id = u.id
                          WHERE d.especialidad = :especialidad");
    $stmt->bindParam(':especialidad', $especialidad, PDO::PARAM_STR);
    $stmt->execute();
    
    $doctores = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Encabezados CORS para desarrollo
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET');
    
    // Respuesta exitosa
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'data' => $doctores
    ]);
    
} catch (Exception $e) {
    // Manejo de errores
    http_response_code($e->getCode() ?: 500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'especialidades_validas' => ['cardiologia', 'pediatria', 'oncologia']
    ]);
}

exit; // Asegurar terminación limpia