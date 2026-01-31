<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?><?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Flatpickr - Calendário moderno -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <!-- SweetAlert2 - Popups modernos -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
</head>
<body>
    <?php
    // Buscar informações do usuário logado
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT id, nome, email, avatar, perfil FROM usuarios WHERE id = ?");
    $stmt->execute([$_SESSION['usuario_id']]);
    $usuario_logado = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Buscar notificações não lidas
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM notificacoes WHERE usuario_id = ? AND lida = 0");
    $stmt->execute([$_SESSION['usuario_id']]);
    $notificacoes_nao_lidas = $stmt->fetchColumn();
    ?>
    
    <div class="wrapper">
        <!-- Top Bar -->
        <div class="topbar">
            <div class="topbar-left">
                <button class="sidebar-toggle" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="breadcrumb">
                    <i class="fas fa-home"></i>
                    <span><?php echo isset($page_title) ? $page_title : 'Dashboard'; ?></span>
                </div>
            </div>
            
            <div class="topbar-right">
                <!-- Notificações -->
                <div class="topbar-item dropdown" id="notificacoesDropdown">
                    <button class="topbar-btn">
                        <i class="fas fa-bell"></i>
                        <?php if ($notificacoes_nao_lidas > 0): ?>
                            <span class="badge-notification"><?php echo $notificacoes_nao_lidas; ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="dropdown-menu dropdown-menu-notifications">
                        <div class="dropdown-header">
                            <h6>Notificações</h6>
                            <a href="#" class="mark-all-read">Marcar todas como lidas</a>
                        </div>
                        <div class="dropdown-body" id="notificacoesList">
                            <div class="loading">Carregando...</div>
                        </div>
                        <div class="dropdown-footer">
                            <a href="<?php echo SITE_URL; ?>/admin/notificacoes.php">Ver todas</a>
                        </div>
                    </div>
                </div>
                
                <!-- Perfil do Usuário -->
                <div class="topbar-item dropdown" id="perfilDropdown">
                    <button class="topbar-btn perfil-btn">
                        <?php if ($usuario_logado['avatar']): ?>
                            <img src="<?php echo SITE_URL . '/' . $usuario_logado['avatar']; ?>" alt="Avatar" class="avatar-img">
                        <?php else: ?>
                            <div class="avatar-placeholder">
                                <?php echo strtoupper(substr($usuario_logado['nome'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                        <span class="user-name"><?php echo explode(' ', $usuario_logado['nome'])[0]; ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-perfil">
                        <div class="dropdown-header">
                            <div class="user-info-dropdown">
                                <?php if ($usuario_logado['avatar']): ?>
                                    <img src="<?php echo SITE_URL . '/' . $usuario_logado['avatar']; ?>" alt="Avatar" class="avatar-img-large">
                                <?php else: ?>
                                    <div class="avatar-placeholder-large">
                                        <?php echo strtoupper(substr($usuario_logado['nome'], 0, 1)); ?>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <h6><?php echo $usuario_logado['nome']; ?></h6>
                                    <p><?php echo $usuario_logado['email']; ?></p>
                                    <span class="badge-perfil"><?php echo $usuario_logado['perfil']; ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="dropdown-body">
                            <a href="<?php echo SITE_URL; ?>/admin/perfil.php" class="dropdown-item">
                                <i class="fas fa-user"></i> Meu Perfil
                            </a>
                            <a href="<?php echo SITE_URL; ?>/admin/configuracoes.php" class="dropdown-item">
                                <i class="fas fa-cog"></i> Configurações
                            </a>
                            <a href="<?php echo SITE_URL; ?>/admin/notificacoes.php" class="dropdown-item">
                                <i class="fas fa-bell"></i> Notificações
                                <?php if ($notificacoes_nao_lidas > 0): ?>
                                    <span class="badge-small"><?php echo $notificacoes_nao_lidas; ?></span>
                                <?php endif; ?>
                            </a>
                        </div>
                        <div class="dropdown-footer">
                            <a href="<?php echo SITE_URL; ?>/logout.php" class="dropdown-item logout">
                                <i class="fas fa-sign-out-alt"></i> Sair
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <nav class="sidebar">
            <div class="sidebar-header">
                <h3><?php echo SITE_NAME; ?></h3>
            </div>
            
            <ul class="nav-menu">
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </li>
                
                <li class="nav-section">
                    <span>Cadastros</span>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/clientes.php">
                        <i class="fas fa-users"></i> Clientes
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/propriedades.php">
                        <i class="fas fa-building"></i> Propriedades
                    </a>
                </li>
                
                <li class="nav-section">
                    <span>Contratos</span>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/contratos_aluguel.php">
                        <i class="fas fa-file-contract"></i> Contratos de Aluguel
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/contratos_venda.php">
                        <i class="fas fa-file-signature"></i> Contratos de Venda
                    </a>
                </li>
                
                <li class="nav-section">
                    <span>Financeiro</span>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/financeiro.php">
                        <i class="fas fa-dollar-sign"></i> Transações
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/comissoes.php">
                        <i class="fas fa-percentage"></i> Comissões
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/cobrancas.php">
                        <i class="fas fa-file-invoice-dollar"></i> Cobranças Mensais
                    </a>
                </li>
                
                <li class="nav-section">
                    <span>Agenda</span>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/agendamentos.php">
                        <i class="fas fa-calendar-alt"></i> Agendamentos
                    </a>
                </li>
                
                <?php if ($_SESSION['usuario_perfil'] == 'admin'): ?>
                <li class="nav-section">
                    <span>Administração</span>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/usuarios.php">
                        <i class="fas fa-user-cog"></i> Usuários
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/configuracoes.php">
                        <i class="fas fa-cog"></i> Configurações
                    </a>
                </li>
                <?php endif; ?>
                
                <li class="nav-section">
                    <span>Relatórios</span>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/relatorios.php">
                        <i class="fas fa-chart-line"></i> Relatórios e Análises
                    </a>
                </li>
                
                <li class="nav-section">
                    <span>Sistema</span>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/alertas.php">
                        <i class="fas fa-bell"></i> Alertas e Pendências
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/logout.php">
                        <i class="fas fa-sign-out-alt"></i> Sair
                    </a>
                </li>
            </ul>
        </nav>
        
        <div class="main-content">
            <div class="container">

<!-- Scripts globais -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/pt.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// Configuração global do Flatpickr
flatpickr.localize(flatpickr.l10ns.pt);

// Inicializar campos de data quando o DOM carregar
document.addEventListener('DOMContentLoaded', function() {
    // Inicializar todos os campos de data
    initDatePickers();
});

function initDatePickers() {
    // Campos de data simples
    const dateInputs = document.querySelectorAll('input[type="text"][placeholder*="/"], input[name*="data_"], input[id*="data_"], input[name*="_vencimento"], input[id*="_vencimento"]');
    dateInputs.forEach(function(input) {
        if (!input._flatpickr && !input.classList.contains('no-calendar')) {
            flatpickr(input, {
                dateFormat: 'd/m/Y',
                locale: 'pt',
                allowInput: true
            });
        }
    });
}

// Substituir alert() por SweetAlert2
window.alertOriginal = window.alert;
window.alert = function(message) {
    Swal.fire({
        icon: 'info',
        title: 'Aviso',
        text: message,
        confirmButtonText: 'OK',
        confirmButtonColor: '#2563eb'
    });
};

// Substituir confirm() por SweetAlert2
window.confirmOriginal = window.confirm;
window.confirm = function(message) {
    return Swal.fire({
        icon: 'question',
        title: 'Confirmação',
        text: message,
        showCancelButton: true,
        confirmButtonText: 'Sim',
        cancelButtonText: 'Não',
        confirmButtonColor: '#2563eb',
        cancelButtonColor: '#6b7280'
    }).then((result) => {
        return result.isConfirmed;
    });
};

// Função auxiliar para prompts
window.promptModern = async function(message, defaultValue = '') {
    const { value: text } = await Swal.fire({
        title: message,
        input: 'text',
        inputValue: defaultValue,
        showCancelButton: true,
        confirmButtonText: 'OK',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#2563eb',
        inputValidator: (value) => {
            if (!value) {
                return 'Você precisa digitar algo!';
            }
        }
    });
    return text;
};

// Toast para notificações rápidas
window.Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    didOpen: (toast) => {
        toast.addEventListener('mouseenter', Swal.stopTimer);
        toast.addEventListener('mouseleave', Swal.resumeTimer);
    }
});

// Função para sucesso
window.showSuccess = function(message) {
    Toast.fire({
        icon: 'success',
        title: message
    });
};

// Função para erro
window.showError = function(message) {
    Toast.fire({
        icon: 'error',
        title: message
    });
};

// Função para aviso
window.showWarning = function(message) {
    Toast.fire({
        icon: 'warning',
        title: message
    });
};

// Handler para formulários de exclusão com confirmação SweetAlert2
document.addEventListener('DOMContentLoaded', function() {
    // Toggle Sidebar
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.querySelector('.sidebar');
    const mainContent = document.querySelector('.main-content');
    
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            if (window.innerWidth > 768) {
                sidebar.classList.toggle('collapsed');
                mainContent.classList.toggle('expanded');
            } else {
                sidebar.classList.toggle('show');
            }
        });
        
        // Fechar sidebar ao clicar fora em mobile
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 768 && 
                sidebar.classList.contains('show') && 
                !sidebar.contains(e.target) && 
                !sidebarToggle.contains(e.target)) {
                sidebar.classList.remove('show');
            }
        });
    }
    
    // Dropdown menus
    function setupDropdown(dropdownId) {
        const dropdown = document.getElementById(dropdownId);
        if (!dropdown) return;
        
        const button = dropdown.querySelector('.topbar-btn');
        const menu = dropdown.querySelector('.dropdown-menu');
        
        button.addEventListener('click', function(e) {
            e.stopPropagation();
            
            // Fechar outros dropdowns
            document.querySelectorAll('.dropdown').forEach(d => {
                if (d !== dropdown) {
                    d.classList.remove('active');
                }
            });
            
            dropdown.classList.toggle('active');
        });
        
        // Fechar ao clicar fora
        document.addEventListener('click', function(e) {
            if (!dropdown.contains(e.target)) {
                dropdown.classList.remove('active');
            }
        });
    }
    
    setupDropdown('notificacoesDropdown');
    setupDropdown('perfilDropdown');
    
    // Carregar notificações
    function carregarNotificacoes() {
        fetch('<?php echo SITE_URL; ?>/admin/api_notificacoes.php')
            .then(response => response.json())
            .then(data => {
                const lista = document.getElementById('notificacoesList');
                if (data.notificacoes && data.notificacoes.length > 0) {
                    lista.innerHTML = data.notificacoes.map(n => `
                        <a href="${n.link || '#'}" class="notification-item ${n.lida ? '' : 'unread'}" data-id="${n.id}">
                            <i class="fas ${n.icone}"></i>
                            <div class="notification-content">
                                <h6>${n.titulo}</h6>
                                <p>${n.mensagem}</p>
                                <span class="time">${n.tempo}</span>
                            </div>
                        </a>
                    `).join('');
                    
                    // Marcar como lida ao clicar
                    lista.querySelectorAll('.notification-item').forEach(item => {
                        item.addEventListener('click', function() {
                            const id = this.dataset.id;
                            fetch('<?php echo SITE_URL; ?>/admin/api_notificacoes.php?marcar_lida=' + id)
                                .then(() => {
                                    this.classList.remove('unread');
                                    const badge = document.querySelector('.badge-notification');
                                    if (badge) {
                                        const count = parseInt(badge.textContent) - 1;
                                        if (count > 0) {
                                            badge.textContent = count;
                                        } else {
                                            badge.remove();
                                        }
                                    }
                                });
                        });
                    });
                } else {
                    lista.innerHTML = '<div class="no-notifications">Nenhuma notificação</div>';
                }
            })
            .catch(err => {
                console.log('Erro ao carregar notificações:', err);
                document.getElementById('notificacoesList').innerHTML = '<div class="error">Erro ao carregar</div>';
            });
    }
    
    // Carregar notificações ao abrir dropdown
    const notifDropdown = document.getElementById('notificacoesDropdown');
    if (notifDropdown) {
        notifDropdown.querySelector('.topbar-btn').addEventListener('click', function() {
            carregarNotificacoes();
        });
    }
    
    // Marcar todas como lidas
    const markAllRead = document.querySelector('.mark-all-read');
    if (markAllRead) {
        markAllRead.addEventListener('click', function(e) {
            e.preventDefault();
            fetch('<?php echo SITE_URL; ?>/admin/api_notificacoes.php?marcar_todas_lidas=1')
                .then(() => {
                    carregarNotificacoes();
                    const badge = document.querySelector('.badge-notification');
                    if (badge) badge.remove();
                });
        });
    }
    
    // Intercepta todos os forms com classe delete-form
    document.querySelectorAll('.delete-form').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const message = this.dataset.confirmMessage || 'Tem certeza que deseja excluir?';
            
            Swal.fire({
                title: 'Confirmar exclusão',
                text: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sim, excluir',
                cancelButtonText: 'Cancelar',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    // Submete o formulário se confirmado
                    form.submit();
                }
            });
        });
    });
    
    // Verificar agendamentos do dia (executar apenas uma vez por sessão)
    const alertaAgendamentosShown = sessionStorage.getItem('alertaAgendamentosShown_' + new Date().toDateString());
    
    if (!alertaAgendamentosShown) {
        fetch('<?php echo SITE_URL; ?>/admin/api_agendamentos_hoje.php')
            .then(response => response.json())
            .then(data => {
                if (data.total > 0) {
                    sessionStorage.setItem('alertaAgendamentosShown_' + new Date().toDateString(), 'true');
                    
                    let htmlContent = '<div class="text-start"><p><strong>' + data.total + ' compromisso(s) para hoje:</strong></p><ul>';
                    data.agendamentos.forEach(ag => {
                        htmlContent += '<li><strong>' + ag.horario + '</strong> - ' + ag.titulo + '</li>';
                    });
                    htmlContent += '</ul></div>';
                    
                    Swal.fire({
                        title: '📅 Compromissos de Hoje',
                        html: htmlContent,
                        icon: 'info',
                        showCancelButton: true,
                        confirmButtonText: '<i class="fas fa-calendar-check"></i> Ver Agenda',
                        cancelButtonText: 'Fechar',
                        confirmButtonColor: '#007bff'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = '<?php echo SITE_URL; ?>/admin/agendamentos.php';
                        }
                    });
                }
            })
            .catch(err => console.log('Erro ao verificar agendamentos:', err));
    }
});
</script>
