function initNav() {
    const navToggle = document.querySelector('.nav-toggle');
    const nav = document.querySelector('.main-nav');
    navToggle?.addEventListener('click', () => {
        const expanded = navToggle.getAttribute('aria-expanded') === 'true';
        navToggle.setAttribute('aria-expanded', String(!expanded));
        nav?.classList.toggle('open');
    });
}

function initRoll() {
    const rollForm = document.querySelector('#roll-form');
    rollForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const submit = rollForm.querySelector('button[type="submit"]');
        const result = document.querySelector('#roll-result');
        submit.disabled = true;
        submit.textContent = 'Calculando...';

        try {
            const response = await fetch(`${window.IMPERIAL_APP_BASE || ''}/api/roll`, {
                method: 'POST',
                body: new FormData(rollForm),
                headers: { 'Accept': 'application/json' },
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.error || 'Falha na rolagem.');
            result.innerHTML = `<div><small>${escapeHtml(data.expression)} • dados: ${data.dice.join(', ')}</small><strong>${data.total}</strong></div>`;
        } catch (error) {
            result.innerHTML = `<small class="roll-error">${escapeHtml(error.message)}</small>`;
        } finally {
            submit.disabled = false;
            submit.textContent = 'Rolar';
        }
    });
}

function initDiceShortcuts() {
    document.querySelectorAll('[data-die]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.querySelector('#dice-expression');
            if (input) input.value = `1d${button.dataset.die}`;
        });
    });
}

function escapeHtml(value) {
    const node = document.createElement('div');
    node.textContent = String(value);
    return node.innerHTML;
}

function initFactionRoles() {
    document.querySelectorAll('[data-faction-role-form]').forEach((form) => {
        const factionSelect = form.querySelector('[data-faction-select]');
        const roleSelect = form.querySelector('[data-role-select]');
        if (!factionSelect || !roleSelect) return;

        const populateRoles = (preserveCurrentRole) => {
            let roles = [];
            const selectedFaction = factionSelect.selectedOptions[0];
            if (selectedFaction?.dataset.roles) {
                try {
                    const parsed = JSON.parse(selectedFaction.dataset.roles);
                    if (Array.isArray(parsed)) roles = parsed;
                } catch (_) {
                    roles = [];
                }
            }
            const currentRole = preserveCurrentRole ? (roleSelect.dataset.currentRole || '') : '';
            roleSelect.replaceChildren(new Option('Selecione uma classe/função', ''));
            roles.forEach((role) => roleSelect.add(new Option(role, role)));
            roleSelect.disabled = roles.length === 0;
            roleSelect.value = roles.includes(currentRole) ? currentRole : '';
            if (!factionSelect.value) roleSelect.disabled = true;
        };

        populateRoles(true);
        factionSelect.addEventListener('change', () => populateRoles(false));
    });
}

function clearPollingTimers() {
    if (window.campaignRollSyncInterval) {
        window.clearInterval(window.campaignRollSyncInterval);
        window.campaignRollSyncInterval = null;
    }
    if (window.characterStatusInterval) {
        window.clearInterval(window.characterStatusInterval);
        window.characterStatusInterval = null;
    }
    if (window.masterSyncInterval) {
        window.clearInterval(window.masterSyncInterval);
        window.masterSyncInterval = null;
    }
}

function isUserEditingForm() {
    const active = document.activeElement;
    if (!active) return false;
    const tag = active.tagName;
    if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') {
        return true;
    }
    return active.isContentEditable === true;
}

function initCharacterPolling() {
    clearPollingTimers();

    const campaignRollSync = document.querySelector('[data-campaign-roll-sync]');
    if (campaignRollSync) {
        const campaignId = campaignRollSync.dataset.campaignId;
        let revision = '';
        window.campaignRollSyncInterval = window.setInterval(async () => {
            if (document.hidden) return;
            try {
                const response = await fetch(`${window.IMPERIAL_APP_BASE || ''}/api/player/character-status?campaign_id=${encodeURIComponent(campaignId)}`, {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store',
                });
                if (!response.ok) return;
                const data = await response.json();
                if (!revision) {
                    revision = data.dice_revision || '';
                    return;
                }
                if (revision !== (data.dice_revision || '') && !isUserEditingForm()) {
                    await spaNavigate(window.location.href, false);
                }
            } catch (_) {
                // Keep the roll terminal usable if polling is temporarily unavailable.
            }
        }, 4000);
    }

    const characterStatus = document.querySelector('[data-character-status]');
    if (characterStatus) {
        const campaignId = characterStatus.dataset.campaignId;
        if (window.characterStatusCampaignId !== campaignId) {
            window.characterStatusCampaignId = campaignId;
            window.characterRevision = '';
            window.woundRevision = '';
            window.secretMessageRevision = '';
        }
        window.characterStatusInterval = window.setInterval(async () => {
            if (document.hidden) return;
            try {
                const response = await fetch(`${window.IMPERIAL_APP_BASE || ''}/api/player/character-status?campaign_id=${encodeURIComponent(campaignId)}`, {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store',
                });
                if (!response.ok) return;
                const data = await response.json();
                if (!data.character) return;
                const characterRevision = data.revision || '';
                const woundRevision = data.wound_revision || '';
                const messageRevision = JSON.stringify(data.secret_messages || []);
                if (!window.characterRevision) {
                    window.characterRevision = characterRevision;
                    window.woundRevision = woundRevision;
                    window.secretMessageRevision = messageRevision;
                    return;
                }
                const changed = characterRevision !== window.characterRevision
                    || woundRevision !== window.woundRevision
                    || messageRevision !== window.secretMessageRevision;
                if (changed && !isUserEditingForm()) {
                    window.characterRevision = characterRevision;
                    window.woundRevision = woundRevision;
                    window.secretMessageRevision = messageRevision;
                    await spaNavigate(window.location.href, false);
                }
            } catch (_) {
                // Keep the current view available if temporary polling fails.
            }
        }, 3000);
    } else {
        window.characterStatusCampaignId = null;
        window.characterRevision = '';
        window.woundRevision = '';
        window.secretMessageRevision = '';
    }

    const masterSync = document.querySelector('[data-campaign-sync]');
    if (masterSync) {
        const campaignId = masterSync.dataset.campaignId;
        let revision = '';
        window.masterSyncInterval = window.setInterval(async () => {
            if (document.hidden) return;
            try {
                const response = await fetch(`${window.IMPERIAL_APP_BASE || ''}/api/admin/campaign-sync?campaign_id=${encodeURIComponent(campaignId)}`, {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store',
                });
                if (!response.ok) return;
                const data = await response.json();
                if (!revision) {
                    revision = data.revision;
                    return;
                }
                if (revision !== data.revision && !isUserEditingForm()) {
                    revision = data.revision;
                    await spaNavigate(window.location.href, false);
                }
            } catch (_) {
                // Keep the master view available if temporary polling fails.
            }
        }, 5000);
    }
}

async function copyText(text) {
    try {
        await navigator.clipboard.writeText(text);
    } catch (_) {
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        textarea.remove();
    }
}

function replacePage(html, url, pushHistory = true) {
    const parsed = new DOMParser().parseFromString(html, 'text/html');
    document.title = parsed.title;
    document.body.innerHTML = parsed.body.innerHTML;
    if (pushHistory) history.pushState({}, '', url);
    initApp();
    window.scrollTo({ top: 0, behavior: 'instant' });
}

async function spaNavigate(url, pushHistory = true) {
    try {
        const response = await fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        if (!response.ok) throw new Error('Falha ao carregar a página.');
        replacePage(await response.text(), response.url || url, pushHistory);
    } catch (_) {
        window.location.href = url;
    }
}

function initSpaLinks() {
    document.querySelectorAll('a[href]').forEach((link) => {
        if (link.dataset.spaBound === 'true') return;
        link.dataset.spaBound = 'true';
        link.addEventListener('click', (event) => {
            if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey
                || event.altKey || link.target === '_blank' || link.hasAttribute('download')) return;
            const url = new URL(link.href, window.location.href);
            if (url.origin !== window.location.origin) return;
            if (url.pathname.endsWith('/admin/records/download')) return;
            event.preventDefault();
            spaNavigate(url.href);
        });
    });
}

function initInviteCopy() {
    document.querySelectorAll('[data-invite-form]').forEach((form) => {
        if (form.dataset.spaBound === 'true') return;
        form.dataset.spaBound = 'true';
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const submit = form.querySelector('button[type="submit"]');
            submit.disabled = true;
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                if (!response.ok) throw new Error('Não foi possível gerar o convite.');
                const html = await response.text();
                const parsed = new DOMParser().parseFromString(html, 'text/html');
                const flash = parsed.querySelector('.flash-success');
                if (flash) {
                    const token = flash.textContent.trim();
                    if (/^[a-f0-9]{32}$/i.test(token)) await copyText(token);
                }
                replacePage(html, response.url || window.location.href);
            } finally {
                submit.disabled = false;
            }
        });
    });

    const successFlash = document.querySelector('.flash-success');
    if (successFlash && /^[a-f0-9]{32}$/i.test(successFlash.textContent.trim())
        && successFlash.dataset.copied !== 'true') {
        successFlash.dataset.copied = 'true';
        copyText(successFlash.textContent.trim());
    }
}

function initApp() {
    initNav();
    initRoll();
    initDiceShortcuts();
    initFactionRoles();
    initCharacterPolling();
    initSpaLinks();
    initInviteCopy();
}

window.addEventListener('popstate', () => spaNavigate(window.location.href, false));
initApp();
