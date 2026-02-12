<?php

declare(strict_types=1);

const DB_HOST = 'localhost';
const DB_PORT = '3306';
const DB_SOCKET = '/Applications/MAMP/tmp/mysql/mysql.sock';
const DB_NAME = 'chat_academico';
const DB_USER = 'root';
const DB_PASS = 'root';

const APP_NAME = 'NousGPT';
const ASSISTANT_NAME = 'MentorIA';
const DEFAULT_SYSTEM_PROMPT = 'Eres un tutor personalizado para DAM2 especializado en Acceso a datos. Responde de forma clara, práctica y con ejemplos cortos.';

const OLLAMA_ENABLED = true;
const OLLAMA_BASE_URL = 'http://127.0.0.1:11434';
const OLLAMA_MODEL = 'qwen2.5-coder:7b';
const OLLAMA_TIMEOUT_SECONDS = 60;
