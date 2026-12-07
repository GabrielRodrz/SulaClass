# Guia Direto: O Que Precisa Ser Alterado na Produção
## SulaClass - UEMASUL (AVA)

> [!NOTE]
> **Apenas o estritamente necessário:** tudo que já está configurado e funcionando no sistema (como as contas de e-mail institucional `noreplay.sda@uemasul.edu.br`, envio de notificações SMTP, robô da RNP, PWA automático, estilos e códigos do sistema) **não precisa ser alterado**.
> Abaixo estão os itens de configuração da aplicação e as instruções prontas para repassar à equipe de Infraestrutura/DevOps.

---

### 1. No arquivo `.env` (Apenas Banco e Domínio)

No arquivo `.env` do servidor de produção, configure:

```env
# 1. URL canônica oficial de produção
APP_URL=https://sulaclass.uemasul.edu.br

# 2. URL de retorno do Google com o seu domínio oficial (HTTPS)
GOOGLE_REDIRECT_URI=https://sulaclass.uemasul.edu.br/auth_google_callback.php

# 3. Dados de conexão do banco de dados no servidor oficial
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nome_do_banco_de_producao
DB_USER=usuario_do_banco
DB_PASSWORD=senha_do_banco_producao
```

*(O resto do `.env`, como credenciais de e-mail `noreplay` e chaves do Google, já está configurado e permanece idêntico).*

---

### 2. No Google Cloud Console (Adicionar a URL oficial)

No painel do Google Cloud onde as credenciais foram criadas:

1. Acesse **APIs e Serviços > Credenciais**.
2. Clique no seu **ID do cliente OAuth 2.0**.
3. No campo **URIs de redirecionamento autorizados**, adicione a URL oficial:
   ```text
   https://sulaclass.uemasul.edu.br/auth_google_callback.php
   ```
4. Salve as alterações.

---

### 3. No Banco de Dados

No servidor, crie o banco de dados vazio e importe o script pronto:

```bash
mysql -u usuario_do_banco -p nome_do_banco < database/banco_limpo.sql
```

*(Este script já cria as 19 tabelas oficiais vazias e cadastra a conta oficial de Administrador Geral `noreplay.sda@uemasul.edu.br`).*

---

### 4. Orientações de Infraestrutura

#### A. Onde apontar o DocumentRoot (Pasta Raiz do Site)
O servidor web deve apontar o **DocumentRoot** para a **pasta raiz do projeto** (onde residem `index.php`, `.htaccess`, `manifest.json`, `sw.js` e o diretório `assets/`).

* **Configuração para Apache VirtualHost (com SSL):**
  ```apache
  <VirtualHost *:443>
      ServerName sulaclass.uemasul.edu.br
      DocumentRoot "/var/www/sulaclass"

      <Directory "/var/www/sulaclass">
          Options -Indexes +FollowSymLinks
          AllowOverride All
          Require all granted
      </Directory>

      # Certificado SSL Obrigatório para o PWA (Let's Encrypt / Certbot ou Institucional)
      SSLEngine on
      SSLCertificateFile /etc/letsencrypt/live/sulaclass.uemasul.edu.br/fullchain.pem
      SSLCertificateKeyFile /etc/letsencrypt/live/sulaclass.uemasul.edu.br/privkey.pem
  </VirtualHost>
  ```
  > [!IMPORTANT]
  > O parâmetro `AllowOverride All` é obrigatório para que o Apache execute as regras do arquivo `.htaccess` nativo (bloqueio de `.env`, compressão Gzip e cache dinâmico do Service Worker).

* **Configuração para Nginx:**
  ```nginx
  server {
      listen 443 ssl http2;
      server_name sulaclass.uemasul.edu.br;
      root /var/www/sulaclass;
      index index.php index.html;

      # Bloqueio de arquivos sensíveis (.env, .git, .sql)
      location ~ /\.(env|git) {
          deny all;
          return 404;
      }

      location ~ ^/(config|database|models|views|logs)/ {
          deny all;
          return 403;
      }

      location / {
          try_files $uri $uri/ /index.php?$query_string;
      }

      location ~ \.php$ {
          include fastcgi_params;
          fastcgi_pass unix:/run/php/php8.2-fpm.sock;
          fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
      }
  }
  ```

#### B. Permissões de Escrita no Linux
O usuário do servidor web (`www-data` no Debian/Ubuntu ou `apache` no CentOS/RHEL) precisa de permissão de escrita nas pastas onde ficam armazenados os anexos de atividades, entregas dos alunos, fotos de perfil e relatórios:
```bash
sudo chown -R www-data:www-data uploads/ downloads/ logs/
sudo chmod -R 775 uploads/ downloads/ logs/
```

#### C. Extensões PHP Requeridas (PHP 8.1+)
* `pdo_mysql` (comunicação com o banco MariaDB)
* `fileinfo` (validação segura de uploads de anexos e PDFs)
* `gd` (geração de avatares locais no `avatar.php`)
* `curl` (integração Google OAuth 2.0)
* `mbstring` e `zlib` (codificação UTF-8 e compressão de respostas)

#### D. Ajustes no `php.ini` (Para Envio de Trabalhos e PDFs)
Para evitar rejeição de arquivos pesados enviados por alunos e professores:
```ini
upload_max_filesize = 50M
post_max_size = 50M
memory_limit = 256M
max_execution_time = 120
```

#### E. Agendamento de Tarefas Automáticas no Servidor (Crontab do Linux)
Para que os lembretes de prazos pendentes (24h antes da entrega) e o expurgo de turmas arquivadas rodem pontualmente mesmo sem usuários online:
```bash
# No terminal do servidor (crontab -e):
# 1. Disparo de lembretes de tarefas pendentes (roda a cada hora cheia)
0 * * * * php /var/www/sulaclass/cron_lembretes.php > /dev/null 2>&1

# 2. Expurgo automático de salas arquivadas após 30 dias (roda diariamente às 03:00)
0 3 * * * php /var/www/sulaclass/cron_expurgo.php > /dev/null 2>&1
```
*(Nota: O SulaClass já conta com um disparador secundário em background via Web caso o crontab não esteja ativo, mas configurá-lo no Linux garante precisão máxima).*

---

### Resumo das Configurações de Produção

| Onde alterar | O que alterar | Para qual valor |
| :--- | :--- | :--- |
| **`.env`** | `APP_URL` | `https://sulaclass.uemasul.edu.br` |
| **`.env`** | `GOOGLE_REDIRECT_URI` | `https://sulaclass.uemasul.edu.br/auth_google_callback.php` |
| **`.env`** | `DB_NAME`, `DB_USER` e `DB_PASSWORD` | Credenciais do banco no servidor |
| **Google Cloud** | URIs de redirecionamento | `https://sulaclass.uemasul.edu.br/auth_google_callback.php` |
| **Servidor Web** | DocumentRoot | Pasta raiz do SulaClass (`/var/www/sulaclass`) |
| **Permissões** | `uploads/`, `downloads/` e `logs/` | `chown -R www-data:www-data` e `chmod 775` |
