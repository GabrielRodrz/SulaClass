# SulaClass &bull; AVA UEMASUL com ConferênciaWeb RNP Integrado

Ambiente Virtual de Aprendizagem (estilo Google Classroom) desenvolvido sob medida para a **UEMASUL (Universidade Estadual da Região Tocantina do Maranhão)**, integrando salas de aula virtuais exclusivas no **ConferênciaWeb da RNP (Mconf / BigBlueButton)** sem dependência de chaves de API restritas, com **Zero-Touch TI**, robô headless Playwright com sessão persistente, Porteiro Inteligente e registro automático de frequência.

---

## 🏛️ Contexto e Arquitetura da Solução

Como a RNP não fornece chaves de API BigBlueButton diretamente para pequenas instituições e a equipe de TI não tem disponibilidade de criar dezenas de salas manualmente, a arquitetura implementada opera em **duas camadas sincronizadas**:

```
+-----------------------------------------------------------------------------------+
|                           AVA UEMASUL (PHP 8+ / TailwindCSS)                      |
|                                                                                   |
|  [ Professor cria Turma ]                                                         |
|         │                                                                         |
|         ├───► Opção A: Alocação Instantânea do Estoque (0s) ──► Sala ATIVA        |
|         │                                                                         |
|         └───► Opção B: Robô Playwright em Background (Fila)                      |
|                     │                                                             |
|                     ▼ (disparo assíncrono nohup / background)                     |
|         +─────────────────────────────────────────────────────────────+           |
|         |                 rnp-bot (Node.js + Playwright)              |           |
|         |  1. Carrega storageState.json (Cookies Admin CAFe/RNP)      |           |
|         |  2. Cria Comunidade: uemasul-t{id}-{slug}                   |           |
|         |  3. Extrai URL da sala e Código/PIN de Moderador            |           |
|         |  4. Grava rnp_status = 'ATIVA' no MariaDB                   |           |
|         +─────────────────────────────────────────────────────────────+           |
|                                                                                   |
|  [ Frontend da Turma ] ◄── Polling AJAX (status_sala.php a cada 3s)              |
|  Status atualiza em tempo real para: "Sala Pronta!"                               |
+-----------------------------------------------------------------------------------+

+-----------------------------------------------------------------------------------+
|                        PORTEIRO INTELIGENTE & FREQUÊNCIA                          |
|                                                                                   |
|  Aluno clica em: entrar_aula.php?turma_id=X                                       |
|         │                                                                         |
|         ├── Se sala_aberta == 0 (Professor ainda não iniciou):                    |
|         │   └──► Tela "Sala de Espera" (auto-refresh inteligente)                 |
|         │                                                                         |
|         └── Se sala_aberta == 1 (Professor liberou a sala):                       |
|             ├── 1. Registra presença em frequencia_aulas (Data, Hora, IP)         |
|             └── 2. Redirecionamento HTTP 302 direto para a Sala na RNP            |
+-----------------------------------------------------------------------------------+
```

---

## 🗄️ Modelagem do Banco de Dados (MariaDB)

O banco `uemasul_classroom` contempla as seguintes entidades relacionais:

1. **`usuarios`**: Gestão de perfis (`PROFESSOR`, `ALUNO`, `ADMIN`), matrículas e avatares.
2. **`turmas`**: 
   - `rnp_status`: `PENDENTE`, `PROVISIONANDO`, `ATIVA`, `ERRO`, `MANUAL`
   - `rnp_url`: URL oficial da sala gerada pelo robô
   - `rnp_moderator_pin`: Chave/PIN exclusiva para moderação docente
   - `rnp_comunidade_id`: Slug da comunidade Mconf
   - `sala_aberta`: Controle liga/desliga de entrada dos discentes
3. **`rnp_salas_estoque`**: Pool de salas pré-criadas pela TI para alocação instantânea em 0 segundos.
4. **`fila_provisionamento_rnp`**: Fila assíncrona com tentativas, payloads e logs de execução do robô.
5. **`matriculas`**: Vínculo entre alunos e turmas.
6. **`mural_postagens`**: Comunicações, avisos e links de aula da turma.
7. **`atividades`**: Gestão de tarefas e pontuações da disciplina.
8. **`frequencia_aulas`**: Registro automatizado alimentado pelo Porteiro Inteligente, com trava de unicidade por dia/sessão (`turma_id`, `aluno_id`, `data_aula`).

---

## 📁 Estrutura de Diretórios

```
Sala de Aula/
├── config/
│   ├── config.php                  # Configurações, caminhos e usuário da sessão
│   └── database.php                # Conexão PDO Singleton (TCP ou Unix Socket MAMP)
├── controllers/
│   ├── TurmaController.php         # Criação, toggle de sala e endpoint AJAX de polling
│   └── AulaAoVivoController.php    # Porteiro Inteligente e Registro de Presença
├── models/
│   ├── Turma.php                   # Ciclo de vida da turma e disparo assíncrono do bot
│   ├── Frequencia.php              # Registro e relatórios de frequência
│   └── Postagem.php                # Feed do mural e atividades
├── views/
│   ├── layout/
│   │   ├── header.php              # Barra superior Google Classroom + switcher de perfil
│   │   └── footer.php
│   ├── turmas/
│   │   ├── index.php               # Grid de turmas com status RNP
│   │   ├── criar.php               # Formulário com opções de provisionamento
│   │   └── ver.php                 # Mural + Card Aula ao Vivo em tempo real + Frequência
│   └── aula/
│       └── aguardando.php          # Sala de Espera do aluno com auto-refresh
├── public/
│   ├── index.php                   # Ponto de entrada do sistema
│   ├── criar_turma.php             # Rota de criação
│   ├── turma.php                   # Página principal da turma
│   ├── entrar_aula.php             # Rota oculta do Porteiro Inteligente
│   ├── alternar_sala.php           # AJAX: Professor abre/fecha a sala
│   ├── status_sala.php             # AJAX: Polling do robô em background
│   ├── verificar_abertura.php      # AJAX: Sala de espera do discente
│   └── login_demo.php              # Alternar perfil com 1 clique (Docente / Discente)
├── database/
│   └── banco_limpo.sql             # Schema completo oficial (19 tabelas) e dados iniciais
├── rnp-bot/
│   ├── package.json
│   ├── .env.example / .env         # Configurações e credenciais institucionais RNP
│   ├── storageState.json           # Cookies de sessão persistente CAFe/RNP
│   ├── login_admin.js              # Script para autenticação inicial do Admin
│   └── provisionar_sala.js         # Robô Playwright (Turma Única, Estoque ou Fila)
└── logs/                           # Logs de execução do robô
```

---

## 🚀 Como Executar o Projeto no MAMP

### 1. Inicializar o Banco de Dados

Basta importar o script oficial `database/banco_limpo.sql` diretamente no phpMyAdmin, MySQL Workbench ou via terminal:

```bash
cd "/Applications/MAMP/htdocs/Sala de Aula"
mysql -u root -p uemasul_classroom < database/banco_limpo.sql
```

*(O script cria todas as 19 tabelas com integridade referencial, configurações padrão do sistema e o usuário administrador inicial).*

### 2. Acessar a Aplicação no Navegador

Abra no seu navegador:
- [http://localhost/Sala%20de%20Aula/](http://localhost/Sala%20de%20Aula/)
- Ou no MAMP padrão: [http://localhost:8888/Sala%20de%20Aula/](http://localhost:8888/Sala%20de%20Aula/)

---

## 🤖 Como Operar o Robô Playwright da RNP (`rnp-bot/`)

### 1. Autenticação Inicial da Conta Institucional Admin

Para que o robô crie salas sem precisar de login a cada execução, a TI roda uma única vez o script que abre o navegador para login via CAFe/RNP e salva os cookies em `storageState.json`:

```bash
cd rnp-bot
npm run login
```

Complete a autenticação federada (SAML/CAFe) com a conta institucional e pressione **Enter** no terminal. Os cookies ficarão salvos em `storageState.json`.

### 2. Provisionamento de Turma Específica (Acionado pelo PHP)

O PHP já dispara este comando automaticamente em segundo plano via `nohup` / `exec` assíncrono:

```bash
node provisionar_sala.js --turma-id=12 --nome="Cálculo Diferencial"
```

### 3. Modo Extra: Geração de Estoque Pré-Criado (Zero-Touch TI)

A TI pode rodar 1 comando para gerar **50 salas antecipadas** no banco de dados:

```bash
npm run gerar-estoque
# ou:
node provisionar_sala.js --gerar-estoque=50
```

Quando o professor criar uma nova turma escolhendo "Alocação Instantânea", a sala é vinculada no milissegundo zero, sem qualquer espera de fila!

---

## 🎓 Demonstração dos Casos de Uso

### Cenário 1: Professor Cria Turma e Acompanha o Robô
1. Clique no perfil superior direito e certifique-se de estar como **Prof. Dr. Carlos Silva**.
2. Clique em **"Nova Turma"**.
3. Preencha o nome da disciplina e mantenha selecionado *"Provisionar Automaticamente pelo Robô"*.
4. Ao salvar, você é redirecionado para o mural da turma. O card da Aula ao Vivo exibirá:
   `"Criando sala exclusiva no ConferênciaWeb da RNP..."`
5. O polling AJAX verifica o status e, em instantes, a tela se transforma em **"Sala Aberta / Pronta"**, exibindo seu **PIN de Moderador**.

### Cenário 2: Professor Abre a Sala e Aluno Entra com Presença Automática
1. No painel da turma, o professor clica no botão **"Abrir Sala para Alunos"**.
2. Clique no seletor de perfil superior direito e mude para a aluna **Ana Clara Souza**.
3. A aluna verá o botão verde pulsante **"Entrar na Aula ao Vivo"**.
4. Ao clicar, ela passa pela rota `entrar_aula.php?turma_id=X`:
   - A presença da aluna é gravada na tabela `frequencia_aulas` com data, hora e IP.
   - A aluna é redirecionada (HTTP 302) diretamente para a sala da RNP.
5. Volte para o perfil do professor e clique na aba **"Registro de Frequência"**: o registro da Ana Clara Souza estará lá com carimbo de horário!

---

## 🔑 Login com Google & Identificação Automática de Docentes (CSV)

O sistema possui integração nativa com o **Google Sign-In (OAuth 2.0)** e um módulo de gestão de docentes por lista de autorização (whitelist):

### Como funciona:
1. **Cadastro dos Docentes**:
   - Acesse **Gestão de Docentes** (`/gerenciar_docentes.php`) pelo menu superior.
   - Você pode fazer o upload de uma planilha **CSV** com centenas de docentes (delimitada por `;` ou `,` com colunas `nome;email;matricula;departamento`), ou cadastrá-los individualmente.
   - Existe um botão **"Baixar Modelo CSV"** para facilitar o preenchimento.
2. **Login com o Google**:
   - Ao acessar `/login.php`, o usuário clica em **"Fazer login com o Google"**.
   - O sistema valida o e-mail retornado pelo Google contra a lista de docentes autorizados (`docentes_autorizados`):
     - **Se o e-mail constar na lista**: O usuário é cadastrado/atualizado automaticamente como **`tipo = 'PROFESSOR'`**. Ele ganha permissão imediata para criar turmas (`+ Criar turma`), acionar o robô da RNP, abrir salas e visualizar frequência.
     - **Se o e-mail NÃO constar na lista**: O usuário é cadastrado como **`tipo = 'ALUNO'`**, podendo acessar suas turmas e participar das aulas ao vivo com registro automático de presença.
3. **Ambiente de Teste / Simulador Integrado**:
   - Na tela de login `/login.php`, além do fluxo real oficial do Google OAuth 2.0 (configurável via `GOOGLE_CLIENT_ID` e `GOOGLE_CLIENT_SECRET` no arquivo `.env`), há um **simulador com 1 clique** onde você pode digitar qualquer e-mail para validar a identificação de perfil na hora!

