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

