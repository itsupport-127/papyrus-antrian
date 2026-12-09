{{-- Chat staf: bubble yang bisa dipindah, klik -> jendela chat kecil (minimize / maximize / close).
     Teks + emoji saja, tanpa media. Data lewat ChatController; live lewat Reverb, cadangan polling. --}}
<div id="chat-root" class="print:hidden"
     data-state-url="{{ route('chat.state') }}"
     data-messages-url="{{ route('chat.messages', ['channel' => '__CH__']) }}"
     data-send-url="{{ route('chat.send', ['channel' => '__CH__']) }}"
     data-read-url="{{ route('chat.read', ['channel' => '__CH__']) }}"
     data-delete-url="{{ route('chat.destroy', ['message' => '__ID__']) }}"
     data-hide-url="{{ route('chat.hide', ['message' => '__ID__']) }}"
     data-csrf="{{ csrf_token() }}"
     data-is-admin="{{ auth()->user()->isAdmin() ? '1' : '0' }}"></div>

@verbatim
<style>
#chat-root{position:fixed;inset:0;pointer-events:none;z-index:45;font-family:inherit}
#chat-root *{box-sizing:border-box}
#chat-root .cw-bubble{position:fixed;width:56px;height:56px;border-radius:9999px;border:0;cursor:grab;pointer-events:auto;color:#fff;
  background:linear-gradient(135deg,#a78bda,#e29ab4);box-shadow:0 6px 20px rgba(80,50,120,.35);display:flex;align-items:center;justify-content:center;touch-action:none;user-select:none}
#chat-root .cw-bubble:active{cursor:grabbing}
#chat-root .cw-bubble.pulse{animation:cwpulse .9s ease 2}
@keyframes cwpulse{0%,100%{transform:scale(1)}50%{transform:scale(1.15)}}
#chat-root .cw-badge{position:absolute;top:-4px;right:-4px;min-width:20px;height:20px;padding:0 5px;border-radius:9999px;background:#7c3aed;color:#fff;font-size:11px;font-weight:700;display:none;align-items:center;justify-content:center;border:2px solid #fff}
#chat-root .cw-badge.show{display:flex}
#chat-root .cw-badge.mention{background:#dc2626}
#chat-root .cw-panel{position:fixed;pointer-events:auto;display:none;flex-direction:column;background:#fff;color:#0f172a;border:1px solid #e2e8f0;border-radius:14px;box-shadow:0 14px 40px rgba(15,23,42,.28);overflow:hidden}
#chat-root .cw-panel.show{display:flex}
#chat-root .cw-head{display:flex;align-items:center;gap:6px;padding:8px 10px;background:linear-gradient(135deg,#a78bda,#e29ab4);color:#fff;cursor:move;user-select:none;touch-action:none}
#chat-root .cw-title{flex:1;font-weight:700;font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
#chat-root .cw-hbtn{width:28px;height:28px;border:0;border-radius:8px;background:rgba(255,255,255,.18);color:#fff;cursor:pointer;font-size:14px;line-height:1;display:flex;align-items:center;justify-content:center}
#chat-root .cw-hbtn:hover{background:rgba(255,255,255,.32)}
#chat-root .cw-hunread{background:#dc2626;border-radius:9999px;font-size:11px;font-weight:700;padding:1px 7px;display:none}
#chat-root .cw-panel.min .cw-hunread.show{display:inline-block}
#chat-root .cw-panel.min .cw-main{display:none}
#chat-root .cw-main{display:flex;flex-direction:column;flex:1;min-height:0}
#chat-root .cw-tabs{display:flex;gap:4px;padding:6px 8px;border-bottom:1px solid #e2e8f0;overflow-x:auto;background:#f8fafc}
#chat-root .cw-tab{border:0;background:transparent;border-radius:9999px;padding:4px 10px;font-size:12px;font-weight:600;color:#475569;cursor:pointer;white-space:nowrap;display:flex;gap:5px;align-items:center}
#chat-root .cw-tab.active{background:#ede9fe;color:#6d28d9}
#chat-root .cw-tab i{font-style:normal;background:#7c3aed;color:#fff;border-radius:9999px;font-size:10px;padding:0 5px;min-width:16px;text-align:center}
#chat-root .cw-tab i.m{background:#dc2626}
#chat-root .cw-list{flex:1;min-height:0;overflow-y:auto;padding:10px;background:#f1f5f9;display:flex;flex-direction:column;gap:6px}
#chat-root .cw-empty{margin:auto;font-size:13px;color:#94a3b8;text-align:center;padding:20px}
#chat-root .cw-date{align-self:center;font-size:11px;color:#64748b;background:#e2e8f0;border-radius:9999px;padding:2px 10px;margin:4px 0}
#chat-root .cw-row{display:flex;gap:6px;align-items:flex-end;max-width:92%}
#chat-root .cw-row.mine{align-self:flex-end;flex-direction:row-reverse}
#chat-root .cw-av{flex:none;width:26px;height:26px;border-radius:9999px;background:#c4b5fd;color:#4c1d95;font-size:10px;font-weight:700;display:flex;align-items:center;justify-content:center;overflow:hidden}
#chat-root .cw-av img{width:100%;height:100%;object-fit:cover}
#chat-root .cw-msg{position:relative;background:#fff;border-radius:12px 12px 12px 3px;padding:6px 9px;font-size:13.5px;line-height:1.35;box-shadow:0 1px 1px rgba(0,0,0,.08);min-width:60px;max-width:100%}
#chat-root .cw-row.mine .cw-msg{background:#ddd6fe;border-radius:12px 12px 3px 12px}
#chat-root .cw-msg.hl{box-shadow:0 0 0 2px #f59e0b}
#chat-root .cw-name{font-size:11.5px;font-weight:700;margin-bottom:1px}
#chat-root .cw-text{white-space:pre-wrap;word-break:break-word;overflow-wrap:anywhere}
#chat-root .cw-text.del{font-style:italic;color:#94a3b8}
#chat-root .cw-meta{display:flex;justify-content:flex-end;gap:4px;font-size:10px;color:#64748b;margin-top:2px}
#chat-root .cw-tick.read{color:#2563eb}
#chat-root .cw-quote{border-left:3px solid #8b5cf6;background:rgba(139,92,246,.1);border-radius:6px;padding:3px 6px;margin-bottom:4px;font-size:12px;color:#475569;cursor:pointer}
#chat-root .cw-quote b{display:block;font-size:11px;color:#6d28d9}
#chat-root .cw-mention{color:#6d28d9;font-weight:700}
#chat-root .cw-mention.me{background:#fde68a;color:#78350f;border-radius:4px;padding:0 2px}
#chat-root .cw-acts{position:absolute;top:-12px;right:6px;display:none;gap:2px;background:#fff;border:1px solid #e2e8f0;border-radius:8px;padding:1px 2px;box-shadow:0 2px 6px rgba(0,0,0,.12)}
#chat-root .cw-row.mine .cw-acts{right:auto;left:6px}
#chat-root .cw-msg:hover .cw-acts{display:flex}
#chat-root .cw-acts button{border:0;background:transparent;cursor:pointer;font-size:13px;padding:1px 4px;border-radius:6px}
#chat-root .cw-acts button:hover{background:#f1f5f9}
@media (hover:none){#chat-root .cw-acts{display:flex;position:static;border:0;box-shadow:none;background:transparent;padding:0;margin-top:2px;justify-content:flex-end}}
#chat-root .cw-reply{display:none;align-items:center;gap:6px;padding:5px 10px;border-top:1px solid #e2e8f0;background:#faf5ff;font-size:12px;color:#475569}
#chat-root .cw-reply.show{display:flex}
#chat-root .cw-reply span{flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
#chat-root .cw-reply button{border:0;background:transparent;cursor:pointer;font-size:14px;color:#64748b}
#chat-root .cw-comp{position:relative;display:flex;gap:6px;align-items:flex-end;padding:8px;border-top:1px solid #e2e8f0;background:#fff}
#chat-root .cw-input{flex:1;resize:none;border:1px solid #cbd5e1;border-radius:12px;padding:7px 10px;font:inherit;font-size:14px;max-height:96px;outline:none;background:#fff;color:#0f172a}
#chat-root .cw-input:focus{border-color:#8b5cf6}
#chat-root .cw-ibtn{flex:none;width:36px;height:36px;border:0;border-radius:9999px;cursor:pointer;font-size:18px;background:#f1f5f9;display:flex;align-items:center;justify-content:center}
#chat-root .cw-send{background:#7c3aed;color:#fff;font-size:15px}
#chat-root .cw-send:disabled{opacity:.5;cursor:default}
#chat-root .cw-pop{position:absolute;left:8px;right:8px;bottom:100%;margin-bottom:4px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;box-shadow:0 8px 24px rgba(15,23,42,.2);display:none;z-index:2}
#chat-root .cw-pop.show{display:block}
#chat-root .cw-emoji{padding:8px;grid-template-columns:repeat(8,1fr);gap:2px}
#chat-root .cw-emoji.show{display:grid}
#chat-root .cw-emoji button{border:0;background:transparent;font-size:20px;cursor:pointer;border-radius:8px;padding:3px 0}
#chat-root .cw-emoji button:hover{background:#f1f5f9}
#chat-root .cw-ment{max-height:180px;overflow-y:auto;padding:4px}
#chat-root .cw-ment button{display:flex;width:100%;gap:8px;align-items:center;border:0;background:transparent;text-align:left;padding:6px 8px;border-radius:8px;cursor:pointer;font-size:13px;color:#0f172a}
#chat-root .cw-ment button.on,#chat-root .cw-ment button:hover{background:#ede9fe}
#chat-root .cw-ment small{color:#64748b;margin-left:auto}
.dark #chat-root .cw-panel{background:#1e293b;color:#e2e8f0;border-color:#334155}
.dark #chat-root .cw-tabs{background:#0f172a;border-color:#334155}
.dark #chat-root .cw-tab{color:#cbd5e1}
.dark #chat-root .cw-tab.active{background:#4c1d95;color:#ede9fe}
.dark #chat-root .cw-list{background:#0f172a}
.dark #chat-root .cw-date{background:#334155;color:#cbd5e1}
.dark #chat-root .cw-msg{background:#1e293b;box-shadow:none;border:1px solid #334155}
.dark #chat-root .cw-row.mine .cw-msg{background:#4c1d95;border-color:#5b21b6}
.dark #chat-root .cw-meta{color:#94a3b8}
.dark #chat-root .cw-quote{color:#cbd5e1}
.dark #chat-root .cw-quote b,.dark #chat-root .cw-mention{color:#c4b5fd}
.dark #chat-root .cw-comp,.dark #chat-root .cw-pop{background:#1e293b;border-color:#334155}
.dark #chat-root .cw-input{background:#0f172a;color:#e2e8f0;border-color:#475569}
.dark #chat-root .cw-ibtn{background:#334155;color:#e2e8f0}
.dark #chat-root .cw-send{background:#7c3aed}
.dark #chat-root .cw-reply{background:#1e1b4b;border-color:#334155;color:#cbd5e1}
.dark #chat-root .cw-acts{background:#1e293b;border-color:#334155}
.dark #chat-root .cw-ment button{color:#e2e8f0}
.dark #chat-root .cw-ment button.on,.dark #chat-root .cw-ment button:hover{background:#4c1d95}
#chat-root .cw-del{position:absolute;z-index:5;right:0;top:100%;margin-top:2px;min-width:170px;background:#fff;border:1px solid #e2e8f0;border-radius:10px;box-shadow:0 8px 24px rgba(15,23,42,.25);padding:4px}
#chat-root .cw-del button{display:block;width:100%;text-align:left;border:0;background:transparent;padding:7px 10px;border-radius:8px;font-size:13px;cursor:pointer;color:#0f172a}
#chat-root .cw-del button:hover{background:#f1f5f9}
#chat-root .cw-del button.danger{color:#dc2626}
.dark #chat-root .cw-del{background:#1e293b;border-color:#334155}
.dark #chat-root .cw-del button{color:#e2e8f0}
.dark #chat-root .cw-del button:hover{background:#334155}
@media print{#chat-root{display:none}}
</style>

<script>
(function () {
    'use strict';
    var root = document.getElementById('chat-root');
    if (!root || root.dataset.ready) return;
    root.dataset.ready = '1';

    var URLS = { state: root.dataset.stateUrl, messages: root.dataset.messagesUrl, send: root.dataset.sendUrl, read: root.dataset.readUrl, del: root.dataset.deleteUrl, hide: root.dataset.hideUrl };
    var CSRF = root.dataset.csrf, IS_ADMIN = root.dataset.isAdmin === '1';
    var EMOJIS = '😀 😁 😂 🤣 😊 😍 😘 😎 🤔 😅 😭 😡 👍 👎 👌 🙏 👏 🙌 💪 🔥 ✨ 🎉 ❤️ 💔 ✅ ❌ ⚠️ ❓ ⏰ 📷 📸 🖼️ 🧾 💰 ☕ 🍽️ 🚶 🏃 👋 🤝 😴 🥳 😇 🙈 😬 🤗 😉 🙂'.split(' ');
    var NAME_COLORS = ['#b45309', '#0f766e', '#1d4ed8', '#9d174d', '#6d28d9', '#b91c1c', '#047857', '#7e22ce'];

    var state = null, channel = null, mode = 'closed', ui = load();
    var msgs = [], renderedSig = '', lastReadSent = {}, replyTo = null, sending = false, prevTotal = null;
    var mentionState = { open: false, items: [], index: 0, start: 0 };

    function load() { try { return JSON.parse(localStorage.getItem('chatUI')) || {}; } catch (e) { return {}; } }
    function save() { try { localStorage.setItem('chatUI', JSON.stringify(ui)); } catch (e) {} }
    function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }
    function url(tpl, k, v) { return tpl.replace(k, encodeURIComponent(v)); }
    function api(u, opt) {
        opt = opt || {};
        opt.credentials = 'same-origin';
        opt.headers = Object.assign({ 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, opt.headers || {});
        if (opt.method && opt.method !== 'GET') opt.headers['X-CSRF-TOKEN'] = CSRF;
        return fetch(u, opt).then(function (r) { if (!r.ok) throw r; return r.json(); });
    }
    function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }
    function isMobile() { return window.innerWidth < 640; }
    function colorFor(id) { return NAME_COLORS[id % NAME_COLORS.length]; }

    // ---------- DOM ----------
    var bubble = el('button', 'cw-bubble'); bubble.type = 'button'; bubble.setAttribute('aria-label', 'Buka chat staf');
    bubble.innerHTML = '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.6 8.6 0 0 1-3.8-.9L3 20l1.1-4.9A8.4 8.4 0 0 1 3 11.5 8.5 8.5 0 0 1 12 3a8.4 8.4 0 0 1 9 8.5z"/></svg>';
    var badge = el('span', 'cw-badge'); bubble.appendChild(badge);

    var panel = el('div', 'cw-panel');
    var head = el('div', 'cw-head');
    var title = el('div', 'cw-title', 'Chat Staf');
    var hUnread = el('span', 'cw-hunread');
    var bMin = el('button', 'cw-hbtn', '—'); bMin.type = 'button'; bMin.title = 'Perkecil';
    var bMax = el('button', 'cw-hbtn', '▢'); bMax.type = 'button'; bMax.title = 'Perbesar';
    var bClose = el('button', 'cw-hbtn', '✕'); bClose.type = 'button'; bClose.title = 'Tutup';
    head.append(title, hUnread, bMin, bMax, bClose);

    var main = el('div', 'cw-main');
    var tabs = el('div', 'cw-tabs');
    var list = el('div', 'cw-list');
    var replyBar = el('div', 'cw-reply'); var replyTxt = el('span'); var replyX = el('button', null, '✕'); replyX.type = 'button'; replyBar.append(replyTxt, replyX);
    var comp = el('div', 'cw-comp');
    var emojiPop = el('div', 'cw-pop cw-emoji');
    EMOJIS.forEach(function (e) { var b = el('button', null, e); b.type = 'button'; b.addEventListener('click', function () { insertAtCaret(e); }); emojiPop.appendChild(b); });
    var mentPop = el('div', 'cw-pop cw-ment');
    var bEmoji = el('button', 'cw-ibtn', '😊'); bEmoji.type = 'button'; bEmoji.title = 'Emoji';
    var input = el('textarea', 'cw-input'); input.rows = 1; input.maxLength = 1000; input.placeholder = 'Tulis pesan… (@ untuk tag)';
    var bSend = el('button', 'cw-ibtn cw-send', '➤'); bSend.type = 'button'; bSend.title = 'Kirim';
    comp.append(emojiPop, mentPop, bEmoji, input, bSend);
    main.append(tabs, list, replyBar, comp);
    panel.append(head, main);
    root.append(bubble, panel);

    // ---------- posisi & drag ----------
    function bubblePos() {
        var p = ui.bubble || { x: window.innerWidth - 76, y: window.innerHeight - 96 };
        return { x: clamp(p.x, 4, window.innerWidth - 60), y: clamp(p.y, 4, window.innerHeight - 60) };
    }
    function placeBubble() { var p = bubblePos(); bubble.style.left = p.x + 'px'; bubble.style.top = p.y + 'px'; }
    function panelSize() {
        if (isMobile()) return { w: window.innerWidth - 16, h: mode === 'min' ? 46 : Math.round(window.innerHeight * 0.72) };
        if (mode === 'max') return { w: Math.min(920, window.innerWidth - 40), h: Math.min(Math.round(window.innerHeight * 0.82), 780) };
        return { w: 340, h: mode === 'min' ? 46 : 470 };
    }
    function placePanel() {
        var s = panelSize();
        panel.style.width = s.w + 'px'; panel.style.height = s.h + 'px';
        var x, y;
        if (isMobile()) { x = 8; y = window.innerHeight - s.h - 8; }
        else if (mode === 'max') { x = Math.round((window.innerWidth - s.w) / 2); y = Math.round((window.innerHeight - s.h) / 2); }
        else {
            var p = ui.panel;
            if (!p) { var b = bubblePos(); p = { x: b.x + 56 - s.w, y: b.y - s.h - 10 }; if (p.y < 8) p.y = b.y + 66; }
            x = clamp(p.x, 4, Math.max(4, window.innerWidth - s.w - 4));
            y = clamp(p.y, 4, Math.max(4, window.innerHeight - Math.min(s.h, 80) - 4));
        }
        panel.style.left = x + 'px'; panel.style.top = y + 'px';
    }
    function drag(handle, getPos, setPos, onClick) {
        var sx, sy, ox, oy, moved, down = false;
        handle.addEventListener('pointerdown', function (e) {
            if (e.target.closest && e.target.closest('.cw-hbtn')) return;
            if (isMobile() && handle === head) return;
            down = true; moved = false; sx = e.clientX; sy = e.clientY; var p = getPos(); ox = p.x; oy = p.y;
            try { handle.setPointerCapture(e.pointerId); } catch (x) {}
        });
        handle.addEventListener('pointermove', function (e) {
            if (!down) return;
            var dx = e.clientX - sx, dy = e.clientY - sy;
            if (!moved && Math.abs(dx) + Math.abs(dy) < 6) return;
            moved = true; setPos(ox + dx, oy + dy);
        });
        function up() { if (!down) return; down = false; if (!moved && onClick) onClick(); else if (moved) save(); }
        handle.addEventListener('pointerup', up);
        handle.addEventListener('pointercancel', function () { down = false; });
    }
    drag(bubble, bubblePos, function (x, y) { ui.bubble = { x: clamp(x, 4, window.innerWidth - 60), y: clamp(y, 4, window.innerHeight - 60) }; placeBubble(); }, function () { setMode('open'); });
    drag(head, function () { return { x: parseInt(panel.style.left, 10) || 0, y: parseInt(panel.style.top, 10) || 0 }; }, function (x, y) {
        if (mode === 'max') return;
        var s = panelSize();
        ui.panel = { x: clamp(x, 4, window.innerWidth - s.w - 4), y: clamp(y, 4, window.innerHeight - 50) };
        placePanel();
    });
    window.addEventListener('resize', function () { placeBubble(); if (mode !== 'closed') placePanel(); });

    // ---------- mode ----------
    function setMode(m) {
        mode = m; ui.mode = m === 'closed' ? 'closed' : (m === 'max' ? 'open' : m); save();
        bubble.style.display = m === 'closed' ? 'flex' : 'none';
        panel.classList.toggle('show', m !== 'closed');
        panel.classList.toggle('min', m === 'min');
        bMax.textContent = m === 'max' ? '❐' : '▢'; bMax.title = m === 'max' ? 'Kembalikan' : 'Perbesar';
        if (m !== 'closed') { placePanel(); if (m !== 'min') { refreshMessages(true); setTimeout(function () { input.focus(); }, 50); } }
        closePops();
    }
    bMin.addEventListener('click', function () { setMode(mode === 'min' ? 'open' : 'min'); });
    bMax.addEventListener('click', function () { setMode(mode === 'max' ? 'open' : 'max'); });
    bClose.addEventListener('click', function () { setMode('closed'); });
    head.addEventListener('dblclick', function (e) { if (!(e.target.closest && e.target.closest('.cw-hbtn'))) setMode(mode === 'min' ? 'open' : 'min'); });
    head.addEventListener('click', function (e) { if (mode === 'min' && !(e.target.closest && e.target.closest('.cw-hbtn'))) setMode('open'); });

    // ---------- state (kanal, belum dibaca) ----------
    function refreshState() {
        return api(URLS.state).then(function (s) {
            state = s;
            if (!channel || !s.channels.some(function (c) { return c.key === channel; })) channel = (ui.channel && s.channels.some(function (c) { return c.key === ui.channel; })) ? ui.channel : (s.channels[0] && s.channels[0].key);
            renderTabs(); renderBadge();
            if (prevTotal !== null && s.total_unread > prevTotal) { bubble.classList.remove('pulse'); void bubble.offsetWidth; bubble.classList.add('pulse'); if (s.has_mention) beep(); }
            prevTotal = s.total_unread;
        }).catch(function () {});
    }
    function renderBadge() {
        var n = state ? state.total_unread : 0;
        badge.textContent = n > 99 ? '99+' : n; badge.classList.toggle('show', n > 0); badge.classList.toggle('mention', !!(state && state.has_mention));
        hUnread.textContent = n > 99 ? '99+' : n; hUnread.classList.toggle('show', n > 0);
    }
    function renderTabs() {
        tabs.innerHTML = '';
        (state ? state.channels : []).forEach(function (c) {
            var b = el('button', 'cw-tab' + (c.key === channel ? ' active' : ''), c.label); b.type = 'button';
            if (c.unread > 0 && c.key !== channel) { var i = el('i', c.mention > 0 ? 'm' : '', c.unread > 99 ? '99+' : c.unread); b.appendChild(i); }
            b.addEventListener('click', function () { channel = c.key; ui.channel = c.key; save(); msgs = []; renderedSig = ''; replyTo = null; renderReply(); renderTabs(); refreshMessages(true); });
            tabs.appendChild(b);
        });
        var c = state && state.channels.filter(function (x) { return x.key === channel; })[0];
        title.textContent = c ? 'Chat · ' + c.label : 'Chat Staf';
    }
    function beep() {
        try { var C = window.AudioContext || window.webkitAudioContext; if (!C) return; var a = new C(), o = a.createOscillator(), g = a.createGain();
            o.type = 'sine'; o.frequency.value = 880; g.gain.value = 0.04; o.connect(g); g.connect(a.destination); o.start(); o.stop(a.currentTime + 0.12); } catch (e) {}
    }

    // ---------- pesan ----------
    function refreshMessages(forceScroll) {
        if (!channel || mode === 'closed') return Promise.resolve();
        var ch = channel;
        return api(url(URLS.messages, '__CH__', ch)).then(function (d) {
            if (ch !== channel) return;
            var sig = JSON.stringify(d.messages);
            msgs = d.messages;
            if (sig !== renderedSig) { renderedSig = sig; renderMessages(forceScroll); }
            markRead(d.last_id);
        }).catch(function () {});
    }
    function markRead(lastId) {
        if (mode === 'closed' || mode === 'min' || document.hidden || !lastId || !channel) return;
        if ((lastReadSent[channel] || 0) >= lastId) return;
        lastReadSent[channel] = lastId;
        api(url(URLS.read, '__CH__', channel), { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ last_id: lastId }) }).then(refreshState).catch(function () {});
    }
    function dayLabel(d) {
        var t = new Date(), pad = function (n) { return (n < 10 ? '0' : '') + n; };
        var today = t.getFullYear() + '-' + pad(t.getMonth() + 1) + '-' + pad(t.getDate());
        var y = new Date(t.getTime() - 86400000), yest = y.getFullYear() + '-' + pad(y.getMonth() + 1) + '-' + pad(y.getDate());
        if (d === today) return 'Hari ini'; if (d === yest) return 'Kemarin';
        var p = d.split('-'); return p[2] + '/' + p[1] + '/' + p[0];
    }
    function knownHandles() {
        var h = {}; if (!state) return h;
        h[state.me.handle] = 'me';
        state.people.forEach(function (p) { h[p.handle] = 'user'; });
        state.groups.forEach(function (g) { h[g.handle] = 'group'; });
        return h;
    }
    function renderBody(container, text) {
        var known = knownHandles(), parts = text.split(/(@[a-zA-Z0-9]+)/g);
        parts.forEach(function (p) {
            var m = /^@([a-zA-Z0-9]+)$/.exec(p), kind = m && known[m[1].toLowerCase()];
            if (kind) { var s = el('span', 'cw-mention' + (kind === 'me' || (kind === 'group') ? ' me' : ''), p); container.appendChild(s); }
            else container.appendChild(document.createTextNode(p));
        });
    }
    function renderMessages(forceScroll) {
        var nearBottom = list.scrollHeight - list.scrollTop - list.clientHeight < 80;
        list.innerHTML = '';
        if (!msgs.length) { list.appendChild(el('div', 'cw-empty', 'Belum ada pesan. Mulai percakapan 👋')); return; }
        var lastDate = null;
        msgs.forEach(function (m) {
            if (m.date !== lastDate) { lastDate = m.date; list.appendChild(el('div', 'cw-date', dayLabel(m.date))); }
            var row = el('div', 'cw-row' + (m.mine ? ' mine' : '')); row.dataset.id = m.id;
            if (!m.mine) {
                var av = el('div', 'cw-av');
                if (m.avatar) { var im = el('img'); im.src = m.avatar; im.alt = ''; im.loading = 'lazy'; av.appendChild(im); } else av.textContent = m.initials;
                row.appendChild(av);
            }
            var bub = el('div', 'cw-msg' + (m.mentions_me ? ' hl' : ''));
            if (!m.mine) { var n = el('div', 'cw-name', m.name); n.style.color = colorFor(m.user_id); bub.appendChild(n); }
            if (m.reply) {
                var q = el('div', 'cw-quote'); q.appendChild(el('b', null, m.reply.name)); q.appendChild(document.createTextNode(m.reply.body));
                q.addEventListener('click', function () { var t = list.querySelector('[data-id="' + m.reply.id + '"]'); if (t) { t.scrollIntoView({ block: 'center', behavior: 'smooth' }); } });
                bub.appendChild(q);
            }
            var tx = el('div', 'cw-text' + (m.deleted ? ' del' : ''));
            if (m.deleted) tx.textContent = '🚫 Pesan ini dihapus'; else renderBody(tx, m.body);
            bub.appendChild(tx);
            var meta = el('div', 'cw-meta'); meta.appendChild(el('span', null, m.time));
            if (m.mine && !m.deleted) meta.appendChild(el('span', 'cw-tick' + (m.read ? ' read' : ''), m.read ? '✓✓' : '✓'));
            bub.appendChild(meta);
            if (!m.deleted) {
                var acts = el('div', 'cw-acts');
                var r = el('button', null, '↩'); r.type = 'button'; r.title = 'Balas';
                r.addEventListener('click', function () { replyTo = m; renderReply(); input.focus(); });
                acts.appendChild(r);
                var d = el('button', null, '🗑'); d.type = 'button'; d.title = 'Hapus';
                d.addEventListener('click', function (ev) { ev.stopPropagation(); openDelMenu(bub, m); });
                acts.appendChild(d);
                bub.appendChild(acts);
            }
            row.appendChild(bub); list.appendChild(row);
        });
        if (forceScroll || nearBottom) list.scrollTop = list.scrollHeight;
    }
    function openDelMenu(bub, m) {
        var old = list.querySelector('.cw-del'); if (old) old.remove();
        var menu = el('div', 'cw-del');
        function item(label, fn, danger) { var b = el('button', danger ? 'danger' : null, label); b.type = 'button'; b.addEventListener('click', function (e) { e.stopPropagation(); menu.remove(); fn(); }); menu.appendChild(b); }
        item('Hapus untuk saya', function () { api(url(URLS.hide, '__ID__', m.id), { method: 'POST' }).then(function () { refreshMessages(); }); });
        if (m.mine || IS_ADMIN) item('Hapus untuk semua', function () { api(url(URLS.del, '__ID__', m.id), { method: 'DELETE' }).then(function () { refreshMessages(); }); }, true);
        item('Batal', function () {});
        bub.appendChild(menu);
    }
    document.addEventListener('click', function () { var o = root.querySelector('.cw-del'); if (o) o.remove(); });
    function renderReply() {
        replyBar.classList.toggle('show', !!replyTo);
        replyTxt.textContent = replyTo ? '↩ ' + replyTo.name + ': ' + (replyTo.body || '').slice(0, 60) : '';
    }
    replyX.addEventListener('click', function () { replyTo = null; renderReply(); });

    // ---------- kirim ----------
    function send() {
        var body = input.value.trim();
        if (!body || sending || !channel) return;
        sending = true; bSend.disabled = true;
        api(url(URLS.send, '__CH__', channel), { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ body: body, reply_to_id: replyTo ? replyTo.id : null }) })
            .then(function () { input.value = ''; autoGrow(); replyTo = null; renderReply(); return refreshMessages(true); })
            .catch(function (r) { if (r && r.status === 429) alert('Terlalu cepat, tunggu sebentar.'); else alert('Pesan gagal terkirim.'); })
            .then(function () { sending = false; bSend.disabled = false; input.focus(); refreshState(); });
    }
    bSend.addEventListener('click', send);
    function autoGrow() { input.style.height = 'auto'; input.style.height = Math.min(input.scrollHeight, 96) + 'px'; }
    function insertAtCaret(t) {
        var s = input.selectionStart, e = input.selectionEnd;
        input.value = input.value.slice(0, s) + t + input.value.slice(e);
        input.selectionStart = input.selectionEnd = s + t.length; autoGrow(); input.focus();
    }
    function closePops() { emojiPop.classList.remove('show'); mentPop.classList.remove('show'); mentionState.open = false; }
    bEmoji.addEventListener('click', function () { var o = !emojiPop.classList.contains('show'); closePops(); emojiPop.classList.toggle('show', o); });

    // ---------- tag @ ----------
    function mentionCandidates(q) {
        q = q.toLowerCase(); var out = [];
        if (!state) return out;
        state.groups.forEach(function (g) { if (g.handle.indexOf(q) === 0) out.push({ handle: g.handle, label: '@' + g.handle, sub: g.label }); });
        state.people.forEach(function (p) { if (p.handle.indexOf(q) === 0 || p.name.toLowerCase().indexOf(q) !== -1) out.push({ handle: p.handle, label: p.name, sub: '@' + p.handle }); });
        return out.slice(0, 8);
    }
    function updateMention() {
        var caret = input.selectionStart, before = input.value.slice(0, caret), m = /(^|\s)@([a-zA-Z0-9]*)$/.exec(before);
        if (!m) { mentPop.classList.remove('show'); mentionState.open = false; return; }
        var items = mentionCandidates(m[2]);
        if (!items.length) { mentPop.classList.remove('show'); mentionState.open = false; return; }
        emojiPop.classList.remove('show');
        mentionState = { open: true, items: items, index: 0, start: caret - m[2].length - 1 };
        renderMention();
    }
    function renderMention() {
        mentPop.innerHTML = '';
        mentionState.items.forEach(function (it, i) {
            var b = el('button', i === mentionState.index ? 'on' : null); b.type = 'button';
            b.appendChild(el('span', null, it.label)); b.appendChild(el('small', null, it.sub));
            b.addEventListener('mousedown', function (e) { e.preventDefault(); pickMention(i); });
            mentPop.appendChild(b);
        });
        mentPop.classList.add('show');
    }
    function pickMention(i) {
        var it = mentionState.items[i]; if (!it) return;
        var caret = input.selectionStart;
        input.value = input.value.slice(0, mentionState.start) + '@' + it.handle + ' ' + input.value.slice(caret);
        input.selectionStart = input.selectionEnd = mentionState.start + it.handle.length + 2;
        mentPop.classList.remove('show'); mentionState.open = false; autoGrow(); input.focus();
    }
    input.addEventListener('input', function () { autoGrow(); updateMention(); });
    input.addEventListener('click', updateMention);
    input.addEventListener('keydown', function (e) {
        if (e.isComposing) return;
        if (mentionState.open) {
            if (e.key === 'ArrowDown') { e.preventDefault(); mentionState.index = (mentionState.index + 1) % mentionState.items.length; renderMention(); return; }
            if (e.key === 'ArrowUp') { e.preventDefault(); mentionState.index = (mentionState.index + mentionState.items.length - 1) % mentionState.items.length; renderMention(); return; }
            if (e.key === 'Enter' || e.key === 'Tab') { e.preventDefault(); pickMention(mentionState.index); return; }
            if (e.key === 'Escape') { e.preventDefault(); closePops(); return; }
        }
        if (e.key === 'Escape') { if (emojiPop.classList.contains('show')) { closePops(); e.preventDefault(); } return; }
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(); }
    });

    // ---------- live: Reverb + polling cadangan ----------
    function onUpdate() { refreshState(); if (mode === 'open' || mode === 'max') refreshMessages(); }
    var echoTries = 0;
    (function bindEcho() {
        if (window.Echo) { try { window.Echo.channel('staff-chat').listen('.chat.updated', onUpdate); } catch (e) {} return; }
        if (++echoTries < 10) setTimeout(bindEcho, 1000);
    })();
    setInterval(function () { if (!document.hidden) refreshState(); }, 15000);
    setInterval(function () { if (!document.hidden && (mode === 'open' || mode === 'max')) refreshMessages(); }, 6000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { refreshState(); if (mode === 'open' || mode === 'max') refreshMessages(); } });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && mode === 'max') setMode('open'); });

    // ---------- start ----------
    placeBubble(); renderReply();
    refreshState().then(function () { setMode(ui.mode === 'open' || ui.mode === 'min' ? ui.mode : 'closed'); });
})();
</script>
@endverbatim
