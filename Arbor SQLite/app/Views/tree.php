<!doctype html>
<html lang="fr" data-theme="<?= htmlspecialchars($appearance['theme'] ?? 'light', ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f4f8f6">
    <link rel="icon" type="image/png" sizes="50x50" href="/public/arbor-50.png">
    <link rel="icon" type="image/png" sizes="500x500" href="/public/arbor-500.png">
    <link rel="icon" href="/public/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/public/arbor-50.png">
    <title>Arbor - arbre interactif</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<div class="app-shell">
    <header class="topbar">
        <div class="brand" aria-label="Arbor">
            <span class="brand-mark">
                <svg viewBox="0 0 32 32" aria-hidden="true">
                    <path d="M16 27V14m0 7-7-7m7 3 7-8M16 15 13 7"/>
                    <circle cx="9" cy="13" r="3"/>
                    <circle cx="23" cy="9" r="3"/>
                    <circle cx="13" cy="7" r="3.5"/>
                </svg>
            </span>
            <span class="brand-name">arbor<span>.</span></span>
        </div>

        <div class="topbar-center">
            <span class="save-indicator">
                <i></i>
                <span id="save-status">Sauvegarde automatique</span>
            </span>
        </div>

    </header>

    <main class="workspace">
        <aside class="sidebar">
            <div class="sidebar-label">ESPACE DE TRAVAIL</div>
            <div class="tree-list" id="tree-list">
                <?php foreach ($treeList as $item): ?>
                    <button class="nav-item tree-list-item<?= (int) $item['id'] === $tree['id'] ? ' active' : '' ?>"
                            data-tree-id="<?= (int) $item['id'] ?>">
                        <span class="nav-icon">◉</span>
                        <span class="tree-list-title"><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
            <button class="nav-item" id="add-root-side">
                <span class="nav-icon">＋</span>
                <span>Nouveau tableau</span>
            </button>

            <div class="sidebar-bottom">
                <div class="storage-card">
                    <div class="storage-icon">✳</div>
                    <div>
                        <strong>Vos idées grandissent</strong>
                        <small>Continuez à construire votre arbre.</small>
                    </div>
                </div>
                <div class="sidebar-profile">
                    <div class="profile-avatar">A</div>
                    <div class="profile-copy">
                        <strong>Mon espace</strong>
                        <small>Forfait gratuit</small>
                    </div>
                    <button class="nav-more" id="workspace-menu-button" aria-label="Ouvrir le menu de l’espace" aria-expanded="false">···</button>
                    <div class="workspace-menu" id="workspace-menu" hidden>
                        <button id="menu-new-tree">＋ Nouveau tableau</button>
                        <button id="menu-settings">⚙ Paramètres</button>
                    </div>
                </div>
            </div>
        </aside>

        <section class="main-area">
            <div class="page-heading">
                <div class="breadcrumb">
                    <span>Mon espace</span><span class="crumb-sep">/</span>
                    <span>Tableaux</span><span class="crumb-sep">/</span>
                    <span class="crumb-current" id="breadcrumb-title"><?= htmlspecialchars($tree['title'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="heading-row">
                    <div>
                        <div class="title-wrap">
                            <input id="board-title" class="board-title"
                                   value="<?= htmlspecialchars($tree['title'], ENT_QUOTES, 'UTF-8') ?>"
                                   aria-label="Titre du tableau" maxlength="90">
                            <button class="edit-title" id="edit-title" title="Modifier le titre">✎</button>
                        </div>
                        <p class="heading-subtitle">Donnez forme à vos idées, une branche à la fois.</p>
                    </div>
                    <div class="heading-actions">
                        <button class="primary-button" id="add-root"><span>＋</span> Ajouter une branche</button>
                    </div>
                </div>
            </div>

            <div class="board-toolbar">
                <div class="board-toolbar-left">
                    <span class="board-dot"></span>
                    <span id="node-count"></span>
                    <span class="toolbar-divider"></span>
                    <span class="last-edited">Modifié à l’instant</span>
                </div>
                <div class="board-toolbar-right">
                    <button class="toolbar-button" id="fit-button" title="Ajuster à l’écran"><span>⤢</span> Ajuster</button>
                    <span class="zoom-controls">
                        <button id="zoom-out" aria-label="Dézoomer">−</button>
                        <span id="zoom-value">100%</span>
                        <button id="zoom-in" aria-label="Zoomer">＋</button>
                    </span>
                    <span class="toolbar-divider"></span>
                    <button class="settings-button" id="settings-toggle"><span>⚙</span> Paramètres</button>
                </div>
            </div>

            <div class="canvas-region">
                <div class="canvas" id="canvas">
                    <svg class="connectors" id="connectors" aria-hidden="true"></svg>
                    <div id="tree-layer" class="tree-layer"></div>
                </div>
                <div class="empty-hint" id="empty-hint" hidden>
                    <span>✦</span>
                    <strong>Tout commence par une idée.</strong>
                    <p>Ajoutez une branche pour faire pousser votre arbre.</p>
                    <button class="primary-button" id="empty-add">＋ Créer un arbre</button>
                </div>
            </div>

            <footer class="board-footer">
                <span><kbd>⌘</kbd> <kbd>+</kbd> et <kbd>−</kbd> pour zoomer</span>
                <span>Conçu pour faire grandir vos idées <span class="footer-heart">♥</span></span>
            </footer>
        </section>

        <aside class="settings-panel" id="settings-panel" aria-hidden="true">
            <div class="panel-header">
                <div><span class="panel-eyebrow">PERSONNALISATION</span><h2>Paramètres</h2></div>
                <button class="icon-button close-panel" id="close-settings" aria-label="Fermer">×</button>
            </div>
            <div class="panel-section">
                <h3>Apparence</h3>
                <p class="panel-description">Choisissez l’ambiance de votre espace.</p>
                <div class="theme-options">
                    <button class="theme-option" data-theme-choice="light"><span class="theme-swatch swatch-light"><i></i><i></i><i></i></span><span>Clair</span><span class="theme-check">✓</span></button>
                    <button class="theme-option" data-theme-choice="dark"><span class="theme-swatch swatch-dark"><i></i><i></i><i></i></span><span>Sombre</span><span class="theme-check">✓</span></button>
                    <button class="theme-option" data-theme-choice="vintage"><span class="theme-swatch swatch-vintage"><i></i><i></i><i></i></span><span>Vintage</span><span class="theme-check">✓</span></button>
                    <button class="theme-option" data-theme-choice="custom"><span class="theme-swatch swatch-custom"><i></i><i></i><i></i></span><span>Personnalisé</span><span class="theme-check">✓</span></button>
                </div>
            </div>
            <div class="panel-section custom-colors" id="custom-colors">
                <h3>Couleurs personnalisées</h3>
                <label class="color-row"><span>Couleur de fond</span><span class="color-input-wrap"><input type="color" id="custom-bg" value="<?= htmlspecialchars($appearance['customBg'] ?? '#f4f8f6', ENT_QUOTES, 'UTF-8') ?>"><code id="custom-bg-label"></code></span></label>
                <label class="color-row"><span>Bordures et accents</span><span class="color-input-wrap"><input type="color" id="custom-border" value="<?= htmlspecialchars($appearance['customBorder'] ?? '#53a18d', ENT_QUOTES, 'UTF-8') ?>"><code id="custom-border-label"></code></span></label>
            </div>
            <div class="panel-section">
                <h3>Votre tableau</h3>
                <p class="panel-description">Les changements sont enregistrés automatiquement.</p>
                <div class="info-row"><span>Stockage</span><span class="local-badge"><i></i> Local · SQLite</span></div>
                <div class="info-row"><span>Éléments</span><span id="panel-node-count"></span></div>
            </div>
            <div class="panel-tip"><span>✦</span><p><strong>Un conseil</strong><br>Double-cliquez sur une branche pour modifier son contenu.</p></div>
        </aside>
    </main>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <div class="modal-backdrop" id="dialog-backdrop" hidden>
        <section class="modal-card app-dialog" role="dialog" aria-modal="true" aria-labelledby="dialog-title">
            <div class="share-icon" id="dialog-icon">✦</div>
            <h2 id="dialog-title"></h2>
            <p id="dialog-message"></p>
            <label class="dialog-field" id="dialog-field-wrap" hidden>
                <span id="dialog-label"></span>
                <input id="dialog-input" type="text">
            </label>
            <div class="dialog-actions">
                <button class="secondary-button" id="dialog-cancel">Annuler</button>
                <button class="primary-button" id="dialog-confirm">Valider</button>
            </div>
        </section>
    </div>
</div>

<script>window.INITIAL_DATA = <?= $json ?>;</script>
<script src="/assets/js/app.js" defer></script>
</body>
</html>
