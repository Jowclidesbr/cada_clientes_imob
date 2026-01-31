<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

$page_title = 'Notificações';

$db = Database::getInstance()->getConnection();

// Marcar como lida
if (isset($_GET['marcar_lida'])) {
    $notif_id = (int)$_GET['marcar_lida'];
    $stmt = $db->prepare("UPDATE notificacoes SET lida = 1, data_leitura = NOW() WHERE id = ? AND usuario_id = ?");
    $stmt->execute([$notif_id, $_SESSION['usuario_id']]);
    header('Location: notificacoes.php');
    exit;
}

// Marcar todas como lidas
if (isset($_GET['marcar_todas'])) {
    $stmt = $db->prepare("UPDATE notificacoes SET lida = 1, data_leitura = NOW() WHERE usuario_id = ? AND lida = 0");
    $stmt->execute([$_SESSION['usuario_id']]);
    header('Location: notificacoes.php');
    exit;
}

// Excluir notificação
if (isset($_GET['excluir'])) {
    $notif_id = (int)$_GET['excluir'];
    $stmt = $db->prepare("DELETE FROM notificacoes WHERE id = ? AND usuario_id = ?");
    $stmt->execute([$notif_id, $_SESSION['usuario_id']]);
    header('Location: notificacoes.php');
    exit;
}

// Buscar notificações
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : 'todas';
$where = '';

if ($filtro == 'nao_lidas') {
    $where = 'AND lida = 0';
} elseif ($filtro == 'lidas') {
    $where = 'AND lida = 1';
}

$stmt = $db->prepare("
    SELECT id, titulo, mensagem, tipo, icone, link, lida, data_criacao, data_leitura
    FROM notificacoes
    WHERE usuario_id = ? $where
    ORDER BY data_criacao DESC
");
$stmt->execute([$_SESSION['usuario_id']]);
$notificacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Contar não lidas
$stmt = $db->prepare("SELECT COUNT(*) FROM notificacoes WHERE usuario_id = ? AND lida = 0");
$stmt->execute([$_SESSION['usuario_id']]);
$nao_lidas = $stmt->fetchColumn();

require_once '../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-bell"></i> Notificações</h1>
    <div class="page-actions">
        <?php if ($nao_lidas > 0): ?>
            <a href="notificacoes.php?marcar_todas=1" class="btn btn-primary">
                <i class="fas fa-check-double"></i> Marcar Todas como Lidas
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="notif-filters">
            <a href="notificacoes.php?filtro=todas" class="filter-btn <?php echo $filtro == 'todas' ? 'active' : ''; ?>">
                Todas (<?php echo count($notificacoes); ?>)
            </a>
            <a href="notificacoes.php?filtro=nao_lidas" class="filter-btn <?php echo $filtro == 'nao_lidas' ? 'active' : ''; ?>">
                Não Lidas (<?php echo $nao_lidas; ?>)
            </a>
            <a href="notificacoes.php?filtro=lidas" class="filter-btn <?php echo $filtro == 'lidas' ? 'active' : ''; ?>">
                Lidas
            </a>
        </div>
    </div>
    <div class="card-body" style="padding: 0;">
        <?php if (empty($notificacoes)): ?>
            <div class="empty-state">
                <i class="fas fa-bell-slash"></i>
                <p>Nenhuma notificação</p>
            </div>
        <?php else: ?>
            <div class="notificacoes-list">
                <?php foreach ($notificacoes as $notif): ?>
                    <div class="notif-item <?php echo $notif['lida'] ? '' : 'unread'; ?>">
                        <div class="notif-icon <?php echo $notif['tipo']; ?>">
                            <i class="fas <?php echo $notif['icone']; ?>"></i>
                        </div>
                        <div class="notif-content">
                            <h3><?php echo htmlspecialchars($notif['titulo']); ?></h3>
                            <p><?php echo htmlspecialchars($notif['mensagem']); ?></p>
                            <div class="notif-meta">
                                <span class="notif-date">
                                    <i class="fas fa-clock"></i> 
                                    <?php echo date('d/m/Y H:i', strtotime($notif['data_criacao'])); ?>
                                </span>
                                <?php if ($notif['lida']): ?>
                                    <span class="notif-status">
                                        <i class="fas fa-check"></i> Lida em <?php echo date('d/m/Y H:i', strtotime($notif['data_leitura'])); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="notif-actions">
                            <?php if ($notif['link']): ?>
                                <a href="<?php echo $notif['link']; ?>" class="btn-icon" title="Ver detalhes">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (!$notif['lida']): ?>
                                <a href="notificacoes.php?marcar_lida=<?php echo $notif['id']; ?>" class="btn-icon" title="Marcar como lida">
                                    <i class="fas fa-check"></i>
                                </a>
                            <?php endif; ?>
                            <a href="notificacoes.php?excluir=<?php echo $notif['id']; ?>" class="btn-icon btn-danger" title="Excluir" onclick="return confirm('Deseja excluir esta notificação?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.notif-filters {
    display: flex;
    gap: 10px;
}

.filter-btn {
    padding: 8px 16px;
    border-radius: 20px;
    text-decoration: none;
    color: var(--dark-color);
    background: var(--light-color);
    transition: all 0.3s;
    font-size: 14px;
}

.filter-btn:hover {
    background: #e2e6ea;
}

.filter-btn.active {
    background: var(--primary-color);
    color: white;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: var(--secondary-color);
}

.empty-state i {
    font-size: 64px;
    margin-bottom: 20px;
    opacity: 0.3;
}

.notificacoes-list {
    display: flex;
    flex-direction: column;
}

.notif-item {
    display: flex;
    align-items: flex-start;
    gap: 20px;
    padding: 20px;
    border-bottom: 1px solid #e9ecef;
    transition: background 0.2s;
}

.notif-item:hover {
    background: var(--light-color);
}

.notif-item.unread {
    background: #f0f7ff;
}

.notif-item.unread:hover {
    background: #e3f2fd;
}

.notif-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    flex-shrink: 0;
}

.notif-icon.info {
    background: #e3f2fd;
    color: var(--info-color);
}

.notif-icon.aviso {
    background: #fff3e0;
    color: var(--warning-color);
}

.notif-icon.alerta {
    background: #ffebee;
    color: var(--danger-color);
}

.notif-icon.sucesso {
    background: #e8f5e9;
    color: var(--success-color);
}

.notif-content {
    flex: 1;
}

.notif-content h3 {
    margin: 0 0 8px 0;
    font-size: 16px;
    color: var(--dark-color);
}

.notif-content p {
    margin: 0 0 10px 0;
    color: var(--secondary-color);
    font-size: 14px;
    line-height: 1.5;
}

.notif-meta {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
    font-size: 12px;
    color: #adb5bd;
}

.notif-date i,
.notif-status i {
    margin-right: 5px;
}

.notif-actions {
    display: flex;
    gap: 8px;
    flex-shrink: 0;
}

.btn-icon {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--light-color);
    color: var(--dark-color);
    text-decoration: none;
    transition: all 0.2s;
}

.btn-icon:hover {
    background: #dee2e6;
}

.btn-icon.btn-danger {
    background: #ffebee;
    color: var(--danger-color);
}

.btn-icon.btn-danger:hover {
    background: var(--danger-color);
    color: white;
}
</style>

<?php require_once '../includes/footer.php'; ?>
