class CalendarioTurnos {
    constructor() {
        this.currentDate = new Date();
        this.selectedDate = null;
        this.selectedTime = null;
        this.diasDisponibles = new Set();
        this.init();
    }

    init() {
        this.renderCalendar();
        this.setupEventListeners();
        this.cargarDiasDisponiblesMesActual();
    }

    setupEventListeners() {
    document.getElementById('prevMonth').addEventListener('click', () => {
        this.currentDate.setMonth(this.currentDate.getMonth() - 1);
        this.renderCalendar();
        this.cargarDiasDisponiblesMesActual();
    });

    document.getElementById('nextMonth').addEventListener('click', () => {
        this.currentDate.setMonth(this.currentDate.getMonth() + 1);
        this.renderCalendar();
        this.cargarDiasDisponiblesMesActual();
    });

    // Event delegation para los días del calendario
    document.getElementById('calendarDays').addEventListener('click', (e) => {
        const dayElement = e.target.closest('.calendar-day');
        if (dayElement && dayElement.classList.contains('disponible')) {
            this.selectDate(dayElement);
        }
    });
}

    async cargarDiasDisponiblesMesActual() {
        const year = this.currentDate.getFullYear();
        const month = this.currentDate.getMonth() + 1;
        
        console.log(`Cargando disponibilidad para: ${year}-${month}`);
        
        try {
            const response = await fetch(`get_dias_disponibles.php?year=${year}&month=${month}`);
            
            if (response.ok) {
                const dias = await response.json();
                console.log('Días disponibles recibidos:', dias);
                this.diasDisponibles = new Set(dias);
                this.actualizarColoresDias();
            } else {
                console.error('Error en respuesta:', response.status);
            }
        } catch (error) {
            console.error('Error cargando días disponibles:', error);
        }
    }

    actualizarColoresDias() {
        console.log('Actualizando colores. Días disponibles:', this.diasDisponibles);
        
        document.querySelectorAll('.calendar-day:not(.empty-day)').forEach(dayElement => {
            const dateStr = dayElement.getAttribute('data-date');
            const isPast = dayElement.classList.contains('disabled');
            
            // Limpiar clases anteriores
            dayElement.classList.remove('disponible', 'no-disponible');
            
            if (!isPast && this.diasDisponibles.has(dateStr)) {
                dayElement.classList.add('disponible');
                console.log(`Día ${dateStr} marcado como DISPONIBLE`);
            } else if (!isPast) {
                dayElement.classList.add('no-disponible');
                console.log(`Día ${dateStr} marcado como NO DISPONIBLE`);
            }
        });
    }

    renderCalendar() {
        const monthNames = [
            'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
            'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
        ];

        const currentMonth = this.currentDate.getMonth();
        const currentYear = this.currentDate.getFullYear();

        document.getElementById('currentMonth').textContent = 
            `${monthNames[currentMonth]} ${currentYear}`;

        const firstDay = new Date(currentYear, currentMonth, 1);
        const lastDay = new Date(currentYear, currentMonth + 1, 0);
        const daysInMonth = lastDay.getDate();
        const startingDay = firstDay.getDay();

        let calendarHTML = '';
        const weekDays = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
        
        weekDays.forEach(day => {
            calendarHTML += `<div class="col text-center small text-muted fw-bold">${day}</div>`;
        });

        for (let i = 0; i < startingDay; i++) {
            calendarHTML += '<div class="col p-1"><div class="calendar-day empty-day"></div></div>';
        }

        const today = new Date();
        today.setHours(0, 0, 0, 0);

        for (let day = 1; day <= daysInMonth; day++) {
            const date = new Date(currentYear, currentMonth, day);
            const dateStr = date.toISOString().split('T')[0];
            const isToday = date.getTime() === today.getTime();
            const isPast = date < today;
            const dayOfWeek = date.getDay();
            const isWeekend = dayOfWeek === 0 || dayOfWeek === 6;
            const tieneDisponibilidad = this.diasDisponibles.has(dateStr);

            let dayClass = 'calendar-day';
            if (isPast) {
                dayClass += ' disabled';
            } else if (tieneDisponibilidad) {
                dayClass += ' disponible';
            } else {
                dayClass += ' no-disponible';
            }
            
            if (isToday) dayClass += ' today';
            if (isWeekend) dayClass += ' weekend';
            if (this.selectedDate && this.isSameDay(date, this.selectedDate)) {
                dayClass += ' selected';
            }

            // Determinar si el día es clickeable
const isClickable = !isPast && tieneDisponibilidad;
const clickableClass = isClickable ? 'clickable-day' : '';

calendarHTML += `
    <div class="col p-1">
        <div class="${dayClass} ${clickableClass}" 
             data-date="${dateStr}"
             data-day="${dayOfWeek}"
             data-clickable="${isClickable}">
            <div class="day-number">${day}</div>
            ${isToday ? '<div class="today-indicator">Hoy</div>' : ''}
            ${isClickable ? '<div class="clickable-indicator"><i class="fas fa-mouse-pointer"></i></div>' : ''}
        </div>
    </div>
`;
        }

        document.getElementById('calendarDays').innerHTML = calendarHTML;
    }

   selectDate(element) {
    console.log('Click en día:', element);
    console.log('Clases del elemento:', element.classList);
    console.log('Data-date:', element.getAttribute('data-date'));
    
    // Verificar que el elemento sea clickeable
    if (element.classList.contains('no-disponible') || element.classList.contains('disabled')) {
        console.log('Día no disponible o deshabilitado - no se puede seleccionar');
        return;
    }

    // Remover selección anterior
    document.querySelectorAll('.calendar-day.selected').forEach(el => {
        el.classList.remove('selected');
    });

    // Agregar nueva selección
    element.classList.add('selected');
    
    const dateStr = element.getAttribute('data-date');
    this.selectedDate = new Date(dateStr + 'T00:00:00');
    
    console.log('Día seleccionado:', dateStr);
    console.log('Fecha procesada:', this.selectedDate);
    
    this.loadAvailableTimes(dateStr);
    this.updateSelectedDateTime();
}

 async loadAvailableTimes(dateStr) {
    try {
        document.getElementById('timeSlots').innerHTML = 
            '<div class="text-muted"><i class="fas fa-spinner fa-spin me-2"></i>Cargando horarios...</div>';
        
        console.log('Solicitando horarios para:', dateStr);
        
        const response = await fetch(`get_horarios_disponibles.php?fecha=${dateStr}`);
        
        console.log('Respuesta HTTP:', response.status, response.statusText);
        
        if (!response.ok) {
            throw new Error(`Error HTTP: ${response.status}`);
        }
        
        const data = await response.json();
        console.log('Datos recibidos:', data);
        
        // Verificar si hay error
        if (data.error) {
            throw new Error(data.error);
        }
        
        // Verificar si es un array de horarios
        if (Array.isArray(data)) {
            this.renderTimeSlots(data);
        } else {
            throw new Error('Formato de respuesta inválido del servidor');
        }
        
    } catch (error) {
        console.error('Error cargando horarios:', error);
        document.getElementById('timeSlots').innerHTML = 
            `<div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle me-2"></i>
                ${error.message}
            </div>`;
    }
}
    renderTimeSlots(horarios) {
        const timeSlotsContainer = document.getElementById('timeSlots');
        
        if (!horarios || horarios.length === 0) {
            timeSlotsContainer.innerHTML = 
                '<div class="text-muted"><i class="fas fa-calendar-times me-2"></i>No hay horarios disponibles para esta fecha</div>';
            return;
        }

        let timeSlotsHTML = '';
        horarios.forEach(horario => {
            timeSlotsHTML += `
                <div class="time-slot" data-time="${horario}">
                    <i class="fas fa-clock me-2"></i>${horario}
                </div>
            `;
        });

        timeSlotsContainer.innerHTML = timeSlotsHTML;

        timeSlotsContainer.querySelectorAll('.time-slot').forEach(slot => {
            slot.addEventListener('click', () => {
                this.selectTime(slot);
            });
        });
    }

    selectTime(element) {
        document.querySelectorAll('.time-slot.selected').forEach(el => {
            el.classList.remove('selected');
        });

        element.classList.add('selected');
        this.selectedTime = element.getAttribute('data-time');
        
        this.updateSelectedDateTime();
    }

    updateSelectedDateTime() {
        const submitBtn = document.getElementById('submitBtn');
        const selectedDateTime = document.getElementById('selectedDateTime');
        
        if (this.selectedDate && this.selectedTime) {
            const dateText = this.selectedDate.toLocaleDateString('es-ES', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
            
            document.getElementById('selectedDateText').textContent = 
                dateText.charAt(0).toUpperCase() + dateText.slice(1);
            document.getElementById('selectedTimeText').textContent = this.selectedTime;
            
            document.getElementById('selectedDate').value = 
                this.selectedDate.toISOString().split('T')[0];
            document.getElementById('selectedTime').value = this.selectedTime;
            
            selectedDateTime.style.display = 'block';
            submitBtn.disabled = false;
            
            console.log('Turno seleccionado:', this.selectedDate, this.selectedTime);
        } else {
            selectedDateTime.style.display = 'none';
            submitBtn.disabled = true;
        }
    }

    isSameDay(date1, date2) {
        return date1.toDateString() === date2.toDateString();
    }
}

document.addEventListener('DOMContentLoaded', function() {
    window.calendario = new CalendarioTurnos();
});
// Manejar el envío del formulario
// Manejar el envío del formulario - VERSIÓN MEJORADA
document.getElementById('turnoForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const submitBtn = document.querySelector('#submitBtn');
    const originalText = submitBtn.innerHTML;
    
    try {
        // Mostrar loading
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Procesando...';
        submitBtn.disabled = true;
        
        const formData = new FormData(this);
        
        console.log('Enviando datos del formulario...');
        
        const response = await fetch('procesar_turno2.php', {
            method: 'POST',
            body: formData
        });
        
        // Obtener el texto completo de la respuesta primero
        const responseText = await response.text();
        console.log('Respuesta completa:', responseText);
        
        // Intentar parsear como JSON
        let result;
        try {
            result = JSON.parse(responseText);
        } catch (parseError) {
            console.error('Error parseando JSON:', parseError);
            console.error('Texto recibido:', responseText.substring(0, 200));
            
            // Buscar JSON dentro del texto (por si hay output antes)
            const jsonMatch = responseText.match(/\{.*\}/s);
            if (jsonMatch) {
                result = JSON.parse(jsonMatch[0]);
            } else {
                throw new Error('El servidor respondió con un formato inválido');
            }
        }
        
        console.log('Respuesta del servidor:', result);
        
        if (result.success) {
            mostrarMensaje('success', result.message);
            
            // Resetear formulario después de éxito
            setTimeout(() => {
                this.reset();
                document.getElementById('selectedDateTime').style.display = 'none';
                document.querySelectorAll('.calendar-day.selected, .time-slot.selected').forEach(el => {
                    el.classList.remove('selected');
                });
                window.calendario.selectedDate = null;
                window.calendario.selectedTime = null;
                submitBtn.disabled = true;
            }, 2000);
            
        } else {
            throw new Error(result.message);
        }
        
    } catch (error) {
        console.error('Error al procesar turno:', error);
        mostrarMensaje('error', error.message);
    } finally {
        // Restaurar botón después de 2 segundos
        setTimeout(() => {
            submitBtn.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Confirmar Turno';
            submitBtn.disabled = false;
        }, 2000);
    }
});

// Manejar el envío del formulario
document.getElementById('turnoForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const submitBtn = document.querySelector('#submitBtn');
    const originalText = submitBtn.innerHTML;
    
    try {
        // Mostrar loading
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Procesando...';
        submitBtn.disabled = true;
        
        const formData = new FormData(this);
        
        console.log('Enviando datos del formulario...');
        
        const response = await fetch('procesar_turno2.php', {
            method: 'POST',
            body: formData
        });
        
        // Verificar si la respuesta es JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            const text = await response.text();
            console.error('Respuesta no JSON:', text.substring(0, 200));
            throw new Error('Error del servidor: respuesta inesperada');
        }
        
        const result = await response.json();
        console.log('Respuesta del servidor:', result);
        
        if (result.success) {
            mostrarMensaje('success', result.message);
            
            // Resetear formulario después de éxito
            setTimeout(() => {
                this.reset();
                document.getElementById('selectedDateTime').style.display = 'none';
                document.querySelectorAll('.calendar-day.selected, .time-slot.selected').forEach(el => {
                    el.classList.remove('selected');
                });
                window.calendario.selectedDate = null;
                window.calendario.selectedTime = null;
                submitBtn.disabled = true;
            }, 2000);
            
        } else {
            throw new Error(result.message);
        }
        
    } catch (error) {
        console.error('Error al procesar turno:', error);
        mostrarMensaje('error', error.message);
    } finally {
        // Restaurar botón
        submitBtn.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Confirmar Turno';
        submitBtn.disabled = false;
    }
});

// Función para mostrar mensajes CORREGIDA
// Función para mostrar mensajes - VERSIÓN CORREGIDA
function mostrarMensaje(tipo, mensaje) {
    console.log('Mostrando mensaje:', tipo, mensaje);
    
    // Buscar contenedor existente o crear uno nuevo
    let alertContainer = document.getElementById('alertContainer');
    
    if (!alertContainer) {
        alertContainer = document.createElement('div');
        alertContainer.id = 'alertContainer';
        alertContainer.className = 'container mt-3';
        
        // Insertar después del navbar - ESTA ES LA CLAVE
        const turnosSection = document.getElementById('turnos');
        if (turnosSection) {
            turnosSection.insertBefore(alertContainer, turnosSection.firstChild);
        } else {
            // Fallback: insertar al inicio del body
            document.body.insertBefore(alertContainer, document.body.firstChild);
        }
    }
    
    const alertClass = tipo === 'success' ? 'alert-success' : 'alert-danger';
    const icon = tipo === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle';
    
    const alertHTML = `
        <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
            <i class="fas ${icon} me-2"></i>
            ${mensaje}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    alertContainer.innerHTML = alertHTML;
    
    // Hacer scroll suave hasta el mensaje
    alertContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });
    
    // Auto-ocultar después de 8 segundos para éxito (más tiempo para que el usuario lo vea)
    if (tipo === 'success') {
        setTimeout(() => {
            const alert = alertContainer.querySelector('.alert');
            if (alert) {
                alert.remove();
            }
        }, 8000);
    }
}