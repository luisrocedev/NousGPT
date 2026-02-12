const state = {
    user: null,
    conversations: [],
    activeConversationId: null,
    models: [],
    selectedModel: '',
    sending: false,
};

const el = {
    authView: document.getElementById('authView'),
    chatView: document.getElementById('chatView'),
    loginForm: document.getElementById('loginForm'),
    registerForm: document.getElementById('registerForm'),
    showLogin: document.getElementById('showLogin'),
    showRegister: document.getElementById('showRegister'),
    userBadge: document.getElementById('userBadge'),
    userEmail: document.getElementById('userEmail'),
    logoutBtn: document.getElementById('logoutBtn'),
    newConversationBtn: document.getElementById('newConversationBtn'),
    conversationList: document.getElementById('conversationList'),
    conversationTitle: document.getElementById('conversationTitle'),
    conversationHint: document.getElementById('conversationHint'),
    renameConversationBtn: document.getElementById('renameConversationBtn'),
    deleteConversationBtn: document.getElementById('deleteConversationBtn'),
    modelSelect: document.getElementById('modelSelect'),
    messages: document.getElementById('messages'),
    messageForm: document.getElementById('messageForm'),
    messageInput: document.getElementById('messageInput'),
    sendBtn: document.getElementById('sendBtn'),
    toast: document.getElementById('toast'),
};

function showToast(text) {
    el.toast.textContent = text;
    el.toast.classList.remove('hidden');
    clearTimeout(showToast.timeout);
    showToast.timeout = setTimeout(() => el.toast.classList.add('hidden'), 2600);
}

async function api(url, options = {}) {
    const response = await fetch(url, {
        headers: {
            'Content-Type': 'application/json',
            ...(options.headers || {}),
        },
        ...options,
    });

    const data = await response.json();
    if (!response.ok || data.ok === false) {
        throw new Error(data.error || 'Error inesperado');
    }

    return data;
}

function switchAuthTab(mode) {
    const login = mode === 'login';
    el.loginForm.classList.toggle('hidden', !login);
    el.registerForm.classList.toggle('hidden', login);
    el.showLogin.classList.toggle('active', login);
    el.showRegister.classList.toggle('active', !login);
}

function renderAuth() {
    const logged = Boolean(state.user);
    el.authView.classList.toggle('hidden', logged);
    el.chatView.classList.toggle('hidden', !logged);

    if (logged) {
        el.userBadge.textContent = state.user.username;
        el.userEmail.textContent = state.user.email;
    }
}

function renderModelPicker() {
    const hasModels = state.models.length > 0;
    const options = hasModels ? state.models : ['fallback-local'];
    const selected = state.selectedModel && options.includes(state.selectedModel)
        ? state.selectedModel
        : options[0];

    state.selectedModel = selected;
    el.modelSelect.innerHTML = options
        .map((model) => `<option value="${escapeHtml(model)}">${escapeHtml(model)}</option>`)
        .join('');
    el.modelSelect.value = selected;
}

function setSendingState(sending) {
    state.sending = sending;
    el.sendBtn.disabled = sending;
    el.sendBtn.textContent = sending ? 'Enviando…' : 'Enviar';
    el.messageInput.disabled = sending;
}

function renderConversations() {
    if (!state.conversations.length) {
        el.conversationList.innerHTML = '<p class="empty">No hay conversaciones todavía.</p>';
        return;
    }

    el.conversationList.innerHTML = state.conversations.map((conversation) => {
        const activeClass = Number(conversation.id) === Number(state.activeConversationId) ? 'active' : '';
        const lastMessage = conversation.ultimo_mensaje ? conversation.ultimo_mensaje.slice(0, 64) : 'Sin mensajes';
        return `
            <article class="conversation-item ${activeClass}" data-id="${conversation.id}">
                <h4>${escapeHtml(conversation.titulo)}</h4>
                <p>${escapeHtml(lastMessage)}</p>
            </article>
        `;
    }).join('');
}

function renderMessages(messages = []) {
    if (!messages.length) {
        el.messages.innerHTML = '<p class="empty">Aún no hay mensajes en esta conversación.</p>';
        return;
    }

    el.messages.innerHTML = messages.map((msg) => `
        <article class="msg ${msg.role}">
            <div>${escapeHtml(msg.contenido)}</div>
            <small>${msg.role === 'assistant' ? 'MentorIA' : 'Tú'} · ${msg.created_at}</small>
        </article>
    `).join('');

    el.messages.scrollTop = el.messages.scrollHeight;
}

function escapeHtml(value) {
    return String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

async function loadSession() {
    const data = await api('api/auth.php?action=me');
    if (data.authenticated) {
        state.user = data.user;
        renderAuth();
        await loadModels();
        await loadConversations();
    }
}

async function loadModels() {
    try {
        const data = await api('api/models.php');
        state.models = Array.isArray(data.models) ? data.models : [];
        state.selectedModel = data.selected_model || data.default_model || state.models[0] || 'fallback-local';
    } catch (error) {
        state.models = [];
        state.selectedModel = 'fallback-local';
    }

    renderModelPicker();
}

async function loadConversations() {
    const data = await api('api/conversations.php');
    state.conversations = data.conversations || [];

    if (state.conversations.length && !state.activeConversationId) {
        state.activeConversationId = Number(state.conversations[0].id);
    }

    if (state.activeConversationId) {
        const exists = state.conversations.some((c) => Number(c.id) === Number(state.activeConversationId));
        if (!exists) {
            state.activeConversationId = state.conversations.length ? Number(state.conversations[0].id) : null;
        }
    }

    renderConversations();
    if (state.activeConversationId) {
        await loadMessages(state.activeConversationId);
    } else {
        renderMessages([]);
        el.conversationTitle.textContent = 'Selecciona una conversación';
    }
}

async function loadMessages(conversationId) {
    const data = await api(`api/messages.php?conversation_id=${conversationId}`);
    state.activeConversationId = Number(conversationId);
    el.conversationTitle.textContent = data.conversation.titulo;
    el.conversationHint.textContent = 'Tutor personalizado de Acceso a datos activo.';
    renderConversations();
    renderMessages(data.messages || []);
}

el.showLogin.addEventListener('click', () => switchAuthTab('login'));
el.showRegister.addEventListener('click', () => switchAuthTab('register'));
el.modelSelect.addEventListener('change', async () => {
    const previousModel = state.selectedModel;
    state.selectedModel = el.modelSelect.value;

    try {
        const data = await api('api/models.php', {
            method: 'POST',
            body: JSON.stringify({ model: state.selectedModel }),
        });
        state.selectedModel = data.selected_model || state.selectedModel;
        renderModelPicker();
        showToast(`Modelo activo: ${state.selectedModel}`);
    } catch (error) {
        state.selectedModel = previousModel;
        renderModelPicker();
        showToast(error.message || 'No se pudo guardar el modelo');
    }
});

el.messageInput.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        el.messageForm.requestSubmit();
    }
});

el.loginForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    try {
        const data = await api('api/auth.php', {
            method: 'POST',
            body: JSON.stringify({
                action: 'login',
                email: document.getElementById('loginEmail').value,
                password: document.getElementById('loginPassword').value,
            }),
        });
        state.user = data.user;
        renderAuth();
        await loadModels();
        await loadConversations();
        showToast('Sesión iniciada');
    } catch (error) {
        showToast(error.message);
    }
});

el.registerForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    try {
        const data = await api('api/auth.php', {
            method: 'POST',
            body: JSON.stringify({
                action: 'register',
                username: document.getElementById('registerUsername').value,
                email: document.getElementById('registerEmail').value,
                password: document.getElementById('registerPassword').value,
            }),
        });
        state.user = data.user;
        renderAuth();
        await loadModels();
        await loadConversations();
        showToast('Cuenta creada y sesión iniciada');
    } catch (error) {
        showToast(error.message);
    }
});

el.logoutBtn.addEventListener('click', async () => {
    try {
        await api('api/auth.php', {
            method: 'POST',
            body: JSON.stringify({ action: 'logout' }),
        });
        state.user = null;
        state.conversations = [];
        state.activeConversationId = null;
        state.models = [];
        state.selectedModel = '';
        renderModelPicker();
        renderAuth();
        renderConversations();
        renderMessages([]);
        showToast('Sesión cerrada');
    } catch (error) {
        showToast(error.message);
    }
});

el.newConversationBtn.addEventListener('click', async () => {
    const title = prompt('Título de la nueva conversación:', 'Repaso de Acceso a datos');
    if (title === null) {
        return;
    }

    try {
        const data = await api('api/conversations.php', {
            method: 'POST',
            body: JSON.stringify({ action: 'create', title }),
        });
        state.activeConversationId = Number(data.conversation.id);
        await loadConversations();
        showToast('Conversación creada');
    } catch (error) {
        showToast(error.message);
    }
});

el.conversationList.addEventListener('click', async (event) => {
    const card = event.target.closest('.conversation-item');
    if (!card) {
        return;
    }

    const id = Number(card.dataset.id);
    if (!id) {
        return;
    }

    try {
        await loadMessages(id);
    } catch (error) {
        showToast(error.message);
    }
});

el.renameConversationBtn.addEventListener('click', async () => {
    if (!state.activeConversationId) {
        showToast('Selecciona una conversación');
        return;
    }

    const current = state.conversations.find((c) => Number(c.id) === Number(state.activeConversationId));
    const title = prompt('Nuevo título:', current?.titulo || '');
    if (title === null) {
        return;
    }

    try {
        await api('api/conversations.php', {
            method: 'POST',
            body: JSON.stringify({ action: 'rename', conversation_id: state.activeConversationId, title }),
        });
        await loadConversations();
        showToast('Conversación renombrada');
    } catch (error) {
        showToast(error.message);
    }
});

el.deleteConversationBtn.addEventListener('click', async () => {
    if (!state.activeConversationId) {
        showToast('Selecciona una conversación');
        return;
    }

    if (!confirm('¿Eliminar esta conversación con todos sus mensajes?')) {
        return;
    }

    try {
        await api('api/conversations.php', {
            method: 'POST',
            body: JSON.stringify({ action: 'delete', conversation_id: state.activeConversationId }),
        });
        state.activeConversationId = null;
        await loadConversations();
        showToast('Conversación eliminada');
    } catch (error) {
        showToast(error.message);
    }
});

el.messageForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (state.sending) {
        return;
    }

    if (!state.activeConversationId) {
        showToast('Primero crea o selecciona una conversación');
        return;
    }

    const message = el.messageInput.value.trim();
    if (!message) {
        showToast('Escribe un mensaje');
        return;
    }

    try {
        setSendingState(true);
        const data = await api('api/messages.php', {
            method: 'POST',
            body: JSON.stringify({
                conversation_id: state.activeConversationId,
                message,
                model: state.selectedModel,
            }),
        });
        if (data.model) {
            state.selectedModel = data.model;
            renderModelPicker();
        }
        el.messageInput.value = '';
        await loadMessages(state.activeConversationId);
        await loadConversations();
    } catch (error) {
        showToast(error.message);
    } finally {
        setSendingState(false);
        el.messageInput.focus();
    }
});

renderAuth();
switchAuthTab('login');
loadSession().catch((error) => {
    showToast(error.message || 'No se pudo cargar la sesión');
});

setSendingState(false);
