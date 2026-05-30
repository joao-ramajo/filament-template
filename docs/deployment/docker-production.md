# Docker de producao

## Arquitetura

```txt
Usuario
  -> Nginx da VPS com SSL/Certbot
  -> proxy_pass http://localhost:8081
  -> container template_admin_nginx
  -> fastcgi_pass app:9000
  -> container template_admin_app
  -> DB_HOST=mysql
  -> container template_admin_mysql
```

- `template_admin_app` roda `php-fpm` em PHP 8.5.
- `template_admin_nginx` serve a pasta `public` do Laravel.
- `template_admin_mysql` usa `mysql:8.0` e nao publica a porta `3306`.
- O SSL termina no Nginx do host, nao no container interno.

## Arquivos

- `docker-compose.yml`
- `docker/php/Dockerfile`
- `docker/php/start.sh`
- `docker/nginx/default.conf`
- `.env.production.example`

## Deploy inicial na VPS

```bash
cd /var/www/nome-do-projeto

cp .env.production.example .env
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --force
docker compose exec app php artisan config:cache
docker compose exec app php artisan route:cache
docker compose exec app php artisan view:cache
```

## Deploy recorrente

```bash
cd /var/www/nome-do-projeto

git pull
docker compose up -d --build
docker compose exec app php artisan migrate --force
docker compose exec app php artisan config:cache
docker compose exec app php artisan route:cache
docker compose exec app php artisan view:cache
```

## Observacoes operacionais

- Rode `php artisan key:generate` apenas no primeiro deploy, ou se a `APP_KEY` ainda estiver vazia.
- O symlink `public/storage` e recriado automaticamente pelo script de inicializacao do container `app`, entao `php artisan storage:link` nao faz parte do deploy normal.
- O banco fica disponivel apenas na rede Docker. Nao adicione `ports` no servico `mysql`.

## Acesso seguro ao MySQL para debug

Para acesso administrativo rapido no proprio servidor:

```bash
ssh usuario@vps
cd /var/www/nome-do-projeto
docker compose exec mysql mysql -uroot -p
```

Para usar um cliente local com tunel SSH, publique a porta do MySQL temporariamente apenas em loopback no host:

```yaml
mysql:
  ports:
    - "127.0.0.1:3307:3306"
```

Depois recrie o servico e abra o tunel:

```bash
docker compose up -d mysql
ssh -L 3307:127.0.0.1:3307 usuario@vps
```

Ao terminar a manutencao, remova a porta temporaria e suba o servico novamente sem exposicao publica.

## Nginx do host

Exemplo para `/etc/nginx/sites-available/nome-do-projeto`:

```nginx
server {
    listen 80;
    server_name dominio.com.br;

    location / {
        proxy_pass http://localhost:8081;
        proxy_http_version 1.1;

        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```

Ativacao e SSL:

```bash
sudo ln -s /etc/nginx/sites-available/nome-do-projeto /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
sudo certbot --nginx -d dominio.com.br
```
