{{-- FR-13 / Figure 4.12: chat widget that opens over any page. --}}
<button type="button" class="chat-fab" id="chatFab" aria-label="Open the Turfz assistant" onclick="TurfzChat.toggle()">
    <i class="bi bi-chat-dots-fill"></i>
</button>

<div class="chat-panel" id="chatPanel" role="dialog" aria-label="Turfz assistant">
    <div class="chat-head">
        <div><strong>Turfz Assistant</strong><br><small class="text-secondary">Availability · prices · bookings</small></div>
        <button type="button" class="btn-close btn-close-white" aria-label="Close" onclick="TurfzChat.toggle()"></button>
    </div>
    <div class="chat-body" id="chatBody" aria-live="polite"></div>
    <form class="chat-input" id="chatForm" autocomplete="off">
        <input type="text" id="chatInput" maxlength="500" placeholder="Ask about free slots, prices…" aria-label="Message">
        <button type="submit" aria-label="Send"><i class="bi bi-send-fill"></i></button>
    </form>
</div>

<script>
    window.TurfzChat = (function() {
        const panel = document.getElementById('chatPanel');
        const body = document.getElementById('chatBody');
        const input = document.getElementById('chatInput');
        const url = @json(route('chatbot.message'));
        const token = document.querySelector('meta[name="csrf-token"]').content;
        const starters = @json(\App\Services\ChatbotService::SUGGESTIONS);
        let started = false;

        function el(tag, cls, text) {
            const e = document.createElement(tag);
            if (cls) e.className = cls;
            if (text !== undefined) e.textContent = text;
            return e;
        }

        function scroll() { body.scrollTop = body.scrollHeight; }

        function addMessage(text, who) {
            body.appendChild(el('div', 'chat-msg ' + who, text));
            scroll();
        }

        function addActions(actions) {
            if (!actions || !actions.length) return;
            const wrap = el('div', 'chat-actions');
            actions.forEach(a => {
                const link = el('a', '', a.label);
                link.href = a.url;
                if (/^https?:\/\//.test(a.url) && !a.url.startsWith(location.origin)) link.target = '_blank';
                wrap.appendChild(link);
            });
            body.appendChild(wrap);
            scroll();
        }

        function addSuggestions(list) {
            if (!list || !list.length) return;
            const wrap = el('div', 'chat-suggestions');
            list.forEach(q => {
                const b = el('button', '', q);
                b.type = 'button';
                b.onclick = () => send(q);
                wrap.appendChild(b);
            });
            body.appendChild(wrap);
            scroll();
        }

        async function send(text) {
            text = (text || '').trim();
            if (!text) return;
            addMessage(text, 'me');
            input.value = '';
            const typing = el('div', 'chat-msg bot typing', 'Typing…');
            body.appendChild(typing);
            scroll();
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ message: text }),
                    credentials: 'same-origin'
                });
                typing.remove();
                if (res.status === 429) {
                    addMessage('You are sending messages too quickly. Please wait a moment.', 'bot');
                    return;
                }
                const data = await res.json();
                addMessage(data.reply || 'Sorry, something went wrong.', 'bot');
                addActions(data.actions);
                addSuggestions(data.suggestions);
            } catch (e) {
                typing.remove();
                addMessage('Sorry, I could not reach the server. Please try again.', 'bot');
            }
        }

        function open() {
            panel.classList.add('open');
            if (!started) {
                started = true;
                addMessage('Hi! I\'m the Turfz assistant. Ask me about free slots, prices, opening hours, booking or cancelling.', 'bot');
                addSuggestions(starters);
            }
            setTimeout(() => input.focus(), 50);
        }

        document.getElementById('chatForm').addEventListener('submit', e => {
            e.preventDefault();
            send(input.value);
        });

        return {
            open,
            send,
            toggle() { panel.classList.contains('open') ? panel.classList.remove('open') : open(); }
        };
    })();
</script>
