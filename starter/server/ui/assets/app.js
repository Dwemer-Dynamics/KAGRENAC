/**
 * Behaviour every dashboard page shares: menus, saving forms, action buttons, uploads and Test Chat.
 *
 * Pages stay plain HTML. They say what should happen with data attributes:
 *   form   data-save="address"      send the fields when submitted
 *   button data-post="address"      send data-body (JSON); data-confirm asks first
 *   both   data-then="reload|stay|address"   what happens after success
 *   field  data-type="number|names" how a value is sent; data-group puts it into a nested object
 */
'use strict';

const API = document.body.dataset.api;
const notice = document.getElementById('notice');
let noticeTimer = 0;

/** Shows a short message; failures stay until the next one. */
function tell(text, failed = false) {
    notice.textContent = text;
    notice.classList.toggle('is-error', failed);
    notice.hidden = false;
    clearTimeout(noticeTimer);
    if (!failed) {
        noticeTimer = setTimeout(() => { notice.hidden = true; }, 6000);
    }
}

/** Sends a change to the server and returns its reply, or throws an Error with the server's own words. */
async function send(address, body, type = 'application/json') {
    let reply;
    try {
        const response = await fetch(`${API}/${address}`, {
            method: 'POST',
            headers: {'X-Mod-Request': 'dashboard', 'Content-Type': type},
            body: type === 'application/json' ? JSON.stringify(body) : body,
        });
        reply = await response.json();
    } catch {
        throw new Error('The server did not answer.');
    }
    if (!reply.ok) {
        throw new Error(reply.error.message);
    }
    return reply;
}

/** Collects the fields of a form. Locked and empty number fields are left out, which means "no own value". */
function collect(form) {
    const data = {};
    for (const field of form.elements) {
        if (!field.name) {
            continue;
        }
        let target = data;
        if (field.dataset.group) {
            target = data[field.dataset.group] ??= {};
            (data.names ??= []).push(field.name);
        }
        if (field.disabled || (field.dataset.type === 'number' && field.value === '')) {
            continue;
        }
        target[field.name] = field.type === 'checkbox' ? field.checked
            : field.dataset.type === 'number' ? Number(field.value)
            : field.dataset.type === 'names' ? field.value.split(',').map((name) => name.trim()).filter(Boolean)
            : field.value;
    }
    return data;
}

/** Runs one change while its button is locked, then does what the element's data-then says. */
async function run(element, button, change) {
    button.disabled = true;
    try {
        const reply = await change();
        const then = element.dataset.then;
        // Leaving the page must not ask about changes that were just saved. Other buttons do not save the form.
        if (element.dataset.save) {
            element.classList.remove('is-changed');
        }
        if (then === 'reload' || (then === undefined && element.dataset.post)) {
            location.reload();
        } else if (then && then !== 'stay') {
            location.href = then;
        } else {
            tell(reply.result ?? 'Saved.');
        }
    } catch (error) {
        tell(error.message, true);
    } finally {
        button.disabled = false;
    }
}

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.dataset.save) {
        event.preventDefault();
        run(form, event.submitter ?? form.querySelector('[type=submit]'), () => send(form.dataset.save, collect(form)));
    }
});

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-post]');
    if (button && (!button.dataset.confirm || confirm(button.dataset.confirm))) {
        run(button, button, () => send(button.dataset.post, JSON.parse(button.dataset.body ?? '{}')));
    }
    for (const menu of document.querySelectorAll('.menu[open]')) {
        if (!menu.contains(event.target)) {
            menu.open = false;
        }
    }
});

document.addEventListener('keydown', (event) => {
    const menu = event.key === 'Escape' ? document.querySelector('.menu[open]') : null;
    if (menu) {
        menu.open = false;
        menu.querySelector('summary').focus();
    }
});

document.addEventListener('change', (event) => {
    const field = event.target;
    if (field.dataset.unlocks) {
        document.getElementById(field.dataset.unlocks).disabled = !field.checked;
    }
    if (field.dataset.upload && field.files[0]) {
        const file = field.files[0];
        run(field, field, async () => {
            await send(field.dataset.upload, file, file.type || 'application/octet-stream');
            location.reload();
            return {};
        });
        return;
    }
    field.closest('form[data-save]')?.classList.add('is-changed');
});

addEventListener('beforeunload', (event) => {
    if (document.querySelector('form.is-changed')) {
        event.preventDefault();
    }
});

for (const time of document.querySelectorAll('time[datetime]')) {
    time.textContent = new Date(time.dateTime).toLocaleString(undefined, {dateStyle: 'short', timeStyle: 'medium'});
}

// A link such as /connectors#tts opens the first card of that part.
const target = location.hash ? document.getElementById(location.hash.slice(1)) : null;
if (target?.matches('section')) {
    target.scrollIntoView();
}

const chat = document.getElementById('chat');
if (chat) {
    const lines = document.getElementById('chat-lines');
    const add = (name, text, kind) => {
        const line = document.createElement('li');
        line.className = kind;
        const speaker = document.createElement('strong');
        speaker.textContent = name;
        line.append(speaker, ` ${text}`);
        lines.append(line);
        line.scrollIntoView({block: 'nearest'});
        return line;
    };
    chat.addEventListener('submit', async (event) => {
        event.preventDefault();
        const body = collect(chat);
        const npc = chat.elements.npc_id.selectedOptions[0].textContent;
        add(body.player_name, body.text, 'is-player');
        chat.elements.text.value = '';
        const waiting = add(npc, '…', 'is-npc');
        const button = chat.querySelector('[type=submit]');
        button.disabled = true;
        try {
            const reply = await send('chat', body);
            waiting.remove();
            const actions = reply.actions.map((action) => ` [${action.name}]`).join('');
            add(npc, (reply.text + actions).trim(), 'is-npc');
        } catch (error) {
            waiting.remove();
            tell(error.message, true);
        } finally {
            button.disabled = false;
            chat.elements.text.focus();
        }
    });
}
