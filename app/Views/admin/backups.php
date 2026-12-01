<?php
$files = $files ?? [];
$formatBytes = static function (int $bytes): string {
    if ($bytes <= 0) {
        return '0 B';
    }
    $units = ['B', 'KB', 'MB', 'GB'];
    $index = min((int) floor(log($bytes, 1024)), count($units) - 1);
    return number_format($bytes / (1024 ** $index), 2, ',', '.') . ' ' . $units[$index];
};
?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1><p class="text-muted small mb-0">Gere e baixe cópias de segurança do banco de dados.</p></div></div>
<div class="card p-4 mb-4"><div class="d-flex justify-content-between align-items-center"><div><h5 class="fw-bold mb-1">Novo backup</h5><p class="text-muted small mb-0">O arquivo será salvo no armazenamento local.</p></div><form method="post" action="<?= e(url('admin/backup/gerar')) ?>"><?= csrf_field() ?><button class="btn btn-primary"><i class="bi bi-database-add"></i> Gerar backup</button></form></div></div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Arquivo</th><th>Tamanho</th><th>Criado em</th><th class="text-end">Ações</th></tr></thead><tbody>
<?php foreach ($files as $file): $name = basename((string) $file); $size = is_file($file) ? (int) filesize($file) : 0; ?>
<tr><td><i class="bi bi-file-earmark-zip me-2"></i><strong><?= e($name) ?></strong></td><td class="small"><?= e($formatBytes($size)) ?></td><td class="small"><?= e(brDate(date('Y-m-d H:i:s', is_file($file) ? (int) filemtime($file) : time()), true)) ?></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/backup/download/' . $name)) ?>"><i class="bi bi-download"></i> Baixar</a></td></tr>
<?php endforeach; ?>
<?php if (!$files): ?><tr><td colspan="4" class="text-center text-muted py-4">Nenhum backup encontrado.</td></tr><?php endif; ?>
</tbody></table></div></div>
