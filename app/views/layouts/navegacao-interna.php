<?php
$itensNavegacao = $itensNavegacao ?? [];
$destinoVoltar = $destinoVoltar ?? null;
$textoDestinoVoltar = $textoDestinoVoltar ?? null;
?>
<?php if (($destinoVoltar && $textoDestinoVoltar) || $itensNavegacao !== []): ?>
    <nav class="container py-3" aria-label="Navegação da página">
        <?php if ($destinoVoltar && $textoDestinoVoltar): ?>
            <a class="internal-back-link" href="<?= htmlspecialchars($destinoVoltar, ENT_QUOTES, 'UTF-8') ?>">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                Voltar para <?= htmlspecialchars($textoDestinoVoltar, ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endif; ?>
        <?php if ($itensNavegacao !== []): ?>
            <ol class="internal-breadcrumb">
                <?php foreach ($itensNavegacao as $indice => $item): ?>
                    <li>
                        <?php if (!empty($item['url']) && $indice < count($itensNavegacao) - 1): ?>
                            <a href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($item['texto'], ENT_QUOTES, 'UTF-8') ?></a>
                        <?php else: ?>
                            <span aria-current="page"><?= htmlspecialchars($item['texto'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </nav>
<?php endif; ?>
