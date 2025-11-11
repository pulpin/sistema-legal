<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PatagonLex - Sistema Integral de Gestión Legal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1a3a5f;
            --secondary-color: #2c5aa0;
            --accent-color: #e74c3c;
            --gold-color: #d4af37;
            --light-bg: #f8f9fa;
        }
        
        body {
            font-family: 'Montserrat', sans-serif;
            color: #333;
            line-height: 1.6;
        }
        
        h1, h2, h3, h4, h5 {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
        }
        
        .hero-section {
            background: linear-gradient(135deg, #1a3a5f 0%, #2c5aa0 100%);
            color: white;
            padding: 160px 0 100px;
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
            width: 100%;
            height: 100%;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0,0 L100,0 L100,100 Z" fill="rgba(255,255,255,0.05)"/></svg>');
            background-size: cover;
            z-index: 1;
        }
        
        .hero-content {
            position: relative;
            z-index: 2;
        }
        
        /* Logo mejorado */
        .logo-container {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .logo-large {
            height: 80px;
            filter: drop-shadow(0 4px 8px rgba(0,0,0,0.2));
            transition: transform 0.3s ease;
            border-radius: 12px;
        }
        
        .logo-large:hover {
            transform: scale(1.05);
        }
        
        .logo-text {
            margin-left: 15px;
            display: flex;
            flex-direction: column;
        }
        
        .logo-main {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            font-weight: 700;
            line-height: 1;
            color: white;
            letter-spacing: -0.5px;
        }
        
        .logo-subtitle {
            font-size: 0.9rem;
            color: var(--gold-color);
            font-weight: 600;
            letter-spacing: 1px;
            margin-top: 5px;
        }
        
        .feature-icon {
            width: 70px;
            height: 70px;
            background: var(--secondary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        
        .feature-card {
            border: none;
            border-radius: 15px;
            transition: transform 0.3s, box-shadow 0.3s;
            height: 100%;
            overflow: hidden;
            position: relative;
            z-index: 1;
        }
        
        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, var(--secondary-color) 0%, var(--primary-color) 100%);
            opacity: 0;
            transition: opacity 0.3s;
            z-index: -1;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }
        
        .feature-card:hover::before {
            opacity: 0.05;
        }
        
        .feature-card:hover .feature-icon {
            background: var(--primary-color);
            transform: scale(1.1);
        }
        
        .feature-card:hover h4,
        .feature-card:hover p {
            color: white;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--secondary-color) 0%, var(--primary-color) 100%);
            border: none;
            padding: 12px 30px;
            font-weight: 600;
            border-radius: 50px;
            transition: all 0.3s;
            box-shadow: 0 5px 15px rgba(44, 90, 160, 0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(44, 90, 160, 0.4);
        }
        
        .btn-outline-light {
            border-radius: 50px;
            padding: 12px 30px;
            font-weight: 600;
        }
        
        .navbar {
            background: rgba(26, 58, 95, 0.95) !important;
            backdrop-filter: blur(10px);
            padding: 15px 0;
            transition: all 0.3s;
        }
        
        .navbar.scrolled {
            padding: 10px 0;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }
        
        .logo {
            height: 45px;
            transition: all 0.3s;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2));
            border-radius: 8px;
        }
        
        .benefits-section {
            background-color: var(--light-bg);
            position: relative;
            overflow: hidden;
        }
        
        .benefits-section::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(44, 90, 160, 0.1) 0%, rgba(44, 90, 160, 0) 70%);
            border-radius: 50%;
        }
        
        .benefit-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 30px;
        }
        
        .benefit-icon {
            background: var(--secondary-color);
            color: white;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 20px;
            flex-shrink: 0;
        }
        
        .testimonial-card {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            padding: 30px;
            height: 100%;
            border: none;
            transition: transform 0.3s;
        }
        
        .testimonial-card:hover {
            transform: translateY(-5px);
        }
        
        .testimonial-text {
            font-style: italic;
            margin-bottom: 20px;
            position: relative;
        }
        
        .testimonial-text::before {
            content: '"';
            font-size: 60px;
            color: var(--secondary-color);
            opacity: 0.2;
            position: absolute;
            top: -20px;
            left: -10px;
            font-family: Georgia, serif;
        }
        
        .client-info {
            display: flex;
            align-items: center;
        }
        
        .client-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            margin-right: 15px;
            object-fit: cover;
            border: 2px solid var(--secondary-color);
        }
        
        .founder-section {
            background: linear-gradient(135deg, var(--primary-color) 0%, #1a3a5f 100%);
            color: white;
        }
        
        .founder-img {
            width: 200px;
            height: 200px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 20px;
        }
        
        .founder-badge {
            background: var(--gold-color);
            color: var(--primary-color);
            padding: 5px 15px;
            border-radius: 50px;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 15px;
        }
        
        .cta-section {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 80px 0;
            position: relative;
            overflow: hidden;
        }
        
        .cta-section::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 70%);
        }
        
        .footer-links a {
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            margin-right: 20px;
            transition: color 0.3s;
        }
        
        .footer-links a:hover {
            color: white;
        }
        
        .section-title {
            position: relative;
            display: inline-block;
            margin-bottom: 50px;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 0;
            width: 60px;
            height: 3px;
            background: var(--secondary-color);
        }
        
        .text-center .section-title::after {
            left: 50%;
            transform: translateX(-50%);
        }
        
        .tagline {
            color: var(--gold-color);
            font-weight: 600;
            letter-spacing: 1px;
            margin-bottom: 10px;
            text-transform: uppercase;
            font-size: 0.9rem;
        }
        
        .floating-shape {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.05);
            z-index: 1;
        }
        
        .shape-1 {
            width: 300px;
            height: 300px;
            top: -150px;
            right: -150px;
        }
        
        .shape-2 {
            width: 200px;
            height: 200px;
            bottom: -100px;
            left: -100px;
        }
        
        .stats-section {
            background: var(--light-bg);
        }
        
        .stat-item {
            text-align: center;
            padding: 30px 15px;
        }
        
        .stat-number {
            font-size: 3rem;
            font-weight: bold;
            color: var(--secondary-color);
            display: block;
            line-height: 1;
        }
        
        .stat-label {
            color: #6c757d;
            font-weight: 500;
        }
        
        .by-lawyers {
            background: var(--gold-color);
            color: var(--primary-color);
            padding: 5px 15px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 0.8rem;
            display: inline-block;
            margin-bottom: 15px;
            letter-spacing: 1px;
        }
        
        /* Nuevos estilos para mejoras visuales */
        .hero-image-container {
            position: relative;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            transform: perspective(1000px) rotateY(-5deg) rotateX(5deg);
            transition: transform 0.5s ease;
        }
        
        .hero-image-container:hover {
            transform: perspective(1000px) rotateY(0) rotateX(0);
        }
        
        .hero-image {
            width: 100%;
            height: auto;
            display: block;
        }
        
        .feature-section {
            position: relative;
            overflow: hidden;
        }
        
        .floating-elements {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            pointer-events: none;
        }
        
        .floating-element {
            position: absolute;
            border-radius: 50%;
            background: rgba(44, 90, 160, 0.05);
        }
        
        .element-1 {
            width: 100px;
            height: 100px;
            top: 10%;
            left: 5%;
        }
        
        .element-2 {
            width: 150px;
            height: 150px;
            bottom: 15%;
            right: 8%;
        }
        
        .element-3 {
            width: 80px;
            height: 80px;
            top: 50%;
            left: 10%;
        }
        
        /* Mejoras de tipografía */
        .hero-title {
            font-size: 3.5rem;
            line-height: 1.1;
            margin-bottom: 1.5rem;
        }
        
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .logo-main {
                font-size: 2rem;
            }
            
            .logo-container {
                flex-direction: column;
                text-align: center;
            }
            
            .logo-text {
                margin-left: 0;
                margin-top: 15px;
            }
        }
        
        /* Mejoras de espaciado */
        .section-padding {
            padding: 80px 0;
        }
        
        /* Mejoras para el logo en el footer */
        .footer-logo-container {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            justify-content: center;
        }
        
        .footer-logo-text {
            margin-left: 10px;
        }
        
        .footer-logo-main {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: white;
        }
        
        .footer-logo-subtitle {
            font-size: 0.8rem;
            color: var(--gold-color);
            font-weight: 600;
        }
        
        /* Mejoras para el footer */
        .footer-section {
            text-align: center;
        }
        
        .footer-description {
            color: rgba(255, 255, 255, 0.8) !important;
        }
        
        /* Mejoras para la imagen de beneficios */
        .benefits-image {
            width: 100%;
            height: auto;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="#">
                <img src="assets/img/patagonlex.png" alt="PatagonLex" class="logo me-2">
                <span class="fw-bold">PatagonLex</span>
            </a>
            <div class="navbar-nav ms-auto">
                <a href="login.php" class="btn btn-primary">Iniciar Sesión</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="floating-shape shape-1"></div>
        <div class="floating-shape shape-2"></div>
        <div class="container hero-content">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <div class="by-lawyers">DE ABOGADOS PARA ABOGADOS</div>
                    
                    <!-- Logo mejorado con texto -->
                    <div class="logo-container">
                        <img src="assets/img/patagonlex.png" alt="PatagonLex" class="logo-large">
                        <div class="logo-text">
                            <span class="logo-main">PatagonLex</span>
                            <span class="logo-subtitle">SISTEMA LEGAL</span>
                        </div>
                    </div>
                    
                    <h1 class="hero-title fw-bold mb-4">
                        Sistema Integral de Gestión Legal
                    </h1>
                    <p class="lead mb-4">
                        PatagonLex es un sistema integral diseñado para estudios jurídicos, asesorías legales y profesionales del derecho en Argentina.
                    </p>
                    <p class="mb-4">
                        Permite gestionar expedientes, clientes, audiencias, honorarios y documentos digitales desde una única plataforma segura y moderna.
                    </p>
                    <div class="d-flex gap-3 flex-wrap">
                        <a href="login.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-rocket me-2"></i>
                            Comenzar Ahora
                        </a>
                        <a href="#features" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-info-circle me-2"></i>
                            Conocer Más
                        </a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="text-center position-relative">
                        <div class="floating-shape" style="width: 150px; height: 150px; top: 50px; right: 50px; background: rgba(255,255,255,0.1);"></div>
                        <div class="hero-image-container">
                            <img src="https://images.unsplash.com/photo-1589829545856-d10d557cf95f?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80" 
                                 alt="Sistema Legal" class="hero-image">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-5 bg-white feature-section">
        <div class="floating-elements">
            <div class="floating-element element-1"></div>
            <div class="floating-element element-2"></div>
            <div class="floating-element element-3"></div>
        </div>
        <div class="container">
            <div class="text-center mb-5">
                <div class="tagline">Potencia tu práctica legal</div>
                <h2 class="fw-bold section-title">Características Principales</h2>
                <p class="lead text-muted">Todo lo que necesitas para una gestión legal eficiente</p>
            </div>
            
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card feature-card shadow">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon mx-auto">
                                <i class="fas fa-folder text-white fa-2x"></i>
                            </div>
                            <h4 class="fw-bold">Gestión de Expedientes</h4>
                            <p class="text-muted">
                                Organiza expedientes por tipo (civil, penal, familia), con seguimiento completo de movimientos y documentos.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card feature-card shadow">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon mx-auto">
                                <i class="fas fa-users text-white fa-2x"></i>
                            </div>
                            <h4 class="fw-bold">Control de Clientes</h4>
                            <p class="text-muted">
                                Base de datos completa de clientes con historial de casos y información de contacto organizada.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card feature-card shadow">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon mx-auto">
                                <i class="fas fa-calendar-alt text-white fa-2x"></i>
                            </div>
                            <h4 class="fw-bold">Calendario de Audiencias</h4>
                            <p class="text-muted">
                                Sistema de recordatorios para audiencias con notificaciones y alertas automáticas.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card feature-card shadow">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon mx-auto">
                                <i class="fas fa-file-pdf text-white fa-2x"></i>
                            </div>
                            <h4 class="fw-bold">Documentos Digitales</h4>
                            <p class="text-muted">
                                Almacena y organiza documentos, imágenes y enlaces relacionados con cada expediente.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card feature-card shadow">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon mx-auto">
                                <i class="fas fa-money-bill-wave text-white fa-2x"></i>
                            </div>
                            <h4 class="fw-bold">Control de Honorarios</h4>
                            <p class="text-muted">
                                Registro de pagos, honorarios y gastos con reportes financieros detallados.
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card feature-card shadow">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon mx-auto">
                                <i class="fas fa-chart-bar text-white fa-2x"></i>
                            </div>
                            <h4 class="fw-bold">Reportes y Estadísticas</h4>
                            <p class="text-muted">
                                Dashboard interactivo con métricas y reportes para la toma de decisiones.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Benefits Section -->
    <section class="benefits-section py-5 section-padding">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <div class="tagline">Enfoque práctico</div>
                    <h2 class="fw-bold mb-4 section-title">Diseñado para el trabajo jurídico real</h2>
                    <p class="lead mb-5">
                        Con un enfoque práctico, intuitivo y pensado para el trabajo jurídico real, PatagonLex simplifica la administración del estudio, mejora la productividad y asegura un seguimiento completo de cada caso.
                    </p>
                    
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-bolt"></i>
                        </div>
                        <div class="benefit-content">
                            <h4>Implementación Rápida</h4>
                            <p>Comienza a utilizar el sistema en minutos, sin necesidad de capacitaciones extensas.</p>
                        </div>
                    </div>
                    
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div class="benefit-content">
                            <h4>Seguridad Garantizada</h4>
                            <p>Tus datos están protegidos con los más altos estándares de seguridad y respaldos automáticos.</p>
                        </div>
                    </div>
                    
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-headset"></i>
                        </div>
                        <div class="benefit-content">
                            <h4>Soporte Especializado</h4>
                            <p>Equipo de soporte técnico especializado en sistemas legales disponible cuando lo necesites.</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <div class="p-4 position-relative text-center">
                        <div class="floating-shape" style="width: 200px; height: 200px; bottom: 0; right: 0; background: rgba(44, 90, 160, 0.1);"></div>
                        <img src="assets/img/patagonlexpanel.png" 
                             alt="Beneficios PatagonLex" class="benefits-image">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Founder Section -->
    <section class="founder-section py-5 section-padding">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-4 text-center">
                    <img src="https://images.unsplash.com/photo-1560250097-0b93528c311a?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=400&q=80" 
                         alt="Hugo Marsiglia" class="founder-img">
                    <div class="founder-badge">Fundador</div>
                    <h3 class="fw-bold">Hugo Marsiglia</h3>
                </div>
                <div class="col-lg-8">
                    <div class="tagline" style="color: var(--gold-color);">Conoce al creador</div>
                    <h2 class="fw-bold mb-4">Un sistema creado por un abogado para abogados</h2>
                    <p class="lead mb-4">
                        Hugo Marsiglia es Licenciado en Sistemas y Abogado, combinando su expertise tecnológico con su conocimiento profundo de las necesidades del ámbito legal.
                    </p>
                    <p class="mb-4">
                        Esta doble formación le ha permitido desarrollar PatagonLex con una comprensión única de los desafíos que enfrentan los estudios jurídicos día a día, creando una herramienta que realmente responde a las necesidades de la práctica legal moderna.
                    </p>
                    <div class="d-flex flex-wrap gap-3">
                        <div class="bg-white text-dark px-3 py-2 rounded-pill small fw-bold">
                            <i class="fas fa-graduation-cap me-1"></i> Licenciado en Sistemas
                        </div>
                        <div class="bg-white text-dark px-3 py-2 rounded-pill small fw-bold">
                            <i class="fas fa-balance-scale me-1"></i> Abogado
                        </div>
                        <div class="bg-white text-dark px-3 py-2 rounded-pill small fw-bold">
                            <i class="fas fa-laptop-code me-1"></i> Desarrollador
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container text-center position-relative" style="z-index: 2;">
            <h2 class="fw-bold mb-4">¿Listo para transformar la gestión de tu estudio jurídico?</h2>
            <p class="lead mb-5">Comienza hoy mismo con PatagonLex y experimenta la diferencia</p>
            <a href="login.php" class="btn btn-light btn-lg px-5 py-3 fw-bold">
                <i class="fas fa-rocket me-2"></i>
                Comenzar Ahora
            </a>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-6 mb-4 mb-lg-0 footer-section">
                    <div class="footer-logo-container">
                        <img src="assets/img/patagonlex.png" alt="PatagonLex" class="logo me-2">
                        <div class="footer-logo-text">
                            <span class="footer-logo-main">PatagonLex</span>
                            <div class="footer-logo-subtitle">SISTEMA LEGAL</div>
                        </div>
                    </div>
                    <p class="footer-description mb-3">
                        Sistema Integral de Gestión Legal diseñado para estudios jurídicos, asesorías legales y profesionales del derecho en Argentina.
                    </p>
                </div>
                
                <div class="col-lg-6 mb-4 mb-lg-0 footer-section">
                    <h5 class="mb-3">Contacto</h5>
                    <p class="mb-2">
                        <i class="fas fa-envelope me-2"></i>
                        hugoorlan21@gmail.com
                    </p>
                    <p class="mb-2">
                        <i class="fas fa-phone me-2"></i>
                        +54 2966 645889
                    </p>
                    <p>
                        <i class="fas fa-map-marker-alt me-2"></i>
                        Santa Cruz, Argentina
                    </p>
                </div>
            </div>
            <hr class="my-4">
           
            <div class="text-center text-muted">
                <div class="by-lawyers" style="background: rgba(255,255,255,0.2); color: white;"> <span id="current-year"></span> PatagonLex. Todos los derechos reservados.</div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('current-year').textContent = new Date().getFullYear();
    </script>
    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // Smooth scroll para enlaces internos
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>