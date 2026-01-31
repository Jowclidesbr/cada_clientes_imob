<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

// Conexão com banco
$db = Database::getInstance()->getConnection();

// Ação padrão
$acao = $_GET['acao'] ?? 'dashboard';
$id = $_GET['id'] ?? null;

// Processar ações POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAcao = $_POST['acao'] ?? '';
    
    try {
        if ($postAcao === 'salvar') {
            $id = $_POST['id'] ?? null;
            $tipo = $_POST['tipo'];
            $titulo = $_POST['titulo'];
            $descricao = $_POST['descricao'] ?? '';
            $data_hora_input = trim($_POST['data_hora']);
            
            // Converter data para formato MySQL (Y-m-d H:i:s)
            $data_hora = null;
            
            // Tentar diferentes formatos
            if (strpos($data_hora_input, 'T') !== false) {
                // Formato datetime-local HTML5: 2026-01-31T14:30
                $data_hora = str_replace('T', ' ', $data_hora_input);
                if (strlen($data_hora) == 16) { // Sem segundos
                    $data_hora .= ':00';
                }
            } elseif (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})\s+(\d{2}):(\d{2})/', $data_hora_input, $matches)) {
                // Formato brasileiro com hora: 20/06/2026 14:30
                $data_hora = sprintf('%s-%s-%s %s:%s:00', $matches[3], $matches[2], $matches[1], $matches[4], $matches[5]);
            } elseif (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $data_hora_input, $matches)) {
                // Formato brasileiro sem hora: 20/06/2026
                $data_hora = sprintf('%s-%s-%s 00:00:00', $matches[3], $matches[2], $matches[1]);
            } elseif (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $data_hora_input, $matches)) {
                // Formato ISO sem hora: 2026-01-31
                $data_hora = $data_hora_input . ' 00:00:00';
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}/', $data_hora_input)) {
                // Formato MySQL: 2026-01-31 14:30 ou 2026-01-31 14:30:00
                $data_hora = $data_hora_input;
                if (strlen($data_hora) == 16) {
                    $data_hora .= ':00';
                }
            } else {
                // Tentar criar objeto DateTime como último recurso
                $data_obj = date_create($data_hora_input);
                if ($data_obj) {
                    $data_hora = $data_obj->format('Y-m-d H:i:s');
                }
            }
            
            if (!$data_hora) {
                throw new Exception('Formato de data inválido. Recebido: ' . $data_hora_input . '. Use: dd/mm/aaaa ou dd/mm/aaaa HH:mm');
            }
            
            $duracao_minutos = $_POST['duracao_minutos'] ?? 60;
            $cliente_id = !empty($_POST['cliente_id']) ? $_POST['cliente_id'] : null;
            $propriedade_id = !empty($_POST['propriedade_id']) ? $_POST['propriedade_id'] : null;
            $cliente_nome = $_POST['cliente_nome'] ?? '';
            $cliente_telefone = $_POST['cliente_telefone'] ?? '';
            $cliente_email = $_POST['cliente_email'] ?? '';
            $endereco_visita = $_POST['endereco_visita'] ?? '';
            $observacoes = $_POST['observacoes'] ?? '';
            
            if ($id) {
                // Atualizar
                $stmt = $db->prepare("UPDATE agendamentos SET tipo=?, titulo=?, descricao=?, data_hora=?, duracao_minutos=?, cliente_id=?, propriedade_id=?, cliente_nome=?, cliente_telefone=?, cliente_email=?, endereco_visita=?, observacoes=? WHERE id=?");
                $stmt->execute([$tipo, $titulo, $descricao, $data_hora, $duracao_minutos, $cliente_id, $propriedade_id, $cliente_nome, $cliente_telefone, $cliente_email, $endereco_visita, $observacoes, $id]);
                $_SESSION['mensagem'] = ['tipo' => 'success', 'texto' => 'Agendamento atualizado com sucesso!'];
            } else {
                // Inserir
                $stmt = $db->prepare("INSERT INTO agendamentos (tipo, titulo, descricao, data_hora, duracao_minutos, cliente_id, propriedade_id, usuario_id, cliente_nome, cliente_telefone, cliente_email, endereco_visita, observacoes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$tipo, $titulo, $descricao, $data_hora, $duracao_minutos, $cliente_id, $propriedade_id, $_SESSION['usuario_id'], $cliente_nome, $cliente_telefone, $cliente_email, $endereco_visita, $observacoes]);
                $_SESSION['mensagem'] = ['tipo' => 'success', 'texto' => 'Agendamento criado com sucesso!'];
            }
            
            header('Location: agendamentos.php?acao=listar');
            exit;
            
        } elseif ($postAcao === 'excluir') {
            $id = $_POST['id'];
            $stmt = $db->prepare("DELETE FROM agendamentos WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['mensagem'] = ['tipo' => 'success', 'texto' => 'Agendamento excluído com sucesso!'];
            header('Location: agendamentos.php?acao=listar');
            exit;
            
        } elseif ($postAcao === 'confirmar') {
            $id = $_POST['id'];
            $stmt = $db->prepare("UPDATE agendamentos SET status='confirmado', confirmado_em=NOW(), confirmado_por=? WHERE id=?");
            $stmt->execute([$_SESSION['usuario_id'], $id]);
            echo json_encode(['success' => true, 'message' => 'Agendamento confirmado!']);
            exit;
            
        } elseif ($postAcao === 'atualizar_status') {
            $id = $_POST['id'];
            $status = $_POST['status'];
            $stmt = $db->prepare("UPDATE agendamentos SET status=? WHERE id=?");
            $stmt->execute([$status, $id]);
            echo json_encode(['success' => true, 'message' => 'Status atualizado!']);
            exit;
        }
        
    } catch (Exception $e) {
        $_SESSION['mensagem'] = ['tipo' => 'error', 'texto' => 'Erro: ' . $e->getMessage()];
        header('Location: agendamentos.php');
        exit;
    }
}

// Buscar dados para edição
$agendamento = null;
if ($acao === 'editar' && $id) {
    $stmt = $db->prepare("SELECT * FROM agendamentos WHERE id = ?");
    $stmt->execute([$id]);
    $agendamento = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Buscar agendamentos para listagem
$agendamentos = [];
if ($acao === 'listar') {
    $stmt = $db->query("
        SELECT a.*, 
               c.nome as cliente_nome_bd,
               p.endereco as propriedade_endereco,
               u.nome as corretor_nome
        FROM agendamentos a
        LEFT JOIN clientes c ON a.cliente_id = c.id
        LEFT JOIN propriedades p ON a.propriedade_id = p.id
        LEFT JOIN usuarios u ON a.usuario_id = u.id
        ORDER BY a.data_hora DESC
    ");
    $agendamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Buscar agendamentos para o dashboard/calendário
$agendamentos_calendario = [];
if ($acao === 'dashboard') {
    $stmt = $db->query("
        SELECT a.*, 
               c.nome as cliente_nome_bd,
               p.endereco as propriedade_endereco,
               u.nome as corretor_nome
        FROM agendamentos a
        LEFT JOIN clientes c ON a.cliente_id = c.id
        LEFT JOIN propriedades p ON a.propriedade_id = p.id
        LEFT JOIN usuarios u ON a.usuario_id = u.id
        WHERE a.data_hora >= CURDATE() - INTERVAL 30 DAY
        ORDER BY a.data_hora ASC
    ");
    $agendamentos_calendario = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Buscar agendamentos de hoje que ainda não foram confirmados
    $stmt = $db->query("
        SELECT COUNT(*) as total
        FROM agendamentos
        WHERE DATE(data_hora) = CURDATE()
        AND status IN ('agendado')
    ");
    $alertas_hoje = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
}

// Buscar clientes e propriedades para os selects
$clientes = [];
$propriedades = [];
if ($acao === 'novo' || $acao === 'editar') {
    $stmt = $db->query("SELECT id, nome, telefone, email FROM clientes ORDER BY nome");
    $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $db->query("SELECT id, endereco, tipo FROM propriedades ORDER BY endereco");
    $propriedades = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <?php if (isset($_SESSION['mensagem'])): ?>
        <div class="alert alert-<?php echo $_SESSION['mensagem']['tipo']; ?> alert-dismissible fade show">
            <?php echo $_SESSION['mensagem']['texto']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['mensagem']); ?>
    <?php endif; ?>

    <?php if ($acao === 'dashboard'): ?>
        <!-- DASHBOARD COM CALENDÁRIO -->
        <div class="page-header">
            <h1><i class="fas fa-calendar-alt"></i> Agenda de Compromissos</h1>
            <div>
                <a href="?acao=listar" class="btn btn-outline-primary me-2">
                    <i class="fas fa-list"></i> Ver Lista
                </a>
                <a href="?acao=novo" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Novo Agendamento
                </a>
            </div>
        </div>

        <?php if ($alertas_hoje > 0): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>Atenção!</strong> Você tem <?php echo $alertas_hoje; ?> compromisso(s) para hoje aguardando confirmação.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <div id="calendar"></div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4">
                <div class="card mb-3">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-clock"></i> Compromissos de Hoje</h5>
                    </div>
                    <div class="card-body" id="compromissos-hoje">
                        <?php
                        $hoje = array_filter($agendamentos_calendario, function($a) {
                            return date('Y-m-d', strtotime($a['data_hora'])) === date('Y-m-d');
                        });
                        
                        if (empty($hoje)):
                        ?>
                            <p class="text-muted">Nenhum compromisso para hoje.</p>
                        <?php else: ?>
                            <?php foreach ($hoje as $ag): ?>
                                <div class="compromisso-item mb-3 p-3 border rounded <?php echo $ag['status'] === 'confirmado' ? 'bg-light' : ''; ?>">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($ag['titulo']); ?></h6>
                                            <small class="text-muted">
                                                <i class="fas fa-clock"></i> <?php echo date('H:i', strtotime($ag['data_hora'])); ?>
                                                - <?php echo $ag['duracao_minutos']; ?> min
                                            </small>
                                            <br>
                                            <small>
                                                <?php
                                                $tipo_labels = [
                                                    'visita_propriedade' => '<i class="fas fa-home"></i> Visita em Propriedade',
                                                    'visita_loja' => '<i class="fas fa-store"></i> Visita na Loja',
                                                    'visita_imovel_proprietario' => '<i class="fas fa-handshake"></i> Visita Proprietário'
                                                ];
                                                echo $tipo_labels[$ag['tipo']] ?? $ag['tipo'];
                                                ?>
                                            </small>
                                        </div>
                                        <?php if ($ag['status'] !== 'confirmado'): ?>
                                            <button class="btn btn-sm btn-success confirmar-btn" data-id="<?php echo $ag['id']; ?>">
                                                <i class="fas fa-check"></i> Confirmar
                                            </button>
                                        <?php else: ?>
                                            <span class="badge bg-success">Confirmado</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-pie"></i> Estatísticas</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $stats = [
                            'total' => count($agendamentos_calendario),
                            'agendado' => count(array_filter($agendamentos_calendario, fn($a) => $a['status'] === 'agendado')),
                            'confirmado' => count(array_filter($agendamentos_calendario, fn($a) => $a['status'] === 'confirmado')),
                            'realizado' => count(array_filter($agendamentos_calendario, fn($a) => $a['status'] === 'realizado')),
                        ];
                        ?>
                        <div class="mb-2">
                            <small class="text-muted">Total (30 dias)</small>
                            <h4 class="mb-0"><?php echo $stats['total']; ?></h4>
                        </div>
                        <hr>
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="text-warning">
                                    <i class="fas fa-clock fa-2x"></i>
                                    <p class="mb-0 mt-1"><?php echo $stats['agendado']; ?></p>
                                    <small>Agendados</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="text-success">
                                    <i class="fas fa-check-circle fa-2x"></i>
                                    <p class="mb-0 mt-1"><?php echo $stats['confirmado']; ?></p>
                                    <small>Confirmados</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="text-primary">
                                    <i class="fas fa-flag-checkered fa-2x"></i>
                                    <p class="mb-0 mt-1"><?php echo $stats['realizado']; ?></p>
                                    <small>Realizados</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Scripts do FullCalendar -->
        <link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css' rel='stylesheet' />
        <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>
        <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/locales/pt-br.global.min.js'></script>
        
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const calendarEl = document.getElementById('calendar');
            
            const events = <?php echo json_encode(array_map(function($ag) {
                $cores = [
                    'visita_propriedade' => '#007bff',
                    'visita_loja' => '#28a745',
                    'visita_imovel_proprietario' => '#ffc107'
                ];
                
                $borderColor = [
                    'agendado' => '#6c757d',
                    'confirmado' => '#28a745',
                    'realizado' => '#007bff',
                    'cancelado' => '#dc3545'
                ];
                
                return [
                    'id' => $ag['id'],
                    'title' => $ag['titulo'],
                    'start' => $ag['data_hora'],
                    'end' => date('Y-m-d H:i:s', strtotime($ag['data_hora'] . ' +' . $ag['duracao_minutos'] . ' minutes')),
                    'backgroundColor' => $cores[$ag['tipo']] ?? '#6c757d',
                    'borderColor' => $borderColor[$ag['status']] ?? '#6c757d',
                    'extendedProps' => [
                        'tipo' => $ag['tipo'],
                        'status' => $ag['status'],
                        'descricao' => $ag['descricao'],
                        'cliente' => $ag['cliente_nome'] ?: $ag['cliente_nome_bd'],
                        'corretor' => $ag['corretor_nome']
                    ]
                ];
            }, $agendamentos_calendario)); ?>;
            
            const calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                locale: 'pt-br',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
                },
                buttonText: {
                    today: 'Hoje',
                    month: 'Mês',
                    week: 'Semana',
                    day: 'Dia',
                    list: 'Lista'
                },
                events: events,
                eventClick: function(info) {
                    const event = info.event;
                    const props = event.extendedProps;
                    
                    const tipoLabels = {
                        'visita_propriedade': 'Visita em Propriedade',
                        'visita_loja': 'Visita na Loja',
                        'visita_imovel_proprietario': 'Visita Proprietário'
                    };
                    
                    const statusLabels = {
                        'agendado': '<span class="badge bg-warning">Agendado</span>',
                        'confirmado': '<span class="badge bg-success">Confirmado</span>',
                        'realizado': '<span class="badge bg-primary">Realizado</span>',
                        'cancelado': '<span class="badge bg-danger">Cancelado</span>'
                    };
                    
                    Swal.fire({
                        title: event.title,
                        html: `
                            <div class="text-start">
                                <p><strong>Tipo:</strong> ${tipoLabels[props.tipo]}</p>
                                <p><strong>Status:</strong> ${statusLabels[props.status]}</p>
                                <p><strong>Data/Hora:</strong> ${event.start.toLocaleString('pt-BR')}</p>
                                ${props.cliente ? `<p><strong>Cliente:</strong> ${props.cliente}</p>` : ''}
                                ${props.corretor ? `<p><strong>Corretor:</strong> ${props.corretor}</p>` : ''}
                                ${props.descricao ? `<p><strong>Descrição:</strong> ${props.descricao}</p>` : ''}
                            </div>
                        `,
                        showCancelButton: true,
                        confirmButtonText: '<i class="fas fa-edit"></i> Editar',
                        cancelButtonText: 'Fechar',
                        showDenyButton: props.status === 'agendado',
                        denyButtonText: '<i class="fas fa-check"></i> Confirmar'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = '?acao=editar&id=' + event.id;
                        } else if (result.isDenied) {
                            confirmarAgendamento(event.id);
                        }
                    });
                },
                height: 'auto'
            });
            
            calendar.render();
            
            // Botões de confirmação rápida
            document.querySelectorAll('.confirmar-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    confirmarAgendamento(this.dataset.id);
                });
            });
        });
        
        function confirmarAgendamento(id) {
            fetch('agendamentos.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'acao=confirmar&id=' + id
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showSuccess(data.message);
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showError('Erro ao confirmar agendamento');
                }
            });
        }
        </script>

    <?php elseif ($acao === 'listar'): ?>
        <!-- LISTAGEM -->
        <div class="page-header">
            <h1><i class="fas fa-list"></i> Lista de Agendamentos</h1>
            <div>
                <a href="?acao=dashboard" class="btn btn-outline-primary me-2">
                    <i class="fas fa-calendar-alt"></i> Ver Calendário
                </a>
                <a href="?acao=novo" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Novo Agendamento
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Data/Hora</th>
                                <th>Tipo</th>
                                <th>Título</th>
                                <th>Cliente</th>
                                <th>Corretor</th>
                                <th>Status</th>
                                <th width="150">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($agendamentos)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted">Nenhum agendamento encontrado.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($agendamentos as $ag): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y H:i', strtotime($ag['data_hora'])); ?></td>
                                        <td>
                                            <?php
                                            $tipo_icons = [
                                                'visita_propriedade' => '<i class="fas fa-home text-primary"></i>',
                                                'visita_loja' => '<i class="fas fa-store text-success"></i>',
                                                'visita_imovel_proprietario' => '<i class="fas fa-handshake text-warning"></i>'
                                            ];
                                            echo $tipo_icons[$ag['tipo']] ?? '';
                                            ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($ag['titulo']); ?></td>
                                        <td><?php echo htmlspecialchars($ag['cliente_nome'] ?: $ag['cliente_nome_bd'] ?: '-'); ?></td>
                                        <td><?php echo htmlspecialchars($ag['corretor_nome']); ?></td>
                                        <td>
                                            <?php
                                            $status_badges = [
                                                'agendado' => '<span class="badge bg-warning">Agendado</span>',
                                                'confirmado' => '<span class="badge bg-success">Confirmado</span>',
                                                'realizado' => '<span class="badge bg-primary">Realizado</span>',
                                                'cancelado' => '<span class="badge bg-danger">Cancelado</span>'
                                            ];
                                            echo $status_badges[$ag['status']] ?? $ag['status'];
                                            ?>
                                        </td>
                                        <td class="actions">
                                            <a href="?acao=editar&id=<?php echo $ag['id']; ?>" class="btn btn-sm btn-info" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="POST" style="display: inline;" class="delete-form" data-confirm-message="Tem certeza que deseja excluir este agendamento?">
                                                <input type="hidden" name="acao" value="excluir">
                                                <input type="hidden" name="id" value="<?php echo $ag['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger" title="Excluir">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <?php elseif ($acao === 'novo' || $acao === 'editar'): ?>
        <!-- FORMULÁRIO -->
        <style>
        .form-section-card {
            border: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 24px;
        }
        .form-section-card .card-header {
            padding: 16px 20px;
            border-bottom: 2px solid rgba(255,255,255,0.1);
        }
        .form-section-card .card-header h5 {
            font-weight: 600;
            font-size: 1.1rem;
        }
        .form-section-card .card-body {
            padding: 24px;
        }
        .form-label-custom {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
            font-size: 0.95rem;
        }
        .form-label-custom i {
            color: #3498db;
            margin-right: 6px;
        }
        .form-control, .form-select {
            border: 2px solid #e0e6ed;
            border-radius: 8px;
            padding: 12px 16px;
            transition: all 0.3s ease;
        }
        .form-control:focus, .form-select:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.15);
        }
        .info-badge-container {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 12px;
        }
        .info-badge-container small {
            color: #6c757d;
            font-weight: 500;
            display: block;
            margin-bottom: 4px;
        }
        .status-badge-large {
            padding: 8px 16px;
            font-size: 1rem;
            border-radius: 6px;
        }
        .action-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 12px;
            color: white;
        }
        .tips-list {
            list-style: none;
            padding: 0;
        }
        .tips-list li {
            padding: 8px 0;
            padding-left: 24px;
            position: relative;
        }
        .tips-list li:before {
            content: "✓";
            position: absolute;
            left: 0;
            color: #28a745;
            font-weight: bold;
        }
        .btn-save-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 14px 32px;
            font-weight: 600;
            letter-spacing: 0.5px;
            transition: transform 0.2s;
        }
        .btn-save-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
        </style>
        
        <div class="page-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 24px; border-radius: 12px; margin-bottom: 24px;">
            <h1 style="margin: 0;">
                <?php echo $acao === 'novo' ? '<i class="fas fa-plus-circle"></i> Novo' : '<i class="fas fa-edit"></i> Editar'; ?> Agendamento
                <?php if ($agendamento && isset($agendamento['status'])): ?>
                    <?php
                    $status_badges = [
                        'agendado' => '<span class="badge bg-warning text-dark ms-2" style="padding: 8px 16px; font-size: 0.9rem;"><i class="fas fa-clock"></i> Agendado</span>',
                        'confirmado' => '<span class="badge bg-success ms-2" style="padding: 8px 16px; font-size: 0.9rem;"><i class="fas fa-check-circle"></i> Confirmado</span>',
                        'realizado' => '<span class="badge bg-primary ms-2" style="padding: 8px 16px; font-size: 0.9rem;"><i class="fas fa-flag-checkered"></i> Realizado</span>',
                        'cancelado' => '<span class="badge bg-danger ms-2" style="padding: 8px 16px; font-size: 0.9rem;"><i class="fas fa-times-circle"></i> Cancelado</span>'
                    ];
                    echo $status_badges[$agendamento['status']] ?? '';
                    ?>
                <?php endif; ?>
            </h1>
            <div style="margin-top: 12px;">
                <a href="?acao=dashboard" class="btn btn-light me-2" style="font-weight: 500;">
                    <i class="fas fa-calendar-alt"></i> Ver Calendário
                </a>
                <a href="?acao=listar" class="btn btn-outline-light" style="font-weight: 500;">
                    <i class="fas fa-list"></i> Ver Lista
                </a>
            </div>
        </div>

        <form method="POST" id="formAgendamento">
            <input type="hidden" name="acao" value="salvar">
            <?php if ($agendamento): ?>
                <input type="hidden" name="id" value="<?php echo $agendamento['id']; ?>">
            <?php endif; ?>

            <div class="row">
                <!-- Coluna Principal -->
                <div class="col-lg-8">
                    <!-- Card: Dados do Compromisso -->
                    <div class="card form-section-card">
                        <div class="card-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                            <h5 class="mb-0"><i class="fas fa-calendar-check"></i> Dados do Compromisso</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label class="form-label form-label-custom">
                                        <i class="fas fa-tag"></i> Tipo de Compromisso *
                                    </label>
                                    <select name="tipo" class="form-select" required id="tipoCompromisso" style="font-size: 1rem;">
                                        <option value="">Selecione o tipo...</option>
                                        <option value="visita_propriedade" <?php echo ($agendamento['tipo'] ?? '') === 'visita_propriedade' ? 'selected' : ''; ?>>
                                            🏠 Visita em Propriedade
                                        </option>
                                        <option value="visita_loja" <?php echo ($agendamento['tipo'] ?? '') === 'visita_loja' ? 'selected' : ''; ?>>
                                            🏢 Visita na Loja
                                        </option>
                                        <option value="visita_imovel_proprietario" <?php echo ($agendamento['tipo'] ?? '') === 'visita_imovel_proprietario' ? 'selected' : ''; ?>>
                                            🤝 Visita Proprietário (Captação)
                                        </option>
                                    </select>
                                </div>

                                <div class="col-md-6 mb-4">
                                    <label class="form-label form-label-custom">
                                        <i class="fas fa-heading"></i> Título do Compromisso *
                                    </label>
                                    <input type="text" name="titulo" class="form-control" required 
                                           placeholder="Ex: Visita apartamento 2 quartos no centro"
                                           value="<?php echo htmlspecialchars($agendamento['titulo'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label class="form-label form-label-custom">
                                        <i class="fas fa-calendar"></i> Data e Hora *
                                    </label>
                                    <input type="datetime-local" name="data_hora" class="form-control" required 
                                           value="<?php echo isset($agendamento['data_hora']) ? date('Y-m-d\TH:i', strtotime($agendamento['data_hora'])) : ''; ?>">
                                </div>

                                <div class="col-md-6 mb-4">
                                    <label class="form-label form-label-custom">
                                        <i class="fas fa-hourglass-half"></i> Duração
                                    </label>
                                    <select name="duracao_minutos" class="form-select" required>
                                        <option value="15" <?php echo ($agendamento['duracao_minutos'] ?? 60) == 15 ? 'selected' : ''; ?>>⏱️ 15 minutos</option>
                                        <option value="30" <?php echo ($agendamento['duracao_minutos'] ?? 60) == 30 ? 'selected' : ''; ?>>⏱️ 30 minutos</option>
                                        <option value="45" <?php echo ($agendamento['duracao_minutos'] ?? 60) == 45 ? 'selected' : ''; ?>>⏱️ 45 minutos</option>
                                        <option value="60" <?php echo ($agendamento['duracao_minutos'] ?? 60) == 60 ? 'selected' : ''; ?>>⏱️ 1 hora</option>
                                        <option value="90" <?php echo ($agendamento['duracao_minutos'] ?? 60) == 90 ? 'selected' : ''; ?>>⏱️ 1h 30min</option>
                                        <option value="120" <?php echo ($agendamento['duracao_minutos'] ?? 60) == 120 ? 'selected' : ''; ?>>⏱️ 2 horas</option>
                                        <option value="180" <?php echo ($agendamento['duracao_minutos'] ?? 60) == 180 ? 'selected' : ''; ?>>⏱️ 3 horas</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-0">
                                <label class="form-label form-label-custom">
                                    <i class="fas fa-align-left"></i> Descrição / Detalhes
                                </label>
                                <textarea name="descricao" class="form-control" rows="4" 
                                          placeholder="Adicione informações importantes sobre o compromisso..."><?php echo htmlspecialchars($agendamento['descricao'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Card: Informações do Cliente -->
                    <div class="card form-section-card">
                        <div class="card-header" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); color: white;">
                            <h5 class="mb-0"><i class="fas fa-user"></i> Informações do Cliente</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-4">
                                <label class="form-label form-label-custom">
                                    <i class="fas fa-users"></i> Selecionar Cliente Cadastrado
                                </label>
                                <select name="cliente_id" class="form-select" id="clienteSelect">
                                    <option value="">🔍 Buscar cliente cadastrado ou preencher manualmente...</option>
                                    <?php foreach ($clientes as $c): ?>
                                        <option value="<?php echo $c['id']; ?>" 
                                                data-telefone="<?php echo htmlspecialchars($c['telefone']); ?>"
                                                data-email="<?php echo htmlspecialchars($c['email']); ?>"
                                                <?php echo ($agendamento['cliente_id'] ?? '') == $c['id'] ? 'selected' : ''; ?>>
                                            👤 <?php echo htmlspecialchars($c['nome']); ?> - 📞 <?php echo htmlspecialchars($c['telefone']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted mt-2 d-block">💡 Ou preencha os dados manualmente abaixo</small>
                            </div>

                            <div class="mb-4">
                                <label class="form-label form-label-custom">
                                    <i class="fas fa-id-card"></i> Nome Completo
                                </label>
                                <input type="text" name="cliente_nome" class="form-control" id="clienteNome"
                                       placeholder="Nome completo do cliente"
                                       value="<?php echo htmlspecialchars($agendamento['cliente_nome'] ?? ''); ?>">
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label class="form-label form-label-custom">
                                        <i class="fas fa-phone"></i> Telefone
                                    </label>
                                    <input type="text" name="cliente_telefone" class="form-control" id="clienteTelefone"
                                           placeholder="(00) 00000-0000"
                                           value="<?php echo htmlspecialchars($agendamento['cliente_telefone'] ?? ''); ?>">
                                </div>

                                <div class="col-md-6 mb-0">
                                    <label class="form-label form-label-custom">
                                        <i class="fas fa-envelope"></i> E-mail
                                    </label>
                                    <input type="email" name="cliente_email" class="form-control" id="clienteEmail"
                                           placeholder="email@exemplo.com"
                                           value="<?php echo htmlspecialchars($agendamento['cliente_email'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card: Local da Visita -->
                    <div class="card form-section-card" id="cardLocalVisita">
                        <div class="card-header" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); color: white;">
                            <h5 class="mb-0"><i class="fas fa-map-marker-alt"></i> Local da Visita</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-4" id="camposPropriedade">
                                <label class="form-label form-label-custom">
                                    <i class="fas fa-building"></i> Propriedade Cadastrada
                                </label>
                                <select name="propriedade_id" class="form-select">
                                    <option value="">🏘️ Selecione uma propriedade...</option>
                                    <?php foreach ($propriedades as $p): ?>
                                        <option value="<?php echo $p['id']; ?>" <?php echo ($agendamento['propriedade_id'] ?? '') == $p['id'] ? 'selected' : ''; ?>>
                                            🏠 <?php echo htmlspecialchars($p['endereco']); ?> - <?php echo ucfirst($p['tipo']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-0" id="campoEnderecoVisita">
                                <label class="form-label form-label-custom">
                                    <i class="fas fa-map-marked-alt"></i> Endereço Completo
                                </label>
                                <textarea name="endereco_visita" class="form-control" rows="3"
                                          placeholder="Digite o endereço completo: rua, número, bairro, cidade..."><?php echo htmlspecialchars($agendamento['endereco_visita'] ?? ''); ?></textarea>
                                <small class="text-muted mt-2 d-block">
                                    📍 Para propriedades não cadastradas ou informações extras de localização
                                </small>
                            </div>
                        </div>
                    </div>

                    <!-- Card: Observações -->
                    <div class="card form-section-card">
                        <div class="card-header" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white;">
                            <h5 class="mb-0"><i class="fas fa-sticky-note"></i> Observações e Anotações</h5>
                        </div>
                        <div class="card-body">
                            <textarea name="observacoes" class="form-control" rows="5"
                                      placeholder="📝 Adicione observações importantes:&#10;• Preferências do cliente&#10;• Documentos necessários&#10;• Próximos passos&#10;• Lembretes especiais"><?php echo htmlspecialchars($agendamento['observacoes'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Coluna Lateral - Resumo e Ações -->
                <div class="col-lg-4">
                    <!-- Card: Resumo -->
                    <?php if ($agendamento): ?>
                    <div class="card form-section-card" style="border: 2px solid #667eea;">
                        <div class="card-header" style="background: #f8f9fa; border-bottom: 2px solid #667eea;">
                            <h6 class="mb-0" style="color: #667eea; font-weight: 600;">
                                <i class="fas fa-info-circle"></i> Informações do Agendamento
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="info-badge-container">
                                <small>📊 STATUS ATUAL</small>
                                <h5 class="mb-0">
                                    <?php
                                    $status_info = [
                                        'agendado' => ['badge' => 'warning', 'icon' => 'clock', 'text' => 'Agendado'],
                                        'confirmado' => ['badge' => 'success', 'icon' => 'check-circle', 'text' => 'Confirmado'],
                                        'realizado' => ['badge' => 'primary', 'icon' => 'flag-checkered', 'text' => 'Realizado'],
                                        'cancelado' => ['badge' => 'danger', 'icon' => 'times-circle', 'text' => 'Cancelado']
                                    ];
                                    $info = $status_info[$agendamento['status']] ?? ['badge' => 'secondary', 'icon' => 'question', 'text' => $agendamento['status']];
                                    ?>
                                    <span class="badge bg-<?php echo $info['badge']; ?> status-badge-large">
                                        <i class="fas fa-<?php echo $info['icon']; ?>"></i> <?php echo $info['text']; ?>
                                    </span>
                                </h5>
                            </div>
                            
                            <div class="info-badge-container">
                                <small>📅 CRIADO EM</small>
                                <strong style="font-size: 1rem;"><?php echo date('d/m/Y H:i', strtotime($agendamento['criado_em'])); ?></strong>
                            </div>
                            
                            <?php if ($agendamento['atualizado_em'] && $agendamento['atualizado_em'] != $agendamento['criado_em']): ?>
                            <div class="info-badge-container">
                                <small>🔄 ÚLTIMA ATUALIZAÇÃO</small>
                                <strong style="font-size: 1rem;"><?php echo date('d/m/Y H:i', strtotime($agendamento['atualizado_em'])); ?></strong>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($agendamento['confirmado_em']): ?>
                            <div class="info-badge-container" style="background: #d4edda;">
                                <small style="color: #155724;">✅ CONFIRMADO EM</small>
                                <strong style="font-size: 1rem; color: #155724;"><?php echo date('d/m/Y H:i', strtotime($agendamento['confirmado_em'])); ?></strong>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Card: Ações Rápidas -->
                    <?php if ($agendamento && $agendamento['status'] === 'agendado'): ?>
                    <div class="card form-section-card" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); color: white; border: none;">
                        <div class="card-header" style="background: rgba(255,255,255,0.1); border-bottom: 2px solid rgba(255,255,255,0.2);">
                            <h6 class="mb-0" style="color: white;">
                                <i class="fas fa-bolt"></i> Ação Rápida
                            </h6>
                        </div>
                        <div class="card-body text-center">
                            <button type="button" class="btn btn-light btn-lg w-100 mb-2" 
                                    onclick="confirmarAgendamentoRapido(<?php echo $agendamento['id']; ?>)"
                                    style="font-weight: 600; color: #11998e;">
                                <i class="fas fa-check-circle"></i> Confirmar Compromisso
                            </button>
                            <small style="color: rgba(255,255,255,0.9);">
                                ✓ Confirme após contato com o cliente
                            </small>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Card: Dicas -->
                    <div class="card form-section-card" style="border: 2px solid #ffc107;">
                        <div class="card-header" style="background: #fff3cd; border-bottom: 2px solid #ffc107;">
                            <h6 class="mb-0" style="color: #856404; font-weight: 600;">
                                <i class="fas fa-lightbulb"></i> Dicas Importantes
                            </h6>
                        </div>
                        <div class="card-body">
                            <ul class="tips-list">
                                <li>Sempre confirme com antecedência</li>
                                <li>Anote preferências do cliente</li>
                                <li>Verifique documentos necessários</li>
                                <li>Marque como realizado após concluir</li>
                            </ul>
                        </div>
                    </div>

                    <!-- Card: Botões de Ação -->
                    <div class="card form-section-card" style="border: none; box-shadow: 0 4px 16px rgba(0,0,0,0.15);">
                        <div class="card-body" style="padding: 24px;">
                            <button type="submit" class="btn btn-primary btn-lg w-100 mb-3 btn-save-custom">
                                <i class="fas fa-save"></i> Salvar Agendamento
                            </button>
                            <a href="?acao=dashboard" class="btn btn-outline-secondary btn-lg w-100">
                                <i class="fas fa-times"></i> Cancelar
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tipoSelect = document.getElementById('tipoCompromisso');
            const clienteSelect = document.getElementById('clienteSelect');
            const camposPropriedade = document.getElementById('camposPropriedade');
            const campoEnderecoVisita = document.getElementById('campoEnderecoVisita');
            const cardLocalVisita = document.getElementById('cardLocalVisita');
            
            // Auto-preencher dados do cliente
            clienteSelect.addEventListener('change', function() {
                const option = this.options[this.selectedIndex];
                if (option.value) {
                    document.getElementById('clienteNome').value = option.text.split(' - ')[0];
                    document.getElementById('clienteTelefone').value = option.dataset.telefone || '';
                    document.getElementById('clienteEmail').value = option.dataset.email || '';
                    
                    // Feedback visual
                    showSuccess('Dados do cliente preenchidos automaticamente!');
                }
            });
            
            // Mostrar/ocultar campos baseado no tipo
            tipoSelect.addEventListener('change', function() {
                const tipo = this.value;
                
                if (tipo === 'visita_propriedade') {
                    cardLocalVisita.style.display = 'block';
                    camposPropriedade.style.display = 'block';
                    campoEnderecoVisita.style.display = 'block';
                } else if (tipo === 'visita_imovel_proprietario') {
                    cardLocalVisita.style.display = 'block';
                    camposPropriedade.style.display = 'none';
                    campoEnderecoVisita.style.display = 'block';
                } else if (tipo === 'visita_loja') {
                    cardLocalVisita.style.display = 'none';
                    camposPropriedade.style.display = 'none';
                    campoEnderecoVisita.style.display = 'none';
                } else {
                    cardLocalVisita.style.display = 'none';
                }
            });
            
            // Trigger inicial
            tipoSelect.dispatchEvent(new Event('change'));
            
            // Validação visual do formulário
            const form = document.getElementById('formAgendamento');
            form.addEventListener('submit', function(e) {
                if (!form.checkValidity()) {
                    e.preventDefault();
                    e.stopPropagation();
                    showWarning('Por favor, preencha todos os campos obrigatórios!');
                }
                form.classList.add('was-validated');
            });
        });
        
        // Função para confirmação rápida
        function confirmarAgendamentoRapido(id) {
            Swal.fire({
                title: 'Confirmar Compromisso?',
                html: '<p>Você já entrou em contato com o cliente e confirmou este agendamento?</p>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-check"></i> Sim, Confirmar',
                cancelButtonText: 'Não',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('agendamentos.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'acao=confirmar&id=' + id
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                title: 'Confirmado!',
                                text: 'O agendamento foi confirmado com sucesso.',
                                icon: 'success',
                                confirmButtonColor: '#28a745'
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            showError('Erro ao confirmar agendamento');
                        }
                    })
                    .catch(error => {
                        showError('Erro de conexão: ' + error);
                    });
                }
            });
        }
        </script>

    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
