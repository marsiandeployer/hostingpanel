# StarReg Domain Registration Plugin

WordPress plugin для продажи доменов через ResellerClub API на сайте startreg.com.

## Возможности

- Проверка доступности доменов
- Добавление доменов в корзину WooCommerce
- Интеграция с ResellerClub API (100+ доменных зон)
- Оплата через Robokassa и криптовалюты
- Минималистичная админ-панель

## Установка

### 1. Запуск WordPress через Docker

```bash
docker-compose up -d
```

WordPress будет доступен по адресу: http://localhost:8080

### 2. Настройка WordPress

- Откройте http://localhost:8080
- Завершите установку WordPress
- Логин: admin
- Пароль: установите при первом запуске

### 3. Установка плагина

```bash
# Плагин находится в wp-content/plugins/startreg-domains/
# Активируйте его в админке WordPress
```

### 4. Настройка API ключей

Отредактируйте `.env` файл в корне проекта:

```bash
RESELLERCLUB_API_KEY=your_actual_api_key
RESELLERCLUB_RESELLER_ID=your_actual_reseller_id
ROBOKASSA_MERCHANT_LOGIN=your_merchant_login
```

## Структура проекта

```
hostingpanel/
├── docker-compose.yml          # Docker конфигурация
├── .env                        # API ключи (не коммитить!)
├── wp-content/
│   └── plugins/
│       └── startreg-domains/   # Основной плагин
│           ├── startreg-domains.php
│           ├── includes/
│           │   ├── class-resellerclub-api.php
│           │   ├── class-domain-checker.php
│           │   └── class-woocommerce-integration.php
│           ├── admin/
│           │   └── admin-panel.php
│           └── assets/
│               ├── css/
│               └── js/
└── README.md
```

## Разработка

### Команды Docker

```bash
# Запуск контейнеров
docker-compose up -d

# Остановка
docker-compose down

# Просмотр логов
docker-compose logs -f wordpress

# Перезапуск
docker-compose restart
```

### Подключение noxonbot

Для работы с noxonbot создайте файл `CLAUDE.md` в корне проекта с описанием задач.

## Технологии

- WordPress 6.x
- WooCommerce
- PHP 8.x
- MySQL 8.0
- ResellerClub API
- Robokassa API
