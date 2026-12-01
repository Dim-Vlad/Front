<?php
require_once __DIR__ . '/../../php/auth.php';
require_login();
if (!has_any_role(['admin', 'moderateur'])) {
    header('Location: /pages/auth/tableau-de-bord.php');
    exit;
}
require_once __DIR__ . '/../../php/newsletter/lib.php';

$pdo = get_pdo();
$backUrl = has_role('admin') ? '/pages/admin/index.php' : '/pages/moderateur/index.php';

$nbDestinataires = 0;
foreach ($pdo->query('SELECT username FROM users WHERE actif = 1 AND newsletter = 1')->fetchAll(PDO::FETCH_COLUMN) as $mail) {
    if (filter_var($mail, FILTER_VALIDATE_EMAIL)) $nbDestinataires++;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>News Letter - VBO</title>
    <link href="/css/styles.css?v=20261005" rel="stylesheet">
    <link href="/css/tableau-de-bord.css?v=20260623" rel="stylesheet">
    <link href="/css/admin.css?v=20260702" rel="stylesheet">
    <link rel="icon" href="/images/favicon-36x36.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* overflow-x:hidden sur <body> (css/styles.css) force overflow-y à "auto", ce qui fait de <body>
           un conteneur de scroll et casse le point de référence de .nl-preview-card en position: sticky.
           "clip" évite cet effet de bord tout en gardant le même rognage horizontal. */
        body { overflow-x: clip; }
        .nl-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; align-items: start; }
        @media (max-width: 860px) { .nl-grid { grid-template-columns: 1fr; } }
        .nl-col-left { display: flex; flex-direction: column; gap: 1.25rem; min-width: 0; }
        .nl-field { display: flex; flex-direction: column; gap: .3rem; margin-bottom: .9rem; }
        .nl-field label { font-size: .75rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #888; }
        .nl-field input[type="text"], .nl-field input[type="url"], .nl-field textarea {
            width: 100%; padding: .55rem .7rem; border: 1.5px solid #d5ddd5; border-radius: 7px;
            font: inherit; font-size: .9rem; background: #fafafa; box-sizing: border-box;
        }
        .nl-field textarea { resize: none; overflow: hidden; min-height: 90px; }
        .nl-hint { font-size: .75rem; color: #999; margin: 0; }
        .nl-label-row { display: flex; justify-content: space-between; align-items: center; gap: .5rem; }
        .nl-link-btn { padding: .3rem .7rem; font-size: .75rem; }
        .nl-check { display: flex; gap: .5rem; align-items: center; font-size: .85rem; color: #444; }
        .nl-check input { width: auto; }
        .nl-sub { font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .07em; color: var(--secondary-color); border-top: 1px solid #e8ece8; padding-top: .9rem; margin: .4rem 0 .8rem; }
        .nl-une-box {
            border: 1.5px solid var(--secondary-color); border-radius: 10px;
            padding: .9rem 1rem 1rem; margin: .4rem 0 1.4rem; background: #f4f8f4;
        }
        .nl-sub--une { border-top: none; padding-top: 0; margin-top: 0; }
        .nl-auto-box {
            border: 1.5px solid #d5ddd5; border-radius: 10px;
            padding: .9rem 1rem 1rem; margin: .4rem 0 1.4rem; background: #fafafa;
        }
        .nl-sub--auto { border-top: none; padding-top: 0; margin-top: 0; }
        .nl-actions { display: flex; gap: .6rem; flex-wrap: wrap; margin-top: 1rem; }
        .nl-btn { border: none; border-radius: 8px; padding: .65rem 1.1rem; font: inherit; font-size: .88rem; font-weight: 600; cursor: pointer; }
        .nl-btn--ghost { background: #f0f0f0; color: #333; }
        .nl-btn--primary { background: var(--secondary-color); color: #fff; }
        .nl-btn:disabled { opacity: .55; cursor: wait; }
        .nl-preview { width: 100%; height: 620px; border: 1px solid #e0e8e0; border-radius: 10px; background: #eef3ee; }
        .nl-preview-card { position: sticky; top: 1rem; }
        @media (max-width: 860px) {
            .nl-preview-card { position: static; }
        }
        @media (min-width: 1100px) {
            .nl-page { max-width: 1400px; }
            .nl-grid { grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr); }
        }
        .nl-status { font-size: .85rem; font-weight: 500; min-height: 1.2em; margin: .6rem 0 0; }
        .nl-status.ok { color: #1a7a3c; }
        .nl-status.err { color: #c0392b; }
        .nl-count { font-size: .9rem; color: #444; margin: 0 0 .6rem; }
        .nl-count strong { color: var(--secondary-color); }
        .nl-toolbar { display: flex; flex-wrap: wrap; gap: .3rem; }
        .nl-fmt-btn {
            border: 1.5px solid #d5ddd5; background: #fff; color: #333; border-radius: 6px;
            padding: .22rem .5rem; font: inherit; font-size: .78rem; font-weight: 600; cursor: pointer; line-height: 1.3;
        }
        .nl-fmt-btn:hover { background: #f0f0f0; }
        .nl-image-row { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
        .nl-image-row input { flex: 1 1 200px; min-width: 0; }
        .nl-image-row .nl-btn { white-space: nowrap; }
        .nl-image-thumb {
            display: block;
            width: 140px;
            height: auto;
            margin-top: .6rem;
            border-radius: 8px;
            border: 1px solid #e0e8e0;
            background: #f4f8f4;
        }
        @media (max-width: 600px) {
            .nl-image-row input { flex: 1 1 100%; }
            .nl-image-row .nl-btn { flex: 1 1 calc(50% - .25rem); text-align: center; }
            .nl-image-thumb { width: 100%; max-width: 320px; max-height: 180px; object-fit: contain; }
        }
        .nl-picker { position: fixed; inset: 0; background: rgba(0,0,0,.55); z-index: 1100; display: none; align-items: center; justify-content: center; padding: 1rem; }
        .nl-picker.open { display: flex; }
        .nl-picker-box { background: #fff; border-radius: 12px; width: 100%; max-width: 760px; max-height: 88vh; display: flex; flex-direction: column; overflow: hidden; }
        .nl-picker-head { display: flex; justify-content: space-between; align-items: center; padding: .9rem 1.2rem; background: var(--secondary-color); color: #fff; }
        .nl-picker-head h3 { margin: 0; font-size: 1rem; color: #fff; }
        .nl-picker-head button { background: none; border: none; color: #fff; font-size: 1.5rem; cursor: pointer; line-height: 1; }
        .nl-picker-search { padding: .7rem 1.2rem 0; }
        .nl-picker-search input { width: 100%; padding: .5rem .7rem; border: 1.5px solid #d5ddd5; border-radius: 7px; font: inherit; box-sizing: border-box; }
        .nl-picker-grid { flex: 1 1 auto; min-height: 0; padding: 1rem 1.2rem 1.2rem; display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); grid-auto-rows: max-content; align-content: start; gap: .6rem; overflow-y: auto; }
        .nl-picker-item { border: 2px solid transparent; border-radius: 8px; padding: 0; background: #f4f8f4; cursor: pointer; overflow: hidden; aspect-ratio: 4 / 3; flex-shrink: 0; }
        .nl-picker-item:hover, .nl-picker-item:focus-visible { border-color: var(--secondary-color); outline: none; }
        .nl-picker-item img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .nl-picker-empty { color: #888; font-style: italic; padding: 1rem; }
        .badge--brouillon { background: #eceff1; color: #455a64; }
        .badge--programmee { background: #e3f2fd; color: #1565c0; }
        #nl-drafts-table .nl-btn { padding: .35rem .7rem; font-size: .78rem; margin: .15rem; }
        .nl-schedule-box {
            display: flex; flex-direction: column; gap: .5rem;
            margin: .3rem 0 1rem; padding: .9rem 1rem;
            border: 1.5px dashed var(--secondary-color);
            border-radius: 9px; background: #f4f8f4;
        }
        .nl-schedule-box label { font-size: .75rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--secondary-color); }
        .nl-schedule-box input[type="datetime-local"] {
            width: 100%; max-width: 280px; padding: .5rem .65rem; border: 1.5px solid #c7d6c7; border-radius: 7px;
            font: inherit; font-size: .9rem; background: #fff; color: #222; box-sizing: border-box;
        }
        .nl-schedule-box .nl-hint { margin: 0; }
        @media (max-width: 600px) {
            .nl-schedule-box input[type="datetime-local"] { max-width: 100%; }
        }
    </style>
</head>
<body>
    <div id="menu"></div>

    <div id="content">
        <div class="header-content">
            <img class="logo-club" src="/images/logo-club/LogoVBO.png" alt="Logo du club">
            <div class="text-content">
                <h1>News Letter</h1>
                <p>Rédigez une édition et envoyez-la aux adhérents abonnés.</p>
            </div>
        </div>
    </div>

    <a href="<?= $backUrl ?>" class="back-btn">← Retour</a>

    <div class="admin-container nl-page">

        <div class="nl-grid">

        <div class="nl-col-left">

        <div class="admin-card">
            <p class="nl-count"><strong><?= $nbDestinataires ?></strong> adhérent<?= $nbDestinataires > 1 ? 's' : '' ?> abonné<?= $nbDestinataires > 1 ? 's' : '' ?> recevront cette édition.</p>
        </div>

        <div class="admin-card">
            <h2>📋 Brouillons & envois programmés</h2>
            <p class="nl-hint" id="nl-drafts-empty">Aucun brouillon ni envoi programmé pour le moment.</p>
            <table class="admin-table" id="nl-drafts-table" style="display:none;">
                <thead>
                    <tr><th>Titre</th><th>Statut</th><th>Dernière modification</th><th>Actions</th></tr>
                </thead>
                <tbody id="nl-drafts-tbody"></tbody>
            </table>
        </div>

            <div class="admin-card">
                <h2>Contenu</h2>
                <form id="nl-form">
                    <input type="hidden" id="nl-id" name="id" value="">
                    <div class="nl-field">
                        <label for="nl-titre">Titre de la newsletter</label>
                        <input type="text" id="nl-titre" name="titre" maxlength="150" placeholder="Ex : Les nouvelles du VBO — octobre 2026" required>
                    </div>
                    <div class="nl-field">
                        <div class="nl-label-row">
                            <label for="nl-intro">Mot d'introduction</label>
                            <div class="nl-toolbar" data-target="nl-intro">
                                <button type="button" class="nl-fmt-btn" data-fmt="bold" title="Gras"><b>G</b></button>
                                <button type="button" class="nl-fmt-btn" data-fmt="underline" title="Souligné"><u>S</u></button>
                                <button type="button" class="nl-fmt-btn" data-fmt="center" title="Centrer le paragraphe sélectionné">▭ Centré</button>
                                <button type="button" class="nl-fmt-btn nl-link-btn" title="Insérer un lien">🔗 Lien</button>
                                <button type="button" class="nl-fmt-btn nl-photo-btn" title="Illustrer avec une photo">🖼 Photo</button>
                            </div>
                        </div>
                        <textarea id="nl-intro" name="intro" placeholder="Quelques mots pour introduire cette édition…"></textarea>
                        <p class="nl-hint">Un saut de ligne vide sépare deux paragraphes. Sélectionnez du texte puis cliquez sur « G », « S » ou « 🔗 Lien » pour le mettre en forme ; pour centrer, sélectionnez tout le paragraphe. « 🖼 Photo » insère une image sur sa propre ligne pour illustrer le paragraphe voisin.</p>
                    </div>

                    <div class="nl-une-box">
                        <p class="nl-sub nl-sub--une">📌 À la une (optionnel)</p>
                        <div class="nl-field">
                            <label for="nl-une-titre">Titre</label>
                            <input type="text" id="nl-une-titre" name="une_titre" maxlength="150" placeholder="Ex : Tournoi de préparation réussi">
                        </div>
                        <div class="nl-field">
                            <div class="nl-label-row">
                                <label for="nl-une-texte">Texte</label>
                                <div class="nl-toolbar" data-target="nl-une-texte">
                                    <button type="button" class="nl-fmt-btn" data-fmt="bold" title="Gras"><b>G</b></button>
                                    <button type="button" class="nl-fmt-btn" data-fmt="underline" title="Souligné"><u>S</u></button>
                                    <button type="button" class="nl-fmt-btn" data-fmt="center" title="Centrer le paragraphe sélectionné">▭ Centré</button>
                                    <button type="button" class="nl-fmt-btn nl-link-btn" title="Insérer un lien">🔗 Lien</button>
                                    <button type="button" class="nl-fmt-btn nl-photo-btn" title="Illustrer avec une photo">🖼 Photo</button>
                                </div>
                            </div>
                            <textarea id="nl-une-texte" name="une_texte" placeholder="Résumé de l'actualité…"></textarea>
                        </div>
                        <div class="nl-field" style="margin-bottom:0;">
                            <label for="nl-une-image">Image</label>
                            <div class="nl-image-row">
                                <input type="text" id="nl-une-image" name="une_image" placeholder="/photos/… ou https://…">
                                <button type="button" class="nl-btn nl-btn--ghost" id="nl-pick-btn">🖼 Galerie</button>
                                <button type="button" class="nl-btn nl-btn--ghost" id="nl-upload-btn">📁 Mon ordinateur</button>
                                <input type="file" id="nl-upload-file" accept="image/jpeg,image/png,image/webp,image/gif" hidden>
                            </div>
                            <img id="nl-image-thumb" class="nl-image-thumb" alt="" style="display:none">
                            <p class="nl-hint" id="nl-upload-status">Choisissez une photo de la galerie, importez-en une depuis votre ordinateur, ou collez une adresse complète.</p>
                        </div>
                    </div>

                    <div class="nl-field">
                        <div class="nl-label-row">
                            <label for="nl-conclusion">Conclusion (affichée avant les prochains événements)</label>
                            <div class="nl-toolbar" data-target="nl-conclusion">
                                <button type="button" class="nl-fmt-btn" data-fmt="bold" title="Gras"><b>G</b></button>
                                <button type="button" class="nl-fmt-btn" data-fmt="underline" title="Souligné"><u>S</u></button>
                                <button type="button" class="nl-fmt-btn" data-fmt="center" title="Centrer le paragraphe sélectionné">▭ Centré</button>
                                <button type="button" class="nl-fmt-btn nl-link-btn" title="Insérer un lien">🔗 Lien</button>
                                <button type="button" class="nl-fmt-btn nl-photo-btn" title="Illustrer avec une photo">🖼 Photo</button>
                            </div>
                        </div>
                        <textarea id="nl-conclusion" name="conclusion" placeholder="Quelques mots pour conclure cette édition…"></textarea>
                    </div>

                    <div class="nl-auto-box">
                        <p class="nl-sub nl-sub--auto">⚙️ Contenu automatique</p>
                        <label class="nl-check">
                            <input type="checkbox" name="show_events" value="1" checked>
                            Ajouter la liste des prochains événements
                        </label>
                    </div>

                </form>
            </div>

        </div>

            <div class="admin-card nl-preview-card">
                <h2>Aperçu</h2>
                <p class="nl-hint" style="margin-bottom:.6rem;">C'est ainsi que l'édition apparaîtra dans la boîte mail. Cliquez sur « Aperçu » après chaque modification.</p>
                <iframe id="nl-preview" class="nl-preview" title="Aperçu de la newsletter" srcdoc="<p style='font-family:Arial;padding:24px;color:#888'>L'aperçu apparaîtra ici.</p>"></iframe>

                <div class="nl-schedule-box" id="nl-schedule-field" style="display:none;">
                    <label for="nl-scheduled-at">📅 Date et heure d'envoi</label>
                    <input type="datetime-local" id="nl-scheduled-at" name="scheduled_at" form="nl-form">
                    <p class="nl-hint">L'édition sera envoyée automatiquement à cette date, sans action supplémentaire de votre part.</p>
                </div>

                <div class="nl-actions">
                    <button type="button" class="nl-btn nl-btn--ghost" id="nl-preview-btn">👁 Aperçu</button>
                    <button type="button" class="nl-btn nl-btn--ghost" id="nl-test-btn">✉️ M'envoyer un test</button>
                    <button type="button" class="nl-btn nl-btn--ghost" id="nl-draft-btn">💾 Enregistrer le brouillon</button>
                    <button type="button" class="nl-btn nl-btn--ghost" id="nl-schedule-btn">📅 Programmer l'envoi</button>
                    <button type="button" class="nl-btn nl-btn--primary" id="nl-send-btn">📨 Envoyer à <?= $nbDestinataires ?> adhérent<?= $nbDestinataires > 1 ? 's' : '' ?></button>
                </div>
                <p class="nl-status" id="nl-status"></p>
            </div>

        </div>
    </div>

    <div class="nl-picker" id="nl-picker" onclick="if(event.target===this)closePicker()">
        <div class="nl-picker-box">
            <div class="nl-picker-head">
                <h3>Choisir une photo de la galerie</h3>
                <div style="display:flex;gap:.6rem;align-items:center;">
                    <button type="button" class="nl-btn nl-btn--ghost" id="nl-picker-upload-btn" style="padding:.3rem .6rem;font-size:.78rem;">📁 Importer</button>
                    <input type="file" id="nl-picker-upload-file" accept="image/jpeg,image/png,image/webp,image/gif" hidden>
                    <button type="button" onclick="closePicker()" aria-label="Fermer">&times;</button>
                </div>
            </div>
            <div class="nl-picker-search">
                <input type="search" id="nl-picker-q" placeholder="Rechercher par description…">
            </div>
            <div class="nl-picker-grid" id="nl-picker-grid"></div>
        </div>
    </div>

    <div id="footer"></div>

    <script src="/js/main.js?v=20260705"></script>
    <script>
    (function () {
        const form   = document.getElementById('nl-form');
        const status = document.getElementById('nl-status');
        const btnPrev = document.getElementById('nl-preview-btn');
        const btnSend = document.getElementById('nl-send-btn');
        const frame   = document.getElementById('nl-preview');
        const nbDest  = <?= $nbDestinataires ?>;
        const idInput = document.getElementById('nl-id');
        const scheduleField = document.getElementById('nl-schedule-field');
        const scheduleInput = document.getElementById('nl-scheduled-at');
        const btnSchedule   = document.getElementById('nl-schedule-btn');
        const btnDraft      = document.getElementById('nl-draft-btn');

        function setStatus(text, cls) {
            status.textContent = text;
            status.className   = 'nl-status ' + (cls || '');
        }

        // ── Zones de texte qui s'agrandissent automatiquement ──
        function autoGrow(ta) {
            ta.style.height = 'auto';
            ta.style.height = ta.scrollHeight + 'px';
        }
        function growAllTextareas() {
            form.querySelectorAll('textarea').forEach(autoGrow);
        }
        form.querySelectorAll('textarea').forEach(ta => {
            ta.addEventListener('input', () => autoGrow(ta));
        });
        growAllTextareas();

        btnPrev.addEventListener('click', async () => {
            if (!form.reportValidity()) return;
            btnPrev.disabled = true;
            try {
                const res  = await fetch('/php/newsletter/preview.php', { method: 'POST', body: new FormData(form) });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Erreur');
                frame.srcdoc = json.html;
                setStatus('');
            } catch (err) {
                setStatus(err.message, 'err');
            } finally {
                btnPrev.disabled = false;
            }
        });

        // ── Barre d'outils de mise en forme (gras, souligné, centré, lien, photo) ──
        function toolbarTarget(btn) {
            return document.getElementById(btn.closest('.nl-toolbar').dataset.target);
        }

        function insertAtCursor(ta, texte) {
            const debut = ta.selectionStart, fin = ta.selectionEnd;
            ta.value = ta.value.slice(0, debut) + texte + ta.value.slice(fin);
            ta.focus();
            ta.selectionStart = ta.selectionEnd = debut + texte.length;
            autoGrow(ta);
        }

        function wrapSelection(ta, avant, apres) {
            const debut = ta.selectionStart, fin = ta.selectionEnd;
            const texte = ta.value.slice(debut, fin) || 'texte';
            const insertion = avant + texte + apres;
            ta.value = ta.value.slice(0, debut) + insertion + ta.value.slice(fin);
            ta.focus();
            ta.selectionStart = debut + avant.length;
            ta.selectionEnd = debut + avant.length + texte.length;
            autoGrow(ta);
        }

        document.querySelectorAll('.nl-toolbar .nl-fmt-btn[data-fmt]').forEach(btn => {
            btn.addEventListener('click', () => {
                const ta = toolbarTarget(btn);
                if (btn.dataset.fmt === 'bold') wrapSelection(ta, '**', '**');
                else if (btn.dataset.fmt === 'underline') wrapSelection(ta, '__', '__');
                else if (btn.dataset.fmt === 'center') wrapSelection(ta, '{center}', '{/center}');
            });
        });

        // ── Insertion d'un lien dans un texte : [texte](https://…) ──
        document.querySelectorAll('.nl-link-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const ta = toolbarTarget(btn);
                const saisie = window.prompt('Adresse du lien (elle doit commencer par https://)', 'https://');
                if (saisie === null) return;
                const url = saisie.trim();
                if (!/^https?:\/\/[^\s()<>"]+$/.test(url)) {
                    window.alert('Adresse invalide : elle doit commencer par https:// et ne pas contenir d\'espace.');
                    return;
                }
                const debut = ta.selectionStart, fin = ta.selectionEnd;
                const texte = ta.value.slice(debut, fin) || 'texte du lien';
                const insertion = '[' + texte + '](' + url + ')';
                ta.value = ta.value.slice(0, debut) + insertion + ta.value.slice(fin);
                ta.focus();
                ta.selectionStart = debut;
                ta.selectionEnd = debut + insertion.length;
                autoGrow(ta);
            });
        });

        // ── Insertion d'une photo pour illustrer un paragraphe ──
        document.querySelectorAll('.nl-photo-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const ta = toolbarTarget(btn);
                openPicker(url => insertAtCursor(ta, '\n\n![](' + url + ')\n\n'));
            });
        });

        // ── Sélecteur d'image (galerie) ──
        const imgInput = document.getElementById('nl-une-image');
        const thumb    = document.getElementById('nl-image-thumb');
        const picker   = document.getElementById('nl-picker');
        const grid     = document.getElementById('nl-picker-grid');
        const pickerQ  = document.getElementById('nl-picker-q');
        let photos = null;
        let pickerCallback = null;

        function showThumb() {
            const v = imgInput.value.trim();
            if (!v) { thumb.style.display = 'none'; thumb.removeAttribute('src'); return; }
            thumb.src = v;
            thumb.style.display = '';
        }
        imgInput.addEventListener('input', showThumb);
        showThumb();

        function renderPhotos() {
            const q = pickerQ.value.trim().toLowerCase();
            const list = (photos || []).filter(p => !q || p.alt.toLowerCase().includes(q));
            grid.innerHTML = '';
            if (list.length === 0) {
                grid.innerHTML = '<p class="nl-picker-empty">Aucune photo trouvée.</p>';
                return;
            }
            list.forEach(p => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'nl-picker-item';
                b.title = p.alt || p.url;
                const img = document.createElement('img');
                img.src = p.url;
                img.alt = p.alt || '';
                img.loading = 'lazy';
                b.appendChild(img);
                b.addEventListener('click', () => {
                    if (pickerCallback) pickerCallback(p.url);
                    closePicker();
                });
                grid.appendChild(b);
            });
        }

        async function openPicker(onPick) {
            pickerCallback = onPick;
            picker.classList.add('open');
            pickerQ.value = '';
            if (photos === null) {
                grid.innerHTML = '<p class="nl-picker-empty">Chargement…</p>';
                try {
                    const res  = await fetch('/php/newsletter/images.php');
                    const json = await res.json();
                    if (!json.success) throw new Error(json.error);
                    photos = json.photos;
                } catch (err) {
                    photos = [];
                    grid.innerHTML = '<p class="nl-picker-empty">Impossible de charger la galerie.</p>';
                    return;
                }
            }
            renderPhotos();
            pickerQ.focus();
        }
        window.closePicker = function () { picker.classList.remove('open'); pickerCallback = null; };
        document.getElementById('nl-pick-btn').addEventListener('click', () => openPicker(url => { imgInput.value = url; showThumb(); }));

        const pickerUploadBtn  = document.getElementById('nl-picker-upload-btn');
        const pickerUploadFile = document.getElementById('nl-picker-upload-file');
        pickerUploadBtn.addEventListener('click', () => pickerUploadFile.click());
        pickerUploadFile.addEventListener('change', async () => {
            const file = pickerUploadFile.files[0];
            if (!file) return;
            pickerUploadBtn.disabled = true;
            pickerUploadBtn.textContent = 'Import…';
            try {
                const fd = new FormData();
                fd.append('image', file);
                const res  = await fetch('/php/newsletter/upload_image.php', { method: 'POST', body: fd });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Erreur lors de l\'import');
                if (pickerCallback) pickerCallback(json.url);
                closePicker();
            } catch (err) {
                window.alert(err.message);
            } finally {
                pickerUploadBtn.disabled = false;
                pickerUploadBtn.textContent = '📁 Importer';
                pickerUploadFile.value = '';
            }
        });

        const uploadBtn   = document.getElementById('nl-upload-btn');
        const uploadFile  = document.getElementById('nl-upload-file');
        const uploadInfo  = document.getElementById('nl-upload-status');
        uploadBtn.addEventListener('click', () => uploadFile.click());
        uploadFile.addEventListener('change', async () => {
            const file = uploadFile.files[0];
            if (!file) return;
            uploadBtn.disabled = true;
            uploadInfo.textContent = 'Import de l\'image en cours…';
            try {
                const fd = new FormData();
                fd.append('image', file);
                const res  = await fetch('/php/newsletter/upload_image.php', { method: 'POST', body: fd });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Erreur lors de l\'import');
                imgInput.value = json.url;
                showThumb();
                uploadInfo.textContent = '✓ Image importée. Elle sera incluse dans la newsletter.';
            } catch (err) {
                uploadInfo.textContent = err.message;
            } finally {
                uploadBtn.disabled = false;
                uploadFile.value = '';
            }
        });
        pickerQ.addEventListener('input', renderPhotos);

        const btnTest = document.getElementById('nl-test-btn');
        btnTest.addEventListener('click', async () => {
            if (!form.reportValidity()) return;
            btnTest.disabled = true;
            setStatus('Envoi du test…');
            try {
                const res  = await fetch('/php/newsletter/send_test.php', { method: 'POST', body: new FormData(form) });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Erreur lors de l\'envoi du test');
                setStatus('✓ Test envoyé à ' + json.email + '. Vérifiez votre boîte (et vos spams).', 'ok');
            } catch (err) {
                setStatus(err.message, 'err');
            } finally {
                btnTest.disabled = false;
            }
        });

        btnSend.addEventListener('click', async () => {
            if (!form.reportValidity()) return;
            if (nbDest === 0) { setStatus('Aucun adhérent abonné à qui envoyer.', 'err'); return; }
            if (!confirm('Envoyer cette newsletter à ' + nbDest + ' adhérent(s) ? Cette action est irréversible.')) return;
            btnSend.disabled = true;
            btnSend.textContent = 'Envoi en cours…';
            setStatus('Envoi en cours, merci de patienter…');
            try {
                const res  = await fetch('/php/newsletter/send.php', { method: 'POST', body: new FormData(form) });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Erreur lors de l\'envoi');
                setStatus('✓ Newsletter envoyée à ' + json.envoyes + ' adhérent(s)' + (json.ignores ? ' (' + json.ignores + ' non envoyé(s))' : '') + '.', 'ok');
                form.reset();
                idInput.value = '';
                showThumb();
                resetScheduleField();
                growAllTextareas();
                loadDrafts();
            } catch (err) {
                setStatus(err.message, 'err');
            } finally {
                btnSend.disabled = false;
                btnSend.textContent = '📨 Envoyer à ' + nbDest + ' adhérent' + (nbDest > 1 ? 's' : '');
            }
        });

        // ── Brouillons & envoi programmé ──
        function resetScheduleField() {
            scheduleField.style.display = 'none';
            scheduleInput.value = '';
            btnSchedule.textContent = "📅 Programmer l'envoi";
        }

        btnDraft.addEventListener('click', async () => {
            if (!form.reportValidity()) return;
            btnDraft.disabled = true;
            setStatus('Enregistrement du brouillon…');
            try {
                const fd = new FormData(form);
                fd.set('mode', 'brouillon');
                const res  = await fetch('/php/newsletter/draft_save.php', { method: 'POST', body: fd });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Erreur');
                idInput.value = json.id;
                setStatus('✓ Brouillon enregistré.', 'ok');
                loadDrafts();
            } catch (err) {
                setStatus(err.message, 'err');
            } finally {
                btnDraft.disabled = false;
            }
        });

        btnSchedule.addEventListener('click', async () => {
            if (scheduleField.style.display === 'none') {
                scheduleField.style.display = '';
                btnSchedule.textContent = '✅ Confirmer la programmation';
                scheduleInput.focus();
                return;
            }
            if (!form.reportValidity()) return;
            if (!scheduleInput.value) { setStatus('Choisissez une date et une heure.', 'err'); return; }
            btnSchedule.disabled = true;
            setStatus('Programmation en cours…');
            try {
                const fd = new FormData(form);
                fd.set('mode', 'programmee');
                const res  = await fetch('/php/newsletter/draft_save.php', { method: 'POST', body: fd });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Erreur');
                idInput.value = json.id;
                setStatus('✓ Envoi programmé.', 'ok');
                resetScheduleField();
                loadDrafts();
            } catch (err) {
                setStatus(err.message, 'err');
            } finally {
                btnSchedule.disabled = false;
            }
        });

        function escapeHtml(s) {
            const div = document.createElement('div');
            div.textContent = s || '';
            return div.innerHTML;
        }

        function fmtDate(s) {
            if (!s) return '';
            const d = new Date(s.replace(' ', 'T'));
            if (isNaN(d.getTime())) return s;
            return d.toLocaleString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
        }

        const draftsTable = document.getElementById('nl-drafts-table');
        const draftsEmpty = document.getElementById('nl-drafts-empty');
        const draftsTbody = document.getElementById('nl-drafts-tbody');

        async function loadDraftIntoForm(id) {
            setStatus('Chargement…');
            try {
                const res  = await fetch('/php/newsletter/draft_load.php?id=' + encodeURIComponent(id));
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Erreur');
                const c = json.content || {};
                idInput.value = json.id;
                form.titre.value = c.titre || '';
                form.intro.value = c.intro || '';
                form.une_titre.value = c.une_titre || '';
                form.une_texte.value = c.une_texte || '';
                form.une_image.value = c.une_image || '';
                form.show_events.checked = !!c.show_events;
                form.conclusion.value = c.conclusion || '';
                showThumb();
                growAllTextareas();
                if (json.statut === 'programmee' && json.scheduled_at) {
                    scheduleField.style.display = '';
                    btnSchedule.textContent = '✅ Confirmer la programmation';
                    scheduleInput.value = json.scheduled_at.slice(0, 16).replace(' ', 'T');
                } else {
                    resetScheduleField();
                }
                setStatus('✓ Brouillon chargé dans le formulaire.', 'ok');
                form.scrollIntoView({ behavior: 'smooth' });
            } catch (err) {
                setStatus(err.message, 'err');
            }
        }

        async function deleteDraft(id) {
            if (!confirm('Supprimer ce brouillon ?')) return;
            try {
                const fd = new FormData();
                fd.set('id', id);
                const res  = await fetch('/php/newsletter/draft_delete.php', { method: 'POST', body: fd });
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Erreur');
                if (idInput.value === String(id)) idInput.value = '';
                loadDrafts();
            } catch (err) {
                setStatus(err.message, 'err');
            }
        }

        async function loadDrafts() {
            try {
                const res  = await fetch('/php/newsletter/drafts_list.php');
                const json = await res.json();
                if (!json.success) throw new Error(json.error || 'Erreur');
                const items = json.items || [];
                if (items.length === 0) {
                    draftsTable.style.display = 'none';
                    draftsEmpty.style.display = '';
                    return;
                }
                draftsEmpty.style.display = 'none';
                draftsTable.style.display = '';
                draftsTbody.innerHTML = '';
                items.forEach(it => {
                    const tr = document.createElement('tr');
                    const badge = it.statut === 'programmee'
                        ? '<span class="badge badge--programmee">Programmée le ' + fmtDate(it.scheduled_at) + '</span>'
                        : '<span class="badge badge--brouillon">Brouillon</span>';
                    tr.innerHTML =
                        '<td data-label="Titre">' + escapeHtml(it.titre) + '</td>' +
                        '<td data-label="Statut">' + badge + '</td>' +
                        '<td data-label="Dernière modification">' + fmtDate(it.updated_at) + '</td>' +
                        '<td data-label="Actions"></td>';
                    const actionsTd = tr.lastElementChild;
                    const editBtn = document.createElement('button');
                    editBtn.type = 'button';
                    editBtn.className = 'nl-btn nl-btn--ghost';
                    editBtn.textContent = '✏️ Reprendre';
                    editBtn.addEventListener('click', () => loadDraftIntoForm(it.id));
                    const delBtn = document.createElement('button');
                    delBtn.type = 'button';
                    delBtn.className = 'nl-btn nl-btn--ghost';
                    delBtn.textContent = '🗑 Supprimer';
                    delBtn.addEventListener('click', () => deleteDraft(it.id));
                    actionsTd.appendChild(editBtn);
                    actionsTd.appendChild(delBtn);
                    draftsTbody.appendChild(tr);
                });
            } catch (err) {
                draftsEmpty.textContent = 'Impossible de charger la liste.';
                draftsEmpty.style.display = '';
                draftsTable.style.display = 'none';
            }
        }

        loadDrafts();
    })();
    </script>
</body>
</html>
