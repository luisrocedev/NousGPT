<?php

declare(strict_types=1);
require_once __DIR__ . '/config.php';
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/styles.css">
</head>

<body>
    <main class="app-shell">
        <section id="authView" class="panel auth-panel">
            <header>
                <h1><?= htmlspecialchars(APP_NAME) ?></h1>
                <p>Chat personalizado con usuarios, historial y conversaciones persistentes.</p>
            </header>

            <div class="auth-tabs">
                <button id="showLogin" class="btn-secondary active" type="button">Iniciar sesión</button>
                <button id="showRegister" class="btn-secondary" type="button">Crear cuenta</button>
            </div>

            <form id="loginForm" class="auth-form">
                <label>Email
                    <input type="email" id="loginEmail" required placeholder="alumno@dam2.com">
                </label>
                <label>Contraseña
                    <input type="password" id="loginPassword" required minlength="6" placeholder="******">
                </label>
                <button class="btn-primary" type="submit">Entrar</button>
            </form>

            <form id="registerForm" class="auth-form hidden">
                <label>Usuario
                    <input type="text" id="registerUsername" required maxlength="50" placeholder="dam2_user">
                </label>
                <label>Email
                    <input type="email" id="registerEmail" required placeholder="alumno@dam2.com">
                </label>
                <label>Contraseña
                    <input type="password" id="registerPassword" required minlength="6" placeholder="******">
                </label>
                <button class="btn-primary" type="submit">Crear cuenta</button>
            </form>
        </section>

        <section id="chatView" class="chat-layout hidden">
            <aside class="sidebar panel">
                <div class="sidebar-header">
                    <div>
                        <strong id="userBadge">Usuario</strong>
                        <small id="userEmail">email@dominio.com</small>
                    </div>
                    <button id="logoutBtn" class="btn-danger" type="button">Salir</button>
                </div>

                <button id="newConversationBtn" class="btn-primary" type="button">+ Nueva conversación</button>

                <div id="conversationList" class="conversation-list"></div>
            </aside>

            <section class="chat-main panel">
                <header class="chat-header">
                    <div>
                        <h2 id="conversationTitle">Selecciona una conversación</h2>
                        <p id="conversationHint">Crea una conversación para empezar a trabajar con tu tutor virtual.</p>
                    </div>
                    <div class="chat-actions">
                        <label class="model-picker" for="modelSelect">
                            <span>Modelo</span>
                            <select id="modelSelect"></select>
                        </label>
                        <button id="renameConversationBtn" class="btn-secondary" type="button">Renombrar</button>
                        <button id="deleteConversationBtn" class="btn-danger" type="button">Eliminar</button>
                    </div>
                </header>

                <div id="messages" class="messages"></div>

                <form id="messageForm" class="message-form">
                    <textarea id="messageInput" rows="3" maxlength="5000" placeholder="Escribe tu consulta de Acceso a datos..."></textarea>
                    <button id="sendBtn" class="btn-primary" type="submit">Enviar</button>
                </form>
            </section>
        </section>
    </main>

    <div id="toast" class="toast hidden"></div>

    <script src="assets/app.js"></script>
</body>

</html>