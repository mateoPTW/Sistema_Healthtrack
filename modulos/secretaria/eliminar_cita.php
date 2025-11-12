<?php
require_once __DIR__ . '/auth.php'; // Archivo local en la misma carpeta
require_once __DIR__ . '/../../includes/conexion.php'; // Sube dos niveles para llegar a includes/

if (isset($_GET['id'])) {
  try {
    $stmt = $pdo->prepare("UPDATE citas SET estado = 'cancelada' WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    header("Location: citas.php?cancelada=1");
  } catch (PDOException $e) {
    die("Error al cancelar cita: " . $e->getMessage());
  }
} else {
  header("Location: citas.php");
}
?>