<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>HealthTrack - Clínica Médica</title>
  <!-- Bootstrap 5 CDN -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome (íconos) -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <!-- Estilos personalizados -->
  <style>
    body {
      background-color: #f8f9fa;
      font-family: 'Arial', sans-serif;
    }
    .welcome-box {
      background: linear-gradient(135deg, #007bff, #00b4ff);
      color: white;
      border-radius: 15px;
      padding: 30px;
      margin-bottom: 30px;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }
    .role-card {
      transition: transform 0.3s, box-shadow 0.3s;
      border-radius: 10px;
      border: none;
      cursor: pointer;
    }
    .role-card:hover {
      transform: translateY(-10px);
      box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
    }
    .role-icon {
      font-size: 2.5rem;
      margin-bottom: 15px;
    }
  </style>
</head>
<body>
  <!-- Barra de navegación -->
  <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
      <a class="navbar-brand" href="#">
        <i class="fas fa-heartbeat me-2"></i> <strong>HealthTrack</strong>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto">
          <li class="nav-item">
            <a class="nav-link" href="#"><i class="fas fa-info-circle me-1"></i> Acerca de</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#"><i class="fas fa-phone me-1"></i> Contacto</a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <!-- Contenido principal -->
  <div class="container py-5">
    <div class="welcome-box text-center">
      <h1 class="display-4"><i class="fas fa-heartbeat me-2"></i> Bienvenido a HealthTrack</h1>
      <p class="lead">Sistema de gestión clínica integral</p>
    </div>

    <div class="row text-center">
      <!-- Tarjeta Secretaría -->
      <div class="col-md-3 mb-4">
        <div class="card role-card h-100 bg-pink text-white" onclick="window.location.href='modulos/secretaria/login.php'">
          <div class="card-body">
            <div class="role-icon">
              <i class="fas fa-user-secret"></i>
            </div>
            <h3>Secretaría</h3>
            <p>Gestión de citas y pacientes</p>
            <a href="modulos/secretaria/login.php" class="btn btn-light btn-sm">Ingresar</a>
          </div>
        </div>
      </div>

      <!-- Tarjeta Doctor -->
      <div class="col-md-3 mb-4">
        <div class="card role-card h-100 bg-secondary text-white" onclick="window.location.href='modulos/doctor/login.php'">
          <div class="card-body">
            <div class="role-icon">
              <i class="fas fa-user-md"></i>
            </div>
            <h3>Doctor</h3>
            <p>Diagnósticos y consultas</p>
            <a href="modulos/doctor/login.php" class="btn btn-light btn-sm">Ingresar</a>
          </div>
        </div>
      </div>

      <!-- Tarjeta Paciente -->
      <div class="col-md-3 mb-4">
        <div class="card role-card h-100 bg-warning text-dark" onclick="window.location.href='modulos/paciente/login.php'">
          <div class="card-body">
            <div class="role-icon">
              <i class="fas fa-user-injured"></i>
            </div>
            <h3>Paciente</h3>
            <p>Mis citas y resultados</p>
            <a href="modulos/paciente/login.php" class="btn btn-dark btn-sm">Ingresar</a>
          </div>
        </div>
      </div>

      <!-- Tarjeta Administrador -->
      <div class="col-md-3 mb-4">
        <div class="card role-card h-100 bg-danger text-white" onclick="window.location.href='modulos/admin/login.php'">
          <div class="card-body">
            <div class="role-icon">
              <i class="fas fa-lock"></i>
            </div>
            <h3>Administrador</h3>
            <p>Gestión del sistema</p>
            <a href="modulos/admin/login.php" class="btn btn-light btn-sm">Ingresar</a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Pie de página -->
  <footer class="bg-dark text-white py-4">
    <div class="container text-center">
      <p class="mb-0">© 2023 HealthTrack - Todos los derechos reservados</p>
    </div>
  </footer>

  <!-- Scripts (Bootstrap y jQuery) -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
  <!-- Estilos dinámicos para las tarjetas -->
  <script>
    $(document).ready(function() {
      // Colores de fondo para las tarjetas
      $('.bg-pink').css('background', 'linear-gradient(135deg, #F781D8, #E75480)');
      $('.bg-secondary').css('background', 'linear-gradient(135deg, #6C757D, #495057)');
      $('.bg-warning').css('background', 'linear-gradient(135deg, #FFC107, #FFA000)');
      $('.bg-danger').css('background', 'linear-gradient(135deg, #DC3545, #A71D2A)');
    });
  </script>
</body>
</html>