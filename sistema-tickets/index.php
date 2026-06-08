<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
include 'config/database.php';

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_role = $_SESSION['user_role'];

// Obtener estadísticas
if($user_role == 'admin') {
    $stats_sql = "SELECT 
        SUM(CASE WHEN estado = 'abierto' THEN 1 ELSE 0 END) as abiertos,
        SUM(CASE WHEN estado = 'proceso' THEN 1 ELSE 0 END) as procesos,
        SUM(CASE WHEN estado = 'cerrado' THEN 1 ELSE 0 END) as cerrados,
        COUNT(*) as total
    FROM tickets";
    $stats_result = $conn->query($stats_sql);
    $stats = $stats_result->fetch_assoc();
} else {
    $stats_sql = "SELECT 
        SUM(CASE WHEN estado = 'abierto' THEN 1 ELSE 0 END) as abiertos,
        SUM(CASE WHEN estado = 'proceso' THEN 1 ELSE 0 END) as procesos,
        SUM(CASE WHEN estado = 'cerrado' THEN 1 ELSE 0 END) as cerrados,
        COUNT(*) as total
    FROM tickets WHERE usuario_id = ? OR asignado_a = ?";
    $stmt = $conn->prepare($stats_sql);
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $stats = $stmt->get_result()->fetch_assoc();
}

// Obtener tickets
if($user_role == 'admin') {
    $tickets_sql = "SELECT t.*, u.nombre as usuario_nombre, a.nombre as asignado_nombre 
                    FROM tickets t 
                    LEFT JOIN usuarios u ON t.usuario_id = u.id 
                    LEFT JOIN usuarios a ON t.asignado_a = a.id 
                    ORDER BY t.creado_en DESC";
    $tickets_result = $conn->query($tickets_sql);
} else {
    $tickets_sql = "SELECT t.*, u.nombre as usuario_nombre, a.nombre as asignado_nombre 
                    FROM tickets t 
                    LEFT JOIN usuarios u ON t.usuario_id = u.id 
                    LEFT JOIN usuarios a ON t.asignado_a = a.id 
                    WHERE t.usuario_id = ? OR t.asignado_a = ? 
                    ORDER BY t.creado_en DESC";
    $stmt = $conn->prepare($tickets_sql);
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $tickets_result = $stmt->get_result();
}

// Obtener usuarios de soporte para asignar
$support_users = [];
if($user_role == 'admin') {
    $support_sql = "SELECT id, nombre FROM usuarios WHERE rol = 'support'";
    $support_result = $conn->query($support_sql);
    while($row = $support_result->fetch_assoc()) {
        $support_users[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Tickets de Soporte</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/responsive.css">
</head>
<body>
<div class="container">
    <div class="header">
        <h1>🎫 Sistema de Tickets de Soporte Técnico</h1>
        <div class="user-info">
            <span><?php echo htmlspecialchars($user_name); ?> (<?php echo $user_role; ?>)</span>
            <a href="logout.php" class="btn-danger" style="text-decoration: none; padding: 8px 18px;">Cerrar Sesión</a>
        </div>
    </div>

    <div class="stats">
        <div class="stat-card"><h4>📋 Tickets Abiertos</h4><div class="stat-number"><?php echo $stats['abiertos'] ?? 0; ?></div></div>
        <div class="stat-card"><h4>⚙️ En Proceso</h4><div class="stat-number"><?php echo $stats['procesos'] ?? 0; ?></div></div>
        <div class="stat-card"><h4>✅ Cerrados</h4><div class="stat-number"><?php echo $stats['cerrados'] ?? 0; ?></div></div>
        <div class="stat-card"><h4>📊 Total Tickets</h4><div class="stat-number"><?php echo $stats['total'] ?? 0; ?></div></div>
    </div>

    <div class="main-grid">
        <div>
            <div class="card">
                <h2>📝 Crear Nuevo Ticket</h2>
                <form method="POST" action="crear_ticket.php">
                    <div class="form-group">
                        <label>Título del problema</label>
                        <input type="text" name="titulo" required placeholder="Ej: Error al iniciar sesión">
                    </div>
                    <div class="form-group">
                        <label>Descripción detallada</label>
                        <textarea name="descripcion" required placeholder="Describe el problema con detalles..."></textarea>
                    </div>
                    <div class="form-group">
                        <label>Prioridad</label>
                        <select name="prioridad">
                            <option value="baja">Baja</option>
                            <option value="media" selected>Media</option>
                            <option value="alta">Alta</option>
                            <option value="critica">Crítica</option>
                        </select>
                    </div>
                    <button type="submit">✅ Crear Ticket</button>
                </form>
            </div>

            <?php if($user_role == 'admin'): ?>
            <div class="card">
                <h2>👥 Panel de Administración</h2>
                <form method="POST" action="asignar_ticket.php">
                    <div class="form-group">
                        <label>Asignar Ticket a Soporte</label>
                        <select name="ticket_id" required>
                            <option value="">-- Seleccionar ticket --</option>
                            <?php
                            $sin_asignar = $conn->query("SELECT id, titulo FROM tickets WHERE asignado_a IS NULL AND estado != 'cerrado'");
                            while($t = $sin_asignar->fetch_assoc()):
                            ?>
                            <option value="<?php echo $t['id']; ?>">#<?php echo $t['id']; ?> - <?php echo htmlspecialchars($t['titulo']); ?></option>
                            <?php endwhile; ?>
                        </select>
                        <select name="soporte_id" required style="margin-top: 8px;">
                            <option value="">-- Seleccionar técnico --</option>
                            <?php foreach($support_users as $s): ?>
                            <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['nombre']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit">📌 Asignar Ticket</button>
                </form>
                <hr>
                <div id="adminSummary">
                    <p>📌 Total tickets: <?php echo $stats['total'] ?? 0; ?></p>
                    <p>🟡 Tickets abiertos: <?php echo $stats['abiertos'] ?? 0; ?></p>
                    <p>⚙️ Sin asignar: <?php echo $conn->query("SELECT COUNT(*) as total FROM tickets WHERE asignado_a IS NULL AND estado != 'cerrado'")->fetch_assoc()['total']; ?></p>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>📋 Historial de Tickets</h2>
            <div class="filters">
                <input type="text" id="searchTicket" placeholder="Buscar ticket...">
                <select id="filterStatus">
                    <option value="todos">Todos</option>
                    <option value="abierto">Abiertos</option>
                    <option value="proceso">En Proceso</option>
                    <option value="cerrado">Cerrados</option>
                </select>
            </div>
            <div id="ticketsList" class="ticket-list">
                <?php while($ticket = $tickets_result->fetch_assoc()): ?>
                <div class="ticket-item" onclick="verTicket(<?php echo $ticket['id']; ?>)">
                    <div class="ticket-header">
                        <span class="ticket-title"><?php echo htmlspecialchars($ticket['titulo']); ?></span>
                        <div style="display: flex; gap: 8px;">
                            <span class="badge badge-<?php echo $ticket['prioridad']; ?>"><?php echo ucfirst($ticket['prioridad']); ?></span>
                            <span class="badge badge-<?php echo $ticket['estado']; ?>"><?php echo ucfirst($ticket['estado']); ?></span>
                        </div>
                    </div>
                    <div class="ticket-meta">
                        <span>👤 <?php echo htmlspecialchars($ticket['usuario_nombre']); ?></span>
                        <span>📅 <?php echo date('d/m/Y', strtotime($ticket['creado_en'])); ?></span>
                        <span>🔧 <?php echo $ticket['asignado_nombre'] ?: 'Sin asignar'; ?></span>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal -->
<div id="ticketModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalTicketTitle">Ticket</h2>
            <span class="close" onclick="cerrarModal()">&times;</span>
        </div>
        <div id="modalBody"></div>
        <div class="form-group">
            <label>💬 Tu Respuesta</label>
            <textarea id="responseMessage" rows="3" placeholder="Escribe tu respuesta..."></textarea>
            <button onclick="enviarRespuesta()">📤 Enviar Respuesta</button>
        </div>
    </div>
</div>

<script>
function verTicket(id) {
    fetch('ver_ticket.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            document.getElementById('modalTicketTitle').innerHTML = `Ticket #${data.id}: ${data.titulo}`;
            let respuestasHtml = '<div class="responses-area"><strong>📝 Historial de conversación:</strong><br><br>';
            data.respuestas.forEach(r => {
                respuestasHtml += `
                    <div class="response">
                        <div class="response-author">${r.autor}</div>
                        <div class="response-date">${r.fecha}</div>
                        <div>${r.mensaje}</div>
                    </div>
                `;
            });
            respuestasHtml += '</div>';
            
            const puedeCambiar = <?php echo $user_role == 'admin' || $user_role == 'support' ? 'true' : 'false'; ?>;
            let statusHtml = '';
            if(puedeCambiar) {
                statusHtml = `
                    <div class="form-group">
                        <label>📌 Cambiar estado:</label>
                        <select id="nuevoEstado">
                            <option value="abierto" ${data.estado == 'abierto' ? 'selected' : ''}>Abierto</option>
                            <option value="proceso" ${data.estado == 'proceso' ? 'selected' : ''}>En Proceso</option>
                            <option value="cerrado" ${data.estado == 'cerrado' ? 'selected' : ''}>Cerrado</option>
                        </select>
                        <button onclick="cambiarEstado(${data.id})">Actualizar Estado</button>
                    </div>
                `;
            }
            
            document.getElementById('modalBody').innerHTML = `
                <div class="ticket-detail">
                    <p><strong>📋 Descripción:</strong></p>
                    <p>${data.descripcion}</p>
                    <hr>
                    <p><strong>👤 Creado por:</strong> ${data.usuario_nombre}</p>
                    <p><strong>📅 Fecha:</strong> ${data.fecha}</p>
                    <p><strong>🔧 Asignado a:</strong> ${data.asignado_nombre || 'Sin asignar'}</p>
                    ${statusHtml}
                    <hr>
                    ${respuestasHtml}
                </div>
            `;
            document.getElementById('ticketModal').style.display = 'block';
            window.currentTicketId = data.id;
        });
}

function enviarRespuesta() {
    const mensaje = document.getElementById('responseMessage').value;
    if(!mensaje.trim()) {
        alert('Escribe un mensaje');
        return;
    }
    fetch('responder_ticket.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `ticket_id=${window.currentTicketId}&mensaje=${encodeURIComponent(mensaje)}`
    }).then(() => {
        location.reload();
    });
}

function cambiarEstado(id) {
    const nuevoEstado = document.getElementById('nuevoEstado').value;
    fetch('cambiar_estado.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `ticket_id=${id}&estado=${nuevoEstado}`
    }).then(() => {
        location.reload();
    });
}

function cerrarModal() {
    document.getElementById('ticketModal').style.display = 'none';
}

document.getElementById('searchTicket')?.addEventListener('input', function() {
    const search = this.value.toLowerCase();
    document.querySelectorAll('.ticket-item').forEach(item => {
        const title = item.querySelector('.ticket-title').innerText.toLowerCase();
        item.style.display = title.includes(search) ? '' : 'none';
    });
});

document.getElementById('filterStatus')?.addEventListener('change', function() {
    const status = this.value;
    document.querySelectorAll('.ticket-item').forEach(item => {
        const badge = item.querySelector('.badge:last-child').innerText.toLowerCase();
        if(status === 'todos' || badge === status) {
            item.style.display = '';
        } else {
            item.style.display = 'none';
        }
    });
});
</script>
</body>
</html>