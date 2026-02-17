# StarReg Domain Registration Plugin - Development Guide

## Проект

WordPress плагин для автоматической продажи доменов через ResellerClub API на сайте startreg.com.

## Цель

Создать минималистичную систему продажи доменов с интеграцией:
- ResellerClub API (100+ доменных зон)
- WooCommerce (корзина и заказы)
- Robokassa (оплата)
- Криптовалюты (оплата)

## User Flow

1. Пользователь на странице `/domains/` или `/domains/com` вводит домен
2. Система проверяет доступность через ResellerClub API
3. Пользователь добавляет домен в корзину (WooCommerce)
4. Переходит к оформлению заказа
5. Оплачивает через Robokassa или криптовалюты
6. Система автоматически регистрирует домен через ResellerClub

## Архитектура

### Стек
- **CMS**: WordPress 6.x
- **E-commerce**: WooCommerce
- **Backend**: PHP 8.x
- **Database**: MySQL 8.0
- **API**: ResellerClub REST API

### Структура плагина

```
wp-content/plugins/startreg-domains/
├── startreg-domains.php              # Главный файл плагина
├── includes/
│   ├── class-resellerclub-api.php    # ResellerClub API wrapper
│   ├── class-domain-checker.php      # Проверка доступности доменов
│   ├── class-woocommerce-integration.php  # Интеграция с WooCommerce
│   ├── class-robokassa.php           # Robokassa payment gateway
│   └── class-crypto-payment.php      # Crypto payment gateway
├── admin/
│   ├── admin-panel.php               # Админ-панель
│   ├── settings-page.php             # Страница настроек
│   └── domain-zones-manager.php      # Управление доменными зонами
├── public/
│   ├── shortcodes.php                # Шорткоды для лендингов
│   └── ajax-handlers.php             # AJAX обработчики
└── assets/
    ├── css/
    │   ├── admin.css                 # Стили админки
    │   └── public.css                # Стили фронтенда
    └── js/
        ├── domain-checker.js         # Проверка доменов
        └── cart-integration.js       # Добавление в корзину
```

## Ключевые компоненты

### 1. ResellerClub API Integration

**Файл**: `includes/class-resellerclub-api.php`

Основные методы:
- `check_domain_availability($domain, $tld)` - проверка доступности
- `get_domain_pricing($tld)` - получение цены домена
- `register_domain($domain, $customer_id, $contacts)` - регистрация
- `get_all_tlds()` - список всех TLD с ценами

### 2. Domain Checker

**Файл**: `includes/class-domain-checker.php`

- AJAX endpoint для проверки домена
- Валидация доменного имени
- Кэширование результатов проверки (5 минут)

### 3. WooCommerce Integration

**Файл**: `includes/class-woocommerce-integration.php`

- Создание виртуального товара "Домен"
- Добавление домена в корзину
- Обработка заказа после оплаты
- Автоматическая регистрация домена

### 4. Payment Gateways

**Robokassa**: `includes/class-robokassa.php`
**Crypto**: `includes/class-crypto-payment.php`

### 5. Админ-панель

**Файл**: `admin/admin-panel.php`

Минималистичная панель с разделами:
- Настройки API ключей
- Управление доменными зонами (100+ TLD)
- Группировка зон (бизнес, гео, творчество, общие)
- Синхронизация цен с ResellerClub
- Статистика продаж

## Страницы сайта

### Главная страница доменов: `/domains/`

Шорткод: `[startreg_domain_search]`

Элементы:
- Поле ввода домена
- Кнопка "Проверить"
- Список популярных зон с ценами
- Результаты проверки (доступен/занят)
- Кнопка "Добавить в корзину"

### Страница доменной зоны: `/domains/com`

Шорткод: `[startreg_domain_zone zone="com"]`

Элементы:
- Информация о зоне .com
- Цена регистрации
- Поле проверки доступности
- Список популярных доменов в этой зоне

## API Endpoints

### AJAX Endpoints

```php
// Проверка домена
POST /wp-admin/admin-ajax.php
action: startreg_check_domain
domain: example.com

Response:
{
  "available": true,
  "domain": "example.com",
  "price": 999,
  "currency": "RUB"
}
```

```php
// Добавление в корзину
POST /wp-admin/admin-ajax.php
action: startreg_add_to_cart
domain: example.com
tld: com

Response:
{
  "success": true,
  "cart_url": "/cart/"
}
```

## ResellerClub API Configuration

**Base URL**: `https://httpapi.com/api/`

**Методы**:
- `domains/available.json` - проверка доступности
- `domains/register.json` - регистрация
- `products/customer-price.json` - цены для клиента

**Аутентификация**: API Key + Reseller ID в параметрах запроса

## База данных

### Custom Tables

```sql
CREATE TABLE wp_startreg_domain_zones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tld VARCHAR(20) NOT NULL,
  price_registration DECIMAL(10,2),
  price_renewal DECIMAL(10,2),
  price_transfer DECIMAL(10,2),
  category VARCHAR(50),
  active BOOLEAN DEFAULT 1,
  last_sync DATETIME
);
```

### WooCommerce Integration

Используем стандартные таблицы WooCommerce:
- `wp_posts` (post_type = 'product') - товары-домены
- `wp_woocommerce_order_items` - позиции заказа
- `wp_postmeta` - мета-информация о домене

## Настройка окружения

### .env файл

```bash
RESELLERCLUB_API_KEY=your_api_key
RESELLERCLUB_RESELLER_ID=123456
ROBOKASSA_MERCHANT_LOGIN=your_login
ROBOKASSA_PASSWORD1=password1
ROBOKASSA_PASSWORD2=password2
```

### Docker

```bash
# Запуск WordPress + MySQL
docker-compose up -d

# WordPress доступен по адресу
http://localhost:8080
```

## Задачи разработки

### Фаза 1: Инфраструктура (текущая)
- [x] Создать Docker окружение
- [x] Настроить WordPress + MySQL
- [ ] Установить WooCommerce
- [ ] Создать структуру плагина

### Фаза 2: ResellerClub API
- [ ] Написать wrapper для ResellerClub API
- [ ] Реализовать проверку доменов
- [ ] Реализовать получение цен
- [ ] Кэширование ответов API

### Фаза 3: Frontend
- [ ] Создать шорткод проверки домена
- [ ] AJAX обработчик проверки
- [ ] UI для результатов проверки
- [ ] Кнопка "Добавить в корзину"

### Фаза 4: WooCommerce Integration
- [ ] Создание виртуального товара
- [ ] Добавление домена в корзину
- [ ] Обработка заказа
- [ ] Webhook после оплаты

### Фаза 5: Автоматизация
- [ ] Автоматическая регистрация домена
- [ ] Email уведомления
- [ ] Логирование операций
- [ ] Обработка ошибок

### Фаза 6: Админка
- [ ] Страница настроек
- [ ] Управление доменными зонами
- [ ] Синхронизация цен
- [ ] Статистика продаж

### Фаза 7: Платежи
- [ ] Интеграция Robokassa
- [ ] Интеграция криптовалют
- [ ] Обработка callback'ов
- [ ] Тестирование платежей

## Тестирование

### Test Cases

1. Проверка доступности домена
2. Добавление домена в корзину
3. Оформление заказа
4. Оплата через Robokassa (тестовый режим)
5. Автоматическая регистрация домена
6. Синхронизация цен с ResellerClub

### Test Credentials

```
WordPress Admin:
URL: http://localhost:8080/wp-admin
Login: admin
Password: admin

Test Domain:
example-test-domain-12345.com

Robokassa Test:
Test mode: enabled in .env
```

## Security Considerations

- API ключи хранятся в .env (не коммитить!)
- Валидация доменных имен
- Sanitize всех пользовательских вводов
- Verify Robokassa signature
- Rate limiting для API запросов
- CSRF защита для AJAX

## Deployment

1. Скопировать плагин в `wp-content/plugins/`
2. Настроить `.env` файл
3. Активировать плагин в WordPress
4. Установить WooCommerce
5. Настроить payment gateways
6. Импортировать доменные зоны

## Полезные команды

```bash
# Логи WordPress
docker-compose logs -f wordpress

# Логи MySQL
docker-compose logs -f db

# Перезапуск контейнеров
docker-compose restart

# Остановка
docker-compose down

# Полная очистка (включая volumes)
docker-compose down -v
```

## Ссылки

- ResellerClub API Docs: https://manage.resellerclub.com/kb/answer/744
- WooCommerce Docs: https://woocommerce.com/documentation/
- WordPress Plugin Handbook: https://developer.wordpress.org/plugins/
- Robokassa Docs: https://docs.robokassa.ru/

---

**Статус**: В разработке
**Версия**: 0.1.0
**Последнее обновление**: 2026-02-17
