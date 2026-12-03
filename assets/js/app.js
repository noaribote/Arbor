const data = structuredClone(window.INITIAL_DATA);

let currentTree = data.tree;
let globalAppearance = data.appearance;
let zoom = 1;
let selectedNodeId = null;
let saveTimer;
let appearanceSaveTimer;
let toastTimer;
let dialogResolver;

const canvasRegion = document.querySelector('.canvas-region');
const canvas = document.querySelector('#canvas');
const treeLayer = document.querySelector('#tree-layer');
const connectors = document.querySelector('#connectors');
const titleInput = document.querySelector('#board-title');
const settingsPanel = document.querySelector('#settings-panel');

function makeId() {
    return `node-${Date.now()}-${Math.random().toString(36).slice(2, 7)}`;
}

function escapeHtml(text) {
    const characters = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    };

    return String(text).replace(/[&<>"']/g, character => characters[character]);
}

function visitNodes(node, callback, path = '1') {
    callback(node, path);

    node.children.forEach((child, index) => {
        visitNodes(child, callback, `${path}.${index + 1}`);
    });
}

function countNodes() {
    let total = 0;
    visitNodes(currentTree.root, () => total++);
    return total;
}

function renderTree() {
    treeLayer.replaceChildren();
    connectors.replaceChildren();
    if (currentTree.root.children.length > 0) {
        treeLayer.append(createNodeGroup(currentTree.root, '1', true));
    }

    const total = countNodes();
    const label = `${total} élément${total > 1 ? 's' : ''}`;

    document.querySelector('#node-count').textContent = label;
    document.querySelector('#panel-node-count').textContent = total;
    document.querySelector('#empty-hint').hidden = currentTree.root.children.length > 0;

    requestAnimationFrame(() => {
        treeLayer.querySelectorAll('.node-text').forEach(fitNodeText);
        drawConnectors();
    });
}

function fitNodeText(textarea) {
    const card = textarea.closest('.tree-node');
    const style = getComputedStyle(textarea);
    const measureCanvas = fitNodeText.canvas || (fitNodeText.canvas = document.createElement('canvas'));
    const context = measureCanvas.getContext('2d');
    const weight = card.classList.contains('root-node') ? '700' : style.fontWeight;
    const size = card.classList.contains('root-node') ? '14px' : style.fontSize;
    context.font = `${weight} ${size} ${style.fontFamily}`;

    const longestLine = textarea.value
        .split('\n')
        .reduce((longest, line) => Math.max(longest, context.measureText(line).width), 0);
    const numberWidth = card.classList.contains('root-node') ? 52 : 49;
    const actionWidth = card.querySelectorAll('.node-action').length * 21;
    const hoursWidth = card.querySelector('.node-hours')?.offsetWidth ?? 0;
    const cardPadding = card.classList.contains('root-node') ? 24 : 18;
    const minimumWidth = parseFloat(getComputedStyle(card).minWidth) || 220;
    const wantedWidth = longestLine + numberWidth + actionWidth + hoursWidth + cardPadding;

    card.style.width = `${Math.max(minimumWidth, Math.min(520, wantedWidth))}px`;
    textarea.style.height = 'auto';
    textarea.style.height = `${Math.max(20, textarea.scrollHeight)}px`;
}

function createNodeGroup(node, path, isRoot = false) {
    const group = document.createElement('div');
    group.className = 'node-group';
    group.dataset.id = node.id;

    const card = document.createElement('div');
    card.className = `tree-node${isRoot ? ' root-node' : ''}`;
    card.dataset.node = node.id;
    card.title = 'Double-cliquez pour modifier';

    if (selectedNodeId === node.id) {
        card.classList.add('selected');
    }

    const hours = node.hours ? `<span class="node-hours">${escapeHtml(node.hours)}</span>` : '';
    const deleteButton = isRoot
        ? ''
        : '<button class="node-action delete-node" title="Supprimer" aria-label="Supprimer">×</button>';

    card.innerHTML = `
        <span class="node-number">${path}</span>
        <textarea class="node-text" aria-label="Texte de la branche"
                  rows="1" readonly>${escapeHtml(node.text)}</textarea>
        ${hours}
        <span class="node-actions">
            <button class="node-action edit-text" title="Modifier le nom"
                    aria-label="Modifier le nom">✎</button>
            <button class="node-action add-child" title="Ajouter une sous-branche"
                    aria-label="Ajouter une sous-branche">＋</button>
            <button class="node-action edit-hours" title="Ajouter une durée"
                    aria-label="Ajouter une durée">◷</button>
            ${deleteButton}
        </span>`;

    group.append(card);

    if (node.children.length > 0) {
        const children = document.createElement('div');
        children.className = 'children';

        node.children.forEach((child, index) => {
            children.append(createNodeGroup(child, `${path}.${index + 1}`));
        });

        group.append(children);
    }

    return group;
}

function drawConnectors() {
    // Le défilement redessine les traits : on retire d’abord les anciens.
    connectors.replaceChildren();

    const canvasBounds = canvas.getBoundingClientRect();
    const scale = zoom;
    connectors.setAttribute('width', canvas.scrollWidth);
    connectors.setAttribute('height', canvas.scrollHeight);
    connectors.setAttribute('viewBox', `0 0 ${canvas.scrollWidth} ${canvas.scrollHeight}`);

    document.querySelectorAll('.node-group').forEach(group => {
        const card = group.querySelector(':scope > .tree-node');
        const children = group.querySelector(':scope > .children');

        if (!children) {
            return;
        }

        const cardBounds = card.getBoundingClientRect();
        const childrenBounds = children.getBoundingClientRect();
        // Les deux éléments se déplacent ensemble dans la zone de scroll.
        // Leur différence donne donc leur position dans le SVG sans ajouter
        // une seconde fois la position de défilement.
        const startX = (cardBounds.right - canvasBounds.left) / scale;
        const startY = (cardBounds.top + cardBounds.height / 2 - canvasBounds.top) / scale;
        const endX = (childrenBounds.left - canvasBounds.left) / scale;
        const middleX = (startX + endX) / 2;
        const childCards = [...children.querySelectorAll(':scope > .node-group > .tree-node')];

        if (childCards.length === 0) {
            return;
        }

        const childYPositions = childCards.map(child => {
            const bounds = child.getBoundingClientRect();
            return (bounds.top + bounds.height / 2 - canvasBounds.top) / scale;
        });
        const branches = childYPositions
            .map(y => `M ${middleX} ${y} H ${endX}`)
            .join(' ');
        const path = `M ${startX} ${startY} H ${middleX} M ${middleX} ${childYPositions[0]} V ${childYPositions.at(-1)} ${branches}`;

        const line = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        line.setAttribute('d', path);
        line.setAttribute('class', 'connector-path');
        connectors.append(line);
    });

    canvas.style.width = `${Math.max(canvasRegion.clientWidth, treeLayer.scrollWidth + 108)}px`;
    canvas.style.height = `${Math.max(canvasRegion.clientHeight, treeLayer.scrollHeight + 152)}px`;
}

function findNode(node, wantedId) {
    if (node.id === wantedId) {
        return node;
    }

    for (const child of node.children) {
        const result = findNode(child, wantedId);

        if (result) {
            return result;
        }
    }

    return null;
}

function findParent(node, wantedId) {
    for (const child of node.children) {
        if (child.id === wantedId) {
            return node;
        }

        const parent = findParent(child, wantedId);

        if (parent) {
            return parent;
        }
    }

    return null;
}

function updateSaveStatus(status, className = '') {
    document.querySelector('#save-status').textContent = status;
    document.querySelector('.save-indicator').className = `save-indicator ${className}`.trim();
}

function saveTree() {
    clearTimeout(saveTimer);
    updateSaveStatus('Enregistrement…', 'saving');

    saveTimer = setTimeout(async () => {
        try {
            const response = await fetch('?route=api/tree', {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(currentTree),
            });

            if (!response.ok) {
                throw new Error('La sauvegarde a échoué.');
            }

            updateSaveStatus('Sauvegarde automatique');
        } catch {
            updateSaveStatus('Enregistrement impossible', 'error');
        }
    }, 350);
}

function saveAppearance() {
    clearTimeout(appearanceSaveTimer);
    updateSaveStatus('Enregistrement…', 'saving');

    appearanceSaveTimer = setTimeout(async () => {
        try {
            const response = await fetch('?route=api/appearance', {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(globalAppearance),
            });

            if (!response.ok) {
                throw new Error('La sauvegarde des paramètres a échoué.');
            }

            const result = await response.json();
            globalAppearance = result.appearance;
            updateSaveStatus('Tout est enregistré');
        } catch {
            updateSaveStatus('Enregistrement impossible', 'error');
        }
    }, 350);
}

function showToast(message) {
    const toast = document.querySelector('#toast');
    toast.textContent = message;
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 2100);
}

function showDialog({ title, message, value = '', label = '', confirm = 'Valider', danger = false }) {
    const backdrop = document.querySelector('#dialog-backdrop');
    const inputWrap = document.querySelector('#dialog-field-wrap');
    const input = document.querySelector('#dialog-input');
    document.querySelector('#dialog-title').textContent = title;
    document.querySelector('#dialog-message').textContent = message;
    document.querySelector('#dialog-confirm').textContent = confirm;
    document.querySelector('#dialog-confirm').classList.toggle('danger-button', danger);
    document.querySelector('#dialog-label').textContent = label;
    inputWrap.hidden = !label;
    input.value = value;
    backdrop.hidden = false;
    if (label) { input.focus(); input.select(); }
    else document.querySelector('#dialog-confirm').focus();
    return new Promise(resolve => { dialogResolver = resolve; });
}

function closeDialog(result) {
    document.querySelector('#dialog-backdrop').hidden = true;
    const resolve = dialogResolver;
    dialogResolver = null;
    resolve?.(result);
}

function editText(input) {
    if (!input) {
        return;
    }

    input.readOnly = false;
    input.focus();
    input.select();
}

function addChild(parentId) {
    const parent = findNode(currentTree.root, parentId);

    if (!parent) {
        return;
    }

    const child = {
        id: makeId(),
        text: 'Nouvelle branche',
        hours: '',
        children: [],
    };

    parent.children.push(child);
    selectedNodeId = child.id;
    renderTree();
    saveTree();
    editText(document.querySelector(`[data-node="${child.id}"] .node-text`));
}

function editHours(nodeId) {
    const node = findNode(currentTree.root, nodeId);
    showDialog({ title: 'Durée estimée', message: 'Indiquez le temps prévu pour cette branche.', value: node.hours || '', label: 'Durée (exemple : 5h30)', confirm: 'Enregistrer' }).then(hours => {
        if (hours === null) return;
        node.hours = hours.trim();
        renderTree();
        saveTree();
    });
}

function deleteNode(nodeId) {
    showDialog({ title: 'Supprimer cette branche ?', message: 'Cette branche et toutes ses sous-branches seront supprimées.', confirm: 'Supprimer', danger: true }).then(confirmed => {
        if (!confirmed) return;
        const parent = findParent(currentTree.root, nodeId);
        if (!parent) return;
        parent.children = parent.children.filter(child => child.id !== nodeId);
        selectedNodeId = null;
        renderTree();
        saveTree();
        showToast('Branche supprimée');
    });
}

function updateTreeList() {
    const list = document.querySelector('#tree-list');
    list.replaceChildren();

    data.trees.forEach(tree => {
        const button = document.createElement('button');
        button.className = `nav-item tree-list-item${tree.id === currentTree.id ? ' active' : ''}`;
        button.dataset.treeId = tree.id;
        button.innerHTML = `<span class="nav-icon">◉</span><span class="tree-list-title">${escapeHtml(tree.title)}</span>`;
        list.append(button);
    });
}

async function createTree() {
    try {
        const response = await fetch('?route=api/trees', { method: 'POST' });

        if (!response.ok) {
            throw new Error('Impossible de créer le tableau.');
        }

        currentTree = await response.json();
        data.trees.push({ id: currentTree.id, title: currentTree.title });
        currentTree.root.children = [];
        selectedNodeId = null;
        titleInput.value = currentTree.title;
        document.querySelector('#breadcrumb-title').textContent = currentTree.title;
        applySettings(globalAppearance);
        updateTreeList();
        renderTree();
        saveTree();
        showToast('Nouveau tableau créé');
    } catch (error) {
        showToast(error.message);
    }
}

async function selectTree(treeId) {
    const response = await fetch('?route=api/tree/select', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: treeId }),
    });

    if (!response.ok) {
        showToast('Impossible d’ouvrir ce tableau.');
        return;
    }

    currentTree = await response.json();
    selectedNodeId = null;
    titleInput.value = currentTree.title;
    document.querySelector('#breadcrumb-title').textContent = currentTree.title;
    applySettings(globalAppearance);
    updateTreeList();
    renderTree();
}

function setZoom(value) {
    zoom = Math.max(0.5, Math.min(1.7, value));
    canvas.style.zoom = zoom;
    document.querySelector('#zoom-value').textContent = `${Math.round(zoom * 100)}%`;
    requestAnimationFrame(drawConnectors);
}

function applySettings(settings) {
    globalAppearance = settings || globalAppearance;
    document.documentElement.dataset.theme = globalAppearance.theme || 'light';

    if (globalAppearance.customBg) {
        document.documentElement.style.setProperty('--custom-bg', globalAppearance.customBg);
        document.querySelector('#custom-bg').value = globalAppearance.customBg;
    }

    if (globalAppearance.customBorder) {
        document.documentElement.style.setProperty('--custom-border', globalAppearance.customBorder);
        document.querySelector('#custom-border').value = globalAppearance.customBorder;
    }

    document.querySelector('#custom-bg-label').textContent = document.querySelector('#custom-bg').value;
    document.querySelector('#custom-border-label').textContent = document.querySelector('#custom-border').value;
    document.querySelectorAll('.theme-option').forEach(button => {
        button.classList.toggle('active', button.dataset.themeChoice === globalAppearance.theme);
    });
    document.querySelector('#custom-colors').classList.toggle(
        'disabled',
        globalAppearance.theme !== 'custom'
    );
}

treeLayer.addEventListener('click', event => {
    const card = event.target.closest('.tree-node');

    if (!card) {
        return;
    }

    const nodeId = card.dataset.node;

    if (event.target.closest('.add-child')) {
        addChild(nodeId);
    } else if (event.target.closest('.edit-text')) {
        editText(card.querySelector('.node-text'));
    } else if (event.target.closest('.delete-node')) {
        deleteNode(nodeId);
    } else if (event.target.closest('.edit-hours')) {
        editHours(nodeId);
    } else {
        selectedNodeId = nodeId;
        document.querySelectorAll('.tree-node.selected').forEach(node => {
            node.classList.remove('selected');
        });
        card.classList.add('selected');
    }
});

treeLayer.addEventListener('dblclick', event => {
    editText(event.target.closest('.node-text'));
});

treeLayer.addEventListener('keydown', event => {
    if (event.target.matches('.node-text') && event.key === 'Enter'
        && (event.ctrlKey || event.metaKey)) {
        event.preventDefault();
        event.target.blur();
    }
});

treeLayer.addEventListener('input', event => {
    const textarea = event.target.closest('.node-text');

    if (textarea) {
        fitNodeText(textarea);
        requestAnimationFrame(drawConnectors);
    }
});

treeLayer.addEventListener('focusout', event => {
    const input = event.target.closest('.node-text');

    if (!input) {
        return;
    }

    input.readOnly = true;
    const node = findNode(currentTree.root, input.closest('.tree-node').dataset.node);

    if (node) {
        node.text = input.value.trim() || 'Branche sans titre';
        input.value = node.text;
        fitNodeText(input);
        saveTree();
        requestAnimationFrame(drawConnectors);
    }
});

document.querySelector('#add-root').addEventListener('click', () => addChild(currentTree.root.id));
document.querySelector('#add-root-side').addEventListener('click', createTree);
document.querySelector('#menu-new-tree').addEventListener('click', () => {
    closeWorkspaceMenu();
    createTree();
});
document.querySelector('#menu-settings').addEventListener('click', () => {
    closeWorkspaceMenu();
    settingsPanel.classList.add('open');
    settingsPanel.setAttribute('aria-hidden', 'false');
});
document.querySelector('#empty-add').addEventListener('click', createTree);
document.querySelector('#edit-title').addEventListener('click', () => titleInput.select());

titleInput.addEventListener('input', () => {
    currentTree.title = titleInput.value;
    document.querySelector('#breadcrumb-title').textContent = titleInput.value;

    const tree = data.trees.find(item => item.id === currentTree.id);

    if (tree) {
        tree.title = titleInput.value;
    }

    updateTreeList();
    saveTree();
});

document.querySelector('#zoom-in').addEventListener('click', () => setZoom(zoom + 0.1));
document.querySelector('#zoom-out').addEventListener('click', () => setZoom(zoom - 0.1));
document.querySelector('#fit-button').addEventListener('click', () => {
    setZoom(1);
    canvasRegion.scrollTo({ left: 0, top: 0, behavior: 'smooth' });
});

document.addEventListener('keydown', event => {
    if ((event.ctrlKey || event.metaKey) && ['+', '='].includes(event.key)) {
        event.preventDefault();
        setZoom(zoom + 0.1);
    }

    if ((event.ctrlKey || event.metaKey) && event.key === '-') {
        event.preventDefault();
        setZoom(zoom - 0.1);
    }

    if (event.key === 'Escape') {
        if (!document.querySelector('#dialog-backdrop').hidden) closeDialog(null);
        settingsPanel.classList.remove('open');
        settingsPanel.setAttribute('aria-hidden', 'true');
    }
});

document.querySelector('#settings-toggle').addEventListener('click', () => {
    settingsPanel.classList.add('open');
    settingsPanel.setAttribute('aria-hidden', 'false');
});

document.querySelector('#close-settings').addEventListener('click', () => {
    settingsPanel.classList.remove('open');
    settingsPanel.setAttribute('aria-hidden', 'true');
});

document.querySelectorAll('.theme-option').forEach(button => {
    button.addEventListener('click', () => {
        globalAppearance.theme = button.dataset.themeChoice;
        applySettings(globalAppearance);
        saveAppearance();
    });
});

document.querySelector('#custom-bg').addEventListener('input', event => {
    globalAppearance.customBg = event.target.value;
    applySettings(globalAppearance);
    saveAppearance();
});

document.querySelector('#custom-border').addEventListener('input', event => {
    globalAppearance.customBorder = event.target.value;
    applySettings(globalAppearance);
    saveAppearance();
});

document.querySelector('#dialog-confirm').addEventListener('click', () => {
    const inputWrap = document.querySelector('#dialog-field-wrap');
    closeDialog(inputWrap.hidden ? true : document.querySelector('#dialog-input').value);
});
document.querySelector('#dialog-cancel').addEventListener('click', () => closeDialog(null));
document.querySelector('#dialog-backdrop').addEventListener('click', event => {
    if (event.target.id === 'dialog-backdrop') closeDialog(null);
});
document.querySelector('#dialog-input').addEventListener('keydown', event => {
    if (event.key === 'Enter') closeDialog(event.target.value);
});

document.querySelector('#tree-list').addEventListener('click', event => {
    const button = event.target.closest('[data-tree-id]');

    if (button) {
        selectTree(Number(button.dataset.treeId));
    }
});

const workspaceMenu = document.querySelector('#workspace-menu');
const workspaceMenuButton = document.querySelector('#workspace-menu-button');

function closeWorkspaceMenu() {
    workspaceMenu.hidden = true;
    workspaceMenuButton.setAttribute('aria-expanded', 'false');
}

workspaceMenuButton.addEventListener('click', () => {
    workspaceMenu.hidden = !workspaceMenu.hidden;
    workspaceMenuButton.setAttribute('aria-expanded', String(!workspaceMenu.hidden));
});

document.addEventListener('click', event => {
    if (!event.target.closest('.sidebar-profile')) {
        closeWorkspaceMenu();
    }
});

window.addEventListener('resize', () => requestAnimationFrame(drawConnectors));

document.fonts.ready.then(() => {
    treeLayer.querySelectorAll('.node-text').forEach(fitNodeText);
    requestAnimationFrame(drawConnectors);
});

applySettings(globalAppearance);
renderTree();
