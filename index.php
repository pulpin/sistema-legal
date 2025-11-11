<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estudio Jurídico Andrade & Asociados</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1a3a5f;
            --secondary-color: #c9a96e;
            --accent-color: #8b0000;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--primary-color) 0%, #2c5282 100%);
            color: white;
            padding: 120px 0 80px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('https://images.unsplash.com/photo-1589829545856-d10d557cf95f?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80') center/cover;
            opacity: 0.1;
        }
        
        .gold-accent {
            color: var(--secondary-color);
        }
        
        .btn-gold {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
            color: #000;
            font-weight: 600;
            padding: 12px 30px;
        }
        
        .btn-gold:hover {
            background-color: #b8944a;
            border-color: #b8944a;
            color: #000;
        }
        
        .feature-icon {
            width: 80px;
            height: 80px;
            background: var(--primary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            border: 3px solid var(--secondary-color);
        }
        
        .section-title {
            position: relative;
            margin-bottom: 3rem;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: var(--secondary-color);
        }
        
        .navbar {
            background: rgba(26, 58, 95, 0.95) !important;
            backdrop-filter: blur(10px);
        }
        
        .turno-form-section {
            background: #f8f9fa;
        }
        
        .calendar-day {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .calendar-day:hover {
            background-color: #e9ecef;
        }
        
        .calendar-day.disabled {
            background-color: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
        }
        
        .calendar-day.selected {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        
        .time-slot {
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 8px 12px;
            margin: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .time-slot:hover {
            background-color: #e9ecef;
        }
        
        .time-slot.selected {
            background-color: var(--secondary-color);
            color: #000;
            border-color: var(--secondary-color);
        }
        
        .time-slot.disabled {
            background-color: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
        }
        .calendar-day {
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 10px 5px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
    background: white;
    min-height: 60px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
}

.calendar-day:hover {
    background-color: #e9ecef;
    transform: translateY(-2px);
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.calendar-day.disabled {
    background-color: #f8f9fa;
    color: #6c757d;
    cursor: not-allowed;
    opacity: 0.5;
}

.calendar-day.disabled:hover {
    background-color: #f8f9fa;
    transform: none;
    box-shadow: none;
}

.calendar-day.today {
    background-color: #007bff;
    color: white;
    border-color: #007bff;
}

.calendar-day.weekend {
    background-color: #fff3cd;
    border-color: #ffeaa7;
}

.calendar-day.selected {
    background-color: #28a745;
    color: white;
    border-color: #28a745;
    transform: scale(1.05);
}

.calendar-day .small {
    font-size: 0.7em;
    margin-top: 2px;
}

.time-slot {
    border: 1px solid #dee2e6;
    border-radius: 5px;
    padding: 10px 15px;
    margin: 5px;
    cursor: pointer;
    transition: all 0.3s ease;
    background: white;
    flex: 0 0 calc(33.333% - 10px);
    text-align: center;
}

.time-slot:hover {
    background-color: #e9ecef;
    transform: translateY(-2px);
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.time-slot.selected {
    background-color: #ffc107;
    color: #000;
    border-color: #ffc107;
    transform: scale(1.05);
}

.time-slot.disabled {
    background-color: #f8f9fa;
    color: #6c757d;
    cursor: not-allowed;
    opacity: 0.5;
}

#timeSlots {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-start;
    gap: 5px;
}

.calendar-day {
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 8px 5px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
    background: white;
    min-height: 50px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    font-size: 0.9em;
}

.calendar-day:hover:not(.disabled):not(.empty-day) {
    background-color: #e9ecef;
    transform: translateY(-2px);
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.calendar-day.disabled {
    background-color: #f8f9fa;
    color: #6c757d;
    cursor: not-allowed;
    opacity: 0.5;
}

.calendar-day.disabled:hover {
    background-color: #f8f9fa;
    transform: none;
    box-shadow: none;
}

.calendar-day.empty-day {
    background-color: transparent;
    border-color: transparent;
    cursor: default;
}

.calendar-day.today {
    background-color: #007bff;
    color: white;
    border-color: #007bff;
}

.calendar-day.weekend {
    background-color: #fff3cd;
    border-color: #ffeaa7;
}

.calendar-day.selected {
    background-color: #28a745;
    color: white;
    border-color: #28a745;
    transform: scale(1.05);
}

.day-number {
    font-weight: bold;
}

.today-indicator {
    font-size: 0.7em;
    margin-top: 2px;
    font-weight: normal;
}

.time-slot {
    border: 1px solid #dee2e6;
    border-radius: 5px;
    padding: 10px 15px;
    margin: 5px;
    cursor: pointer;
    transition: all 0.3s ease;
    background: white;
    flex: 0 0 calc(33.333% - 10px);
    text-align: center;
    font-size: 0.9em;
}

.time-slot:hover {
    background-color: #e9ecef;
    transform: translateY(-2px);
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.time-slot.selected {
    background-color: #ffc107;
    color: #000;
    border-color: #ffc107;
    transform: scale(1.05);
}

.time-slot.disabled {
    background-color: #f8f9fa;
    color: #6c757d;
    cursor: not-allowed;
    opacity: 0.5;
}

#timeSlots {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-start;
    gap: 5px;
}

#calendarDays {
    min-height: 300px;
}

/* Asegurar que haya exactamente 7 columnas (7 días de la semana) */
#calendarDays .col {
    flex: 0 0 14.2857%; /* 100% / 7 */
    max-width: 14.2857%;
}
/* Colores para días disponibles y no disponibles */
.calendar-day.disponible {
    background-color: #d4edda;
    border-color: #c3e6cb;
    color: #155724;
    cursor: pointer;
}

.calendar-day.disponible:hover {
    background-color: #c3e6cb;
    transform: translateY(-2px);
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.calendar-day.no-disponible {
    background-color: #f8d7da;
    border-color: #f5c6cb;
    color: #721c24;
    cursor: not-allowed;
    opacity: 0.7;
}

.calendar-day.no-disponible:hover {
    background-color: #f8d7da;
    transform: none;
    box-shadow: none;
}

.calendar-day.disponible.selected {
    background-color: #28a745;
    color: white;
    border-color: #28a745;
    transform: scale(1.05);
}

.calendar-day.today.disponible {
    background-color: #007bff;
    color: white;
    border-color: #007bff;
}

.calendar-day.today.no-disponible {
    background-color: #dc3545;
    color: white;
    border-color: #dc3545;
}

/* Indicador de disponibilidad */
.disponible-indicator {
    font-size: 0.7em;
    margin-top: 2px;
    color: #28a745;
}

.calendar-day.selected .disponible-indicator {
    color: white;
}

/* Leyenda de colores */
.leyenda-colores {
    display: flex;
    justify-content: center;
    gap: 15px;
    margin-top: 10px;
    flex-wrap: wrap;
}

.color-item {
    display: flex;
    align-items: center;
    gap: 5px;
    font-size: 0.8em;
}

.color-box {
    width: 15px;
    height: 15px;
    border-radius: 3px;
    border: 1px solid #ddd;
}

.color-disponible {
    background-color: #d4edda;
}

.color-no-disponible {
    background-color: #f8d7da;
}

.color-hoy {
    background-color: #007bff;
}

.color-seleccionado {
    background-color: #28a745;
}
/* Colores para días disponibles y no disponibles */
.calendar-day.disponible {
    background-color: #d4edda;
    border-color: #c3e6cb;
    color: #155724;
    cursor: pointer;
}

.calendar-day.disponible:hover {
    background-color: #c3e6cb;
    transform: translateY(-2px);
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.calendar-day.no-disponible {
    background-color: #f8d7da;
    border-color: #f5c6cb;
    color: #721c24;
    cursor: not-allowed;
    opacity: 0.7;
}

.calendar-day.disponible.selected {
    background-color: #28a745;
    color: white;
    border-color: #28a745;
    transform: scale(1.05);
}

.calendar-day.today.disponible {
    background-color: #007bff;
    color: white;
    border-color: #007bff;
}

.calendar-day.today.disponible.selected {
    background-color: #28a745;
    color: white;
    border-color: #28a745;
}

/* Indicador de que es clickeable */
.clickable-indicator {
    font-size: 0.6em;
    margin-top: 2px;
    color: #28a745;
    opacity: 0.7;
}

.calendar-day.selected .clickable-indicator {
    color: white;
    opacity: 1;
}

/* Mejor visualización del cursor */
.calendar-day.disponible {
    cursor: pointer !important;
}

.calendar-day.no-disponible,
.calendar-day.disabled {
    cursor: not-allowed !important;
}
/* Estilos para mensajes de alerta */
.alert-fixed {
    position: fixed;
    top: 100px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 9999;
    min-width: 400px;
    max-width: 90%;
}

/* Asegurar que los mensajes sean visibles */
.alert {
    font-size: 1.1em;
    font-weight: 500;
}

.alert-success {
    background-color: #d1e7dd;
    border-color: #badbcc;
    color: #0f5132;
}

.alert-danger {
    background-color: #f8d7da;
    border-color: #f5c6cb;
    color: #721c24;
}
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#">
                <i class="fas fa-balance-scale me-2 gold-accent"></i>
                Estudio Jurídico Andrade & Asociados
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="#inicio">Inicio</a></li>
                    <li class="nav-item"><a class="nav-link" href="#nosotros">Nosotros</a></li>
                    <li class="nav-item"><a class="nav-link" href="#servicios">Servicios</a></li>
                    <li class="nav-item"><a class="nav-link" href="#turnos">Sacar Turno</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contacto">Contacto</a></li>
                    <li class="nav-item ms-2">
                        <a href="index2.php" class="btn btn-outline-light btn-sm">
                            <i class="fas fa-sign-in-alt me-1"></i>Acceso PatagonLex
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="inicio" class="hero-section">
        <div class="container position-relative">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold mb-4">
                        <span class="gold-accent">Estudio Jurídico</span><br>
                        Andrade & Asociados
                    </h1>
                    <p class="lead mb-4">
                        Más de 20 años brindando soluciones jurídicas integrales con compromiso, 
                        experiencia y dedicación. Su confianza es nuestro patrimonio.
                    </p>
                    <div class="d-flex gap-3 flex-wrap">
                        <a href="#turnos" class="btn btn-gold btn-lg">
                            <i class="fas fa-calendar-check me-2"></i>
                            Sacar Turno
                        </a>
                        <a href="#servicios" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-scale-balanced me-2"></i>
                            Nuestros Servicios
                        </a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="text-center">
                        <img src="assets/img/estudio2.webp" 
                             alt="Estudio Jurídico" class="img-fluid rounded-3 shadow-lg">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Nosotros Section -->
    <section id="nosotros" class="py-5 bg-white">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <img src="assets/img/estudio1.webp" 
                         alt="Nuestro Estudio - Reunión de abogados" class="img-fluid rounded-3 shadow">
                </div>
                <div class="col-lg-6">
                    <h2 class="section-title">Sobre Nosotros</h2>
                    <p class="lead">
                        El <strong>Estudio Jurídico Andrade & Asociados</strong> es una firma legal con una trayectoria 
                        de más de dos décadas, caracterizada por la excelencia profesional y el trato personalizado.
                    </p>
                    <p>
                        Fundado por el Dr. Roberto Andrade, nuestro estudio ha crecido manteniendo los más altos 
                        estándares de calidad en el servicio jurídico. Combinamos la experiencia de profesionales 
                        senior con el dinamismo de jóvenes abogados especializados en diversas áreas del derecho.
                    </p>
                    <p>
                        Nuestra filosofía se basa en tres pilares fundamentales: <strong>compromiso</strong> con 
                        nuestros clientes, <strong>excelencia</strong> profesional y <strong>confidencialidad</strong> 
                        absoluta en cada caso que manejamos.
                    </p>
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-award gold-accent me-3 fa-2x"></i>
                                <div>
                                    <h5 class="mb-0">+20 Años</h5>
                                    <small class="text-muted">de experiencia</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-users gold-accent me-3 fa-2x"></i>
                                <div>
                                    <h5 class="mb-0">Gran cantidad</h5>
                                    <small class="text-muted">clientes satisfechos</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Servicios Section -->
    <section id="servicios" class="py-5 bg-light">
        <div class="container">
            <h2 class="text-center section-title">Nuestras Áreas de Práctica</h2>
            <p class="text-center lead mb-5">Especialistas en múltiples ramas del derecho</p>
            
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon">
                                <i class="fas fa-gavel text-white fa-2x"></i>
                            </div>
                            <h4 class="fw-bold">Derecho Penal</h4>
                            <p class="text-muted">
                                Defensa penal integral, asesoramiento en procesos judiciales y recursos.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon">
                                <i class="fas fa-home text-white fa-2x"></i>
                            </div>
                            <h4 class="fw-bold">Derecho Civil</h4>
                            <p class="text-muted">
                                Sucesiones, contratos, daños y perjuicios, derechos reales y familia.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon">
                                <i class="fas fa-briefcase text-white fa-2x"></i>
                            </div>
                            <h4 class="fw-bold">Derecho Laboral</h4>
                            <p class="text-muted">
                                Despidos, accidentes laborales, negociaciones y asesoramiento empresarial.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon">
                                <i class="fas fa-building text-white fa-2x"></i>
                            </div>
                            <h4 class="fw-bold">Derecho Comercial</h4>
                            <p class="text-muted">
                                Sociedades, concursos y quiebras, contratos comerciales, propiedad intelectual.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon">
                                <i class="fas fa-user-friends text-white fa-2x"></i>
                            </div>
                            <h4 class="fw-bold">Derecho de Familia</h4>
                            <p class="text-muted">
                                Divorcios, alimentos, tenencia, régimen de visitas, adopciones.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon">
                                <i class="fas fa-landmark text-white fa-2x"></i>
                            </div>
                            <h4 class="fw-bold">Derecho Administrativo</h4>
                            <p class="text-muted">
                                Procedimientos administrativos, contrataciones estatales, recursos.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Turnos Section -->
    <section id="turnos" class="turno-form-section py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="card shadow border-0">
                        <div class="card-body p-5">
                            <h2 class="text-center section-title mb-4">Solicitar Turno</h2>
                            <p class="text-center text-muted mb-4">
                                Seleccione la fecha y horario disponible para su consulta
                            </p>
                            
                            <form id="turnoForm" method="POST" action="procesar_turno2.php">
                                <div class="row">
                                    <!-- Paso 1: Información Personal -->
                                    <div class="col-lg-6">
                                        <h5 class="mb-4">Información Personal</h5>
                                        <div class="row g-3">
                                            <div class="col-12">
                                                <label for="nombre" class="form-label">Nombre y Apellido *</label>
                                                <input type="text" class="form-control" id="nombre" name="nombre" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label for="telefono" class="form-label">Teléfono *</label>
                                                <input type="tel" class="form-control" id="telefono" name="telefono" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label for="email" class="form-label">Email</label>
                                                <input type="email" class="form-control" id="email" name="email">
                                            </div>
                                            <div class="col-12">
                                                <label for="area_consulta" class="form-label">Área de Consulta *</label>
                                                <select class="form-select" id="area_consulta" name="area_consulta" required>
                                                    <option value="">Seleccione un área</option>
                                                    <option value="penal">Derecho Penal</option>
                                                    <option value="civil">Derecho Civil</option>
                                                    <option value="laboral">Derecho Laboral</option>
                                                    <option value="comercial">Derecho Comercial</option>
                                                    <option value="familia">Derecho de Familia</option>
                                                    <option value="administrativo">Derecho Administrativo</option>
                                                    <option value="otro">Otro</option>
                                                </select>
                                            </div>
                                            <div class="col-12">
                                                <label for="motivo" class="form-label">Motivo de la Consulta *</label>
                                                <textarea class="form-control" id="motivo" name="motivo" rows="3" required></textarea>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Paso 2: Selección de Fecha y Hora -->
                                    <div class="col-lg-6">
                                        <h5 class="mb-4">Seleccione Fecha y Hora</h5>
                                        
                                        <!-- Calendario -->
                                        <!-- En la sección de turnos, reemplaza el div del calendario con este código: -->
<div class="mb-4">
    <label class="form-label">Seleccione una fecha *</label>
    <div id="calendar" class="border rounded p-3 bg-white">
        <div class="text-center mb-3">
            <button type="button" id="prevMonth" class="btn btn-sm btn-outline-secondary me-2">
                <i class="fas fa-chevron-left"></i>
            </button>
            <span id="currentMonth" class="fw-bold h6"></span>
            <button type="button" id="nextMonth" class="btn btn-sm btn-outline-secondary ms-2">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>
        <div class="row g-1 mb-2">
            <!-- Días de la semana se cargan aquí -->
        </div>
        <div id="calendarDays" class="row g-1">
            <!-- Los días del mes se cargan via JavaScript -->
        </div>
    </div>
</div>
                             <!-- Leyenda de colores -->
<div class="leyenda-colores mt-3">
    <div class="color-item">
        <div class="color-box color-disponible"></div>
        <span>Disponible</span>
    </div>
    <div class="color-item">
        <div class="color-box color-no-disponible"></div>
        <span>No Disponible</span>
    </div>
    <div class="color-item">
        <div class="color-box color-hoy"></div>
        <span>Hoy</span>
    </div>
    <div class="color-item">
        <div class="color-box color-seleccionado"></div>
        <span>Seleccionado</span>
    </div>
</div>           
                                        <!-- Horarios Disponibles -->
                                        <div class="mb-4">
                                            <label class="form-label">Horarios disponibles *</label>
                                            <div id="timeSlots" class="d-flex flex-wrap">
                                                <div class="text-muted">Seleccione primero una fecha</div>
                                            </div>
                                        </div>
                                        
                                        <!-- Fecha y Hora Seleccionada -->
                                        <div class="alert alert-info" id="selectedDateTime" style="display: none;">
                                            <strong>Turno seleccionado:</strong><br>
                                            <span id="selectedDateText"></span><br>
                                            <span id="selectedTimeText"></span>
                                            <input type="hidden" id="selectedDate" name="fecha">
                                            <input type="hidden" id="selectedTime" name="hora">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row mt-4">
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-gold w-100 btn-lg" id="submitBtn" disabled>
                                            <i class="fas fa-paper-plane me-2"></i>
                                            Confirmar Turno
                                        </button>
                                    </div>
                                    <div class="col-12 text-center mt-3">
                                        <small class="text-muted">
                                            * Campos obligatorios. Recibirá un correo de confirmación con los detalles de su turno.
                                        </small>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contacto Section -->
    <section id="contacto" class="py-5 bg-dark text-white">
        <div class="container">
            <div class="row">
                <div class="col-lg-4">
                    <h3 class="gold-accent mb-4">Estudio Jurídico Andrade & Asociados</h3>
                    <p>Estudio jurídico comprometido con la excelencia y la defensa de sus derechos.</p>
                    <div class="d-flex align-items-center mb-2">
                        <i class="fas fa-map-marker-alt gold-accent me-3"></i>
                        <span>Av. Jujuy 345 depto 6 planta alta, Ciudad de Río Gallegos</span>
                    </div>
                    <div class="d-flex align-items-center mb-2">
                        <i class="fas fa-phone gold-accent me-3"></i>
                        <span>+54 2966 446602</span>
                    </div>
                    <div class="d-flex align-items-center mb-2">
                        <i class="fas fa-envelope gold-accent me-3"></i>
                        <span>doctorenriqueandrade@gmail.com</span>
                    </div>
                </div>
                <div class="col-lg-4">
                    <h5 class="gold-accent mb-4">Horarios de Atención</h5>
                    <div class="mb-2">
                        <strong>Lunes a Viernes:</strong> 8:00 - 13:00 hs
                    </div>

                   
                </div>
                <div class="col-lg-4">
                    <h5 class="gold-accent mb-4">Síganos</h5>
                    <div class="d-flex gap-3">
                        <a href="https://www.facebook.com/profile.php?id=61551253946761&locale=es_LA" target="_blank" class="text-white"><i class="fab fa-facebook fa-2x"></i></a>
                        <a href="https://www.instagram.com/estudio.juridico.andrade/" target="_blank" class="text-white"><i class="fab fa-instagram fa-2x"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-3 border-top border-gold">
        <div class="container text-center">
            <p class="mb-0">
    <i class="fas fa-balance-scale me-2 gold-accent"></i>
    Estudio Jurídico Andrade & Asociados &copy; <span id="current-year"></span> - Todos los derechos reservados
</p>

<script>
    document.getElementById('current-year').textContent = new Date().getFullYear();
</script>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/calendario.js"></script>
    <script>
        // Smooth scroll para navegación
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });
    </script>
</body>
</html>