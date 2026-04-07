# INTEQ — landing page

Статический сайт (HTML/CSS + немного JS в `index.html`).

## Локальный запуск

Это статический сайт — достаточно открыть `index.html` в браузере.

Для более корректной работы (как на сервере) лучше поднять простой локальный сервер:

```bash
python3 -m http.server 5173
```

и открыть `http://localhost:5173`.

## Деплой на сервер (Nginx)

Ниже пример для домена `example.com`. Замените на ваш домен.

### 1) Установка Nginx (Ubuntu/Debian)

```bash
sudo apt update
sudo apt install -y nginx
```

### 2) Загрузка сайта на сервер

Рекомендуемый путь:

```bash
sudo mkdir -p /var/www/inteq
sudo chown -R $USER:$USER /var/www/inteq
```

Клонируем репозиторий (или делаем `git pull` при обновлениях):

```bash
git clone https://github.com/Shamil-creator/inteq.git /var/www/inteq
```

И проверяем, что `index.html` лежит в `/var/www/inteq/index.html`.

### 3) Конфиг Nginx

Создайте файл:

```bash
sudo nano /etc/nginx/sites-available/inteq.conf
```

Вставьте (замените домен и путь при необходимости):

```nginx
server {
    listen 80;
    listen [::]:80;

    server_name example.com www.example.com;

    root /var/www/inteq;
    index index.html;

    location / {
        try_files $uri $uri/ =404;
    }

    # (опционально) кеш для статики
    location ~* \.(?:css|js|png|jpg|jpeg|gif|svg|ico|webp)$ {
        expires 30d;
        add_header Cache-Control "public, max-age=2592000";
        try_files $uri =404;
    }
}
```

Активируйте сайт и проверьте конфиг:

```bash
sudo ln -sf /etc/nginx/sites-available/inteq.conf /etc/nginx/sites-enabled/inteq.conf
sudo nginx -t
sudo systemctl reload nginx
```

После этого сайт должен открываться по HTTP.

## SSL сертификат (Let’s Encrypt / Certbot)

### 1) Установка Certbot

```bash
sudo apt update
sudo apt install -y certbot python3-certbot-nginx
```

### 2) Выпуск сертификата и автонастройка HTTPS

```bash
sudo certbot --nginx -d example.com -d www.example.com
```

Certbot:
- выпустит сертификат;
- добавит блок `listen 443 ssl` в конфиг;
- настроит редирект HTTP→HTTPS (если согласитесь).

### 3) Автообновление сертификата

Проверка:

```bash
sudo certbot renew --dry-run
```

Таймер systemd обычно ставится автоматически. Проверить:

```bash
systemctl list-timers | grep certbot
```

