<?php
// Значения можно вписать прямо сюда (на своём хостинге) или задать переменными окружения (Render).
// НЕ загружайте пароль и токен на GitHub.
define('ADMIN_PASSWORD', (getenv('ADMIN_PASSWORD') ?: ''));   // ЗАДАЙТЕ длинный пароль для страницы admin.html
const CLOSED = ['2027-01-01', '2027-01-07'];   // праздники, тот же список в config.js
// Уведомления врачам в Telegram (как настроить — в инструкции)
define('TG_TOKEN', (getenv('TG_TOKEN') ?: ''));                                    // токен от @BotFather
define('TG_CHATS', ['saya' => getenv('TG_CHAT_SAYA') ?: '', 'indira' => getenv('TG_CHAT_INDIRA') ?: '']);        // chat_id каждого врача
define('SITE_URL', (getenv('SITE_URL') ?: getenv('RENDER_EXTERNAL_URL') ?: ''));                                    // например https://sayamed.kz
const DATA_DIR = __DIR__ . '/../sayamed-data';
