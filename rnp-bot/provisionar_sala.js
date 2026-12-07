/**
 * ==============================================================================
 * Robô Headless Playwright - ConferênciaWeb RNP
 * AVA UEMASUL (Ambiente Virtual de Aprendizagem)
 * ==============================================================================
 * Modos de Operação:
 * 
 * 1) Provisionamento de Turma Única (Acionado pelo PHP em background):
 *    node provisionar_sala.js --turma-id=12 --nome="Cálculo I"
 * 
 * 2) Geração de Estoque Pré-Criado (Zero-Touch TI / Alocação Instantânea):
 *    node provisionar_sala.js --gerar-estoque=50
 * 
 * 3) Processamento de Fila Pendente:
 *    node provisionar_sala.js --processar-fila
 * ==============================================================================
 */

import { chromium } from 'playwright';
import mysql from 'mysql2/promise';
import fs from 'fs';
import path from 'path';
import crypto from 'crypto';
import dotenv from 'dotenv';
import { fileURLToPath } from 'url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

dotenv.config({ path: path.join(__dirname, '.env') });

// Configurações do Ambiente
const DB_CONFIG = {
    host: process.env.DB_HOST || '127.0.0.1',
    port: parseInt(process.env.DB_PORT || '3306', 10),
    user: process.env.DB_USER || 'root',
    password: process.env.DB_PASSWORD || 'root',
    database: process.env.DB_NAME || 'uemasul_classroom',
};

const RNP_BASE_URL = process.env.RNP_BASE_URL || 'https://conferenciaweb.rnp.br';
const STORAGE_STATE_PATH = path.resolve(__dirname, process.env.STORAGE_STATE_PATH || 'storageState.json');
const HEADLESS = process.env.HEADLESS !== 'false';
const TIMEOUT_MS = parseInt(process.env.TIMEOUT_MS || '30000', 10);
const MOCK_RNP = process.env.MOCK_RNP === 'true';

// Parse de Argumentos da Linha de Comando
function parseArguments() {
    const args = process.argv.slice(2);
    const parsed = {
        turmaId: null,
        nomeTurma: null,
        gerarEstoque: null,
        processarFila: false
    };

    for (let i = 0; i < args.length; i++) {
        const arg = args[i];
        if (arg.startsWith('--turma-id=')) {
            parsed.turmaId = parseInt(arg.split('=')[1], 10);
        } else if (arg === '--turma-id' && args[i + 1]) {
            parsed.turmaId = parseInt(args[++i], 10);
        } else if (arg.startsWith('--nome=')) {
            parsed.nomeTurma = arg.split('=')[1];
        } else if (arg.startsWith('--gerar-estoque=')) {
            parsed.gerarEstoque = parseInt(arg.split('=')[1], 10);
        } else if (arg === '--gerar-estoque' && args[i + 1]) {
            parsed.gerarEstoque = parseInt(args[++i], 10);
        } else if (arg === '--processar-fila') {
            parsed.processarFila = true;
        } else if (!parsed.turmaId && /^\d+$/.test(arg)) {
            parsed.turmaId = parseInt(arg, 10);
        }
    }

    return parsed;
}

// Utilitário para gerar Slugs limpos
function gerarSlug(texto) {
    return texto
        .toString()
        .toLowerCase()
        .normalize('NFD').replace(/[\u0300-\u036f]/g, '') // remove acentos
        .replace(/[^a-z0-9\s-]/g, '')
        .trim()
        .replace(/\s+/g, '-')
        .replace(/-+/g, '-')
        .substring(0, 40);
}

// Utilitário para gerar PIN de moderador aleatório e legível (uemas + 5 dígitos)
function gerarPinModerador() {
    const num = Math.floor(10000 + Math.random() * 90000);
    return `uemas${num}`;
}

// Conexão com o Banco de Dados
async function getDbConnection() {
    const mampSocket = '/Applications/MAMP/tmp/mysql/mysql.sock';
    if (fs.existsSync(mampSocket)) {
        return await mysql.createConnection({
            user: DB_CONFIG.user,
            password: DB_CONFIG.password,
            database: DB_CONFIG.database,
            socketPath: mampSocket
        });
    }
    return await mysql.createConnection(DB_CONFIG);
}

// ==============================================================================
// NÚCLEO DA AUTOMAÇÃO PLAYWRIGHT (MCONF / CONFERÊNCIAWEB RNP)
// ==============================================================================
async function garantirSessaoRNP(page, context) {
    const adminUser = process.env.RNP_ADMIN_USER;
    const adminPass = process.env.RNP_ADMIN_PASS;

    // Verificar se já está logado acessando a página de nova comunidade
    const newCommunityUrl = `${RNP_BASE_URL}/communities/new`;
    await page.goto(newCommunityUrl, { waitUntil: 'domcontentloaded', timeout: TIMEOUT_MS });

    const currentUrl = page.url();
    const precisaLogin = currentUrl.includes('/login') || currentUrl.includes('/users/sign_in') || currentUrl === `${RNP_BASE_URL}/`;

    if (precisaLogin) {
        console.log('[RNP] Sessão não ativa. Tentando autenticação automática com credenciais do .env...');

        await page.goto(RNP_BASE_URL, { waitUntil: 'domcontentloaded', timeout: TIMEOUT_MS });
        const loginBtn = await page.$('a:has-text("Entrar"), button:has-text("Entrar"), a:has-text("Entrar no ConferênciaWeb")');
        if (loginBtn) {
            await loginBtn.click();
            await page.waitForTimeout(1500);
        }

        const userInput = await page.$('#frontpage-login-email, input[name="user[login]"], input[name="user[email]"]');
        const passInput = await page.$('#frontpage-login-password, input[name="user[password]"]');

        if (userInput && passInput && adminUser && adminPass && adminUser !== 'admin.ti@uemasul.edu.br') {
            await userInput.fill(adminUser);
            await passInput.fill(adminPass);
            const submitBtn = await page.$('input[type="submit"][value="Entrar"], button[type="submit"]:has-text("Entrar")');
            if (submitBtn) {
                await Promise.all([
                    page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 20000 }).catch(() => {}),
                    submitBtn.click()
                ]);
            }

            // Salvar storageState renovado
            await context.storageState({ path: STORAGE_STATE_PATH });
            console.log('[RNP] Login realizado e storageState.json atualizado com sucesso!');
        } else {
            throw new Error('Sessão expirada no ConferênciaWeb RNP e credenciais reais não informadas no .env. Execute "npm run login" no terminal para autenticar com a conta institucional.');
        }
    }
}

// Utilitário para gerar assinatura invisível (Zero-Width) única por turma
// Permite que múltiplas salas tenham exatamente o mesmo nome visível sem bloqueio de duplicidade na RNP
function gerarAssinaturaInvisivel(sementeId) {
    const num = Math.max(1, parseInt(sementeId || 1, 10));
    const bits = num.toString(2);
    let zw = '';
    for (const b of bits) {
        zw += (b === '1') ? '\u200C' : '\u200B';
    }
    return zw;
}

async function criarComunidadeRNP(page, context, comunidadeSlug, nomeExibicao, pinModerador, turmaId, professorEmail = null, codigoTurma = null) {
    console.log(`[RNP] Navegando para o painel de Salas de Grupo da UEMASUL...`);

    // 1. Acessa a página de criação de nova Sala de Grupo da Organização UEMASUL
    const newGroupRoomUrl = `${RNP_BASE_URL}/orgs/uemasul/group_rooms/new`;
    await page.goto(newGroupRoomUrl, { waitUntil: 'domcontentloaded', timeout: TIMEOUT_MS });

    const currentUrl = page.url();
    if (currentUrl.includes('/login') || currentUrl.includes('/users/sign_in') || currentUrl.includes('?auth=true')) {
        throw new Error('Sessão expirada no ConferênciaWeb RNP. Execute "npm run login" no terminal para atualizar o storageState.json.');
    }

    // Na criação inicial, inclui o código único da turma para que a RNP gere uma URL (slug) exclusiva
    // Em seguida, o nome de exibição é atualizado para o nome limpo da disciplina (sem T-22 / números)
    const sufixoUrl = (codigoTurma || crypto.randomBytes(3).toString('hex')).toLowerCase().replace(/[^a-z0-9]/g, '');
    const nomeCriacaoUrlUnica = `${nomeExibicao} ${sufixoUrl}`;
    console.log(`[RNP] Criando Sala de Grupo com URL única para: "${nomeExibicao}" (sufixo URL: ${sufixoUrl})...`);

    // 2. Preenche o formulário da sala
    await page.waitForSelector('#group_room_name', { timeout: 15000 });
    await page.fill('#group_room_name', nomeCriacaoUrlUnica);

    if (await page.$('#group_room_description')) {
        await page.fill('#group_room_description', `Sala de aula virtual privada da disciplina ${nomeExibicao} - SulaClass.`);
    }

    // 3. GARANTIR QUE A SALA SEJA 100% PRIVADA
    // Desmarcar o checkbox público para que a sala NÃO apareça na listagem pública da RNP
    const publicCheckbox = await page.$('#public-group-room');
    if (publicCheckbox && (await publicCheckbox.isChecked())) {
        await publicCheckbox.uncheck();
        console.log('[RNP] Sala configurada como PRIVADA (não listada publicamente na RNP).');
    }

    // 4. Submeter criação da sala de grupo e aguardar redirecionamento
    const submitBtnSelector = 'input[type="submit"][name="commit"]';
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle', timeout: TIMEOUT_MS }).catch(() => {}),
        page.click(submitBtnSelector)
    ]);

    await page.waitForTimeout(1500);

    // 5. Capturar slug gerado a partir da URL redirecionada
    const urlAposCriacao = page.url();
    let slugReal = urlAposCriacao.split('/').pop() || '';
    if (!slugReal || slugReal === 'new' || slugReal.includes('group_rooms')) {
        const linkReuniao = await page.$eval('a[href*="/uemasul/"]', el => el.href).catch(() => null);
        if (linkReuniao) {
            slugReal = linkReuniao.split('/uemasul/')[1]?.split('?')[0] || comunidadeSlug;
        } else {
            slugReal = comunidadeSlug;
        }
    }

    // 5.1. Remover o sufixo do nome visível da sala mantendo o slug (URL) único
    try {
        const editUrl = `${RNP_BASE_URL}/orgs/uemasul/group_rooms/${slugReal}/edit`;
        await page.goto(editUrl, { waitUntil: 'domcontentloaded', timeout: 15000 });
        if (await page.$('#group_room_name')) {
            await page.fill('#group_room_name', nomeExibicao);
            if (await page.$('#group_room_slug')) {
                await page.fill('#group_room_slug', slugReal);
            }
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 15000 }).catch(() => {}),
                page.click('input[type="submit"][name="commit"]')
            ]);

            // Se já existir outra sala com exatamente o mesmo nome visível, a RNP redireciona de volta para /edit;
            // nesse caso aplicamos a assinatura invisível (Zero-Width) para manter o nome limpo sem bloqueio
            if (page.url().endsWith('/edit') && (await page.$('#group_room_name'))) {
                const nomeInvisivelUnico = `${nomeExibicao}${gerarAssinaturaInvisivel(turmaId)}`;
                await page.fill('#group_room_name', nomeInvisivelUnico);
                if (await page.$('#group_room_slug')) {
                    await page.fill('#group_room_slug', slugReal);
                }
                await Promise.all([
                    page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 15000 }).catch(() => {}),
                    page.click('input[type="submit"][name="commit"]')
                ]);
            }
            console.log(`[RNP] Nome visível da sala limpo para "${nomeExibicao}" mantendo URL /uemasul/${slugReal}`);
        }
    } catch (renameErr) {
        console.log(`[AVISO] Não foi possível limpar o sufixo do nome da sala: ${renameErr.message}`);
    }

    // 6. VINCULAR O PROFESSOR DA TURMA COMO MEMBRO/MODERADOR
    if (professorEmail && !professorEmail.includes('admin') && !professorEmail.includes('noreplay.sda') && !professorEmail.includes('saladeaulauemasul')) {
        console.log(`[RNP] Vinculando professor (${professorEmail}) como Membro/Moderador da sala...`);
        try {
            const membersUrl = `${RNP_BASE_URL}/orgs/uemasul/group_rooms/${slugReal}/members`;
            await page.goto(membersUrl, { waitUntil: 'domcontentloaded', timeout: 15000 });

            const btnNovoMembro = await page.$('a:has-text("+ Novo membro"), button:has-text("+ Novo membro")');
            if (btnNovoMembro) {
                await btnNovoMembro.click();
                await page.waitForTimeout(1000);

                const s2Container = await page.$('.select2-choices, .select2-container, #s2id_autogen1');
                if (s2Container) {
                    await s2Container.click();
                    await page.keyboard.type(professorEmail, { delay: 50 });
                    await page.waitForTimeout(1000);

                    // Se houver resultado no select2, seleciona o primeiro
                    const primeiroResultado = await page.$('.select2-result-selectable, .select2-results li');
                    if (primeiroResultado) {
                        await primeiroResultado.click();
                    } else {
                        await page.keyboard.press('Enter');
                    }
                    await page.waitForTimeout(500);

                    // Remover máscaras que possam interceptar cliques
                    await page.evaluate(() => {
                        document.querySelectorAll('.select2-drop-mask').forEach(e => e.remove());
                    });

                    const submitConvite = await page.$('input[type="submit"][value="Enviar Convites"], button:has-text("Enviar Convites")');
                    if (submitConvite) {
                        await submitConvite.click({ force: true });
                        await page.waitForTimeout(1500);
                        console.log(`[RNP] Professor ${professorEmail} adicionado com sucesso à sala de grupo!`);
                    }
                }
            }
        } catch (memErr) {
            console.log(`[AVISO] Não foi possível vincular o e-mail do professor automaticamente: ${memErr.message}`);
        }
    }

    // 7. A URL pública oficial da reunião para os alunos e o professor:
    const rnpUrl = `${RNP_BASE_URL}/uemasul/${slugReal}`;

    console.log(`[RNP] Sucesso! Sala PRIVADA pronta na RNP: ${rnpUrl}`);

    return {
        rnpUrl,
        comunidadeSlug: slugReal,
        pinModerador
    };
}

// ==============================================================================
// SIMULADOR REALISTA (Para testes sem depender de rede/CAFe externa)
// ==============================================================================
async function simularCriacaoRNP(comunidadeSlug, nomeExibicao, pinModerador) {
    console.log(`[MOCK RNP] [MODO DESENVOLVIMENTO ATIVO]`);
    console.log(`[MOCK RNP] Simulando requisições ao ConferênciaWeb RNP...`);
    await new Promise(resolve => setTimeout(resolve, 2500)); // Delay realista de 2.5s

    const rnpUrl = `${RNP_BASE_URL}/webconf/${comunidadeSlug}`;
    console.log(`[MOCK RNP] Sala provisionada: ${rnpUrl}`);
    return {
        rnpUrl,
        comunidadeSlug,
        pinModerador
    };
}

// ==============================================================================
// FLUXO PRINCIPAL: PROVISIONAR 1 TURMA
// ==============================================================================
async function provisionarTurma(turmaId, nomeTurmaOpcional = null) {
    console.log(`\n=======================================================`);
    console.log(`[INÍCIO] Provisionando Turma ID: ${turmaId}`);
    console.log(`=======================================================`);

    let connection;
    let browser = null;

    try {
        connection = await getDbConnection();

        // 1. Buscar dados da turma e do professor
        const [turmas] = await connection.execute(
            `SELECT t.id, t.nome, t.codigo, t.slug, t.rnp_status, t.tipo_provisionamento,
                    u.email AS professor_email, u.nome AS professor_nome
             FROM turmas t
             JOIN usuarios u ON u.id = t.professor_id
             WHERE t.id = ?`,
            [turmaId]
        );

        if (turmas.length === 0) {
            throw new Error(`Turma ID ${turmaId} não encontrada no banco de dados.`);
        }

        const turma = turmas[0];
        const nomeFinal = nomeTurmaOpcional || turma.nome;
        const slugAmigavel = gerarSlug(nomeFinal);
        const codigoLimpo = (turma.codigo || crypto.randomBytes(3).toString('hex')).toLowerCase().replace(/[^a-z0-9]/g, '');
        const comunidadeSlug = `${slugAmigavel}-${codigoLimpo}`;
        const pinModerador = gerarPinModerador();

        console.log(`[INFO] Turma: "${nomeFinal}" | Docente: ${turma.professor_nome} (${turma.professor_email})`);

        // 2. Atualizar status para PROVISIONANDO no banco
        await connection.execute(
            `UPDATE turmas SET rnp_status = 'PROVISIONANDO', rnp_erro_msg = NULL WHERE id = ?`,
            [turmaId]
        );

        // 3. Atualizar ou criar registro na fila
        await connection.execute(
            `INSERT INTO fila_provisionamento_rnp (turma_id, status, tentativas, iniciado_em)
             VALUES (?, 'PROCESSANDO', 1, NOW())
             ON DUPLICATE KEY UPDATE status = 'PROCESSANDO', tentativas = tentativas + 1, iniciado_em = NOW()`,
            [turmaId]
        );

        let resultadoRnp;

        if (MOCK_RNP) {
            // Modo Mock
            resultadoRnp = await simularCriacaoRNP(comunidadeSlug, nomeFinal, pinModerador);
        } else {
            // Modo Real com Playwright
            if (!fs.existsSync(STORAGE_STATE_PATH)) {
                throw new Error(`Arquivo de sessão ${STORAGE_STATE_PATH} não encontrado. Execute 'npm run login' primeiro.`);
            }

            browser = await chromium.launch({
                headless: HEADLESS,
                args: ['--no-sandbox', '--disable-setuid-sandbox']
            });

            const context = await browser.newContext({
                storageState: STORAGE_STATE_PATH,
                viewport: { width: 1280, height: 720 },
                userAgent: 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36'
            });

            const page = await context.newPage();
            resultadoRnp = await criarComunidadeRNP(page, context, comunidadeSlug, nomeFinal, pinModerador, turmaId, turma.professor_email, codigoLimpo);
        }

        // 4. Salvar resultados no banco (Status = ATIVA)
        await connection.execute(
            `UPDATE turmas 
             SET rnp_status = 'ATIVA',
                 rnp_url = ?,
                 rnp_moderator_pin = ?,
                 rnp_comunidade_id = ?,
                 rnp_erro_msg = NULL,
                 updated_at = NOW()
             WHERE id = ?`,
            [resultadoRnp.rnpUrl, resultadoRnp.pinModerador, resultadoRnp.comunidadeSlug, turmaId]
        );

        // 5. Finalizar item da fila
        await connection.execute(
            `UPDATE fila_provisionamento_rnp 
             SET status = 'CONCLUIDO',
                 concluido_em = NOW(),
                 log_execucao = ?
             WHERE turma_id = ?`,
            [`Provisionado com sucesso em ${new Date().toISOString()}. URL: ${resultadoRnp.rnpUrl}`, turmaId]
        );

        // 6. Notificar no Mural da Turma
        const [profRows] = await connection.execute(
            'SELECT professor_id FROM turmas WHERE id = ?',
            [turmaId]
        );
        const professorId = profRows[0]?.professor_id || 1;

        await connection.execute(
            `INSERT INTO mural_postagens (turma_id, usuario_id, titulo, conteudo, tipo)
             VALUES (?, ?, ?, ?, 'AVISO')`,
            [
                turmaId,
                professorId,
                'Sala Oficial de Webconferência Criada!',
                `A sala exclusiva desta turma no ConferênciaWeb da RNP foi configurada e está pronta para as aulas ao vivo. Utilize o botão no topo do mural para acessar as transmissões.`
            ]
        );

        console.log(`[SUCESSO] Turma ${turmaId} provisionada com status ATIVA!`);
        return true;

    } catch (err) {
        console.error(`[FALHA] Erro ao provisionar turma ${turmaId}:`, err.message);

        if (connection) {
            try {
                await connection.execute(
                    `UPDATE turmas SET rnp_status = 'ERRO', rnp_erro_msg = ? WHERE id = ?`,
                    [err.message.substring(0, 500), turmaId]
                );
                await connection.execute(
                    `UPDATE fila_provisionamento_rnp 
                     SET status = 'FALHA',
                         log_execucao = ?
                     WHERE turma_id = ?`,
                    [`Erro: ${err.message}`, turmaId]
                );
            } catch (dbErr) {
                console.error('[ERRO DB]', dbErr.message);
            }
        }
        return false;

    } finally {
        if (browser) await browser.close();
        if (connection) await connection.end();
    }
}

// ==============================================================================
// FLUXO SECUNDÁRIO: GERAR ESTOQUE PRÉ-CRIADO (--gerar-estoque=50)
// ==============================================================================
async function gerarEstoqueSalas(quantidade) {
    console.log(`\n=======================================================`);
    console.log(`[ESTOQUE] Iniciando criação de ${quantidade} salas no ConferênciaWeb RNP...`);
    console.log(`=======================================================`);

    let connection;
    let browser = null;

    try {
        connection = await getDbConnection();
        let criadasComSucesso = 0;

        for (let i = 1; i <= quantidade; i++) {
            const hash = crypto.randomBytes(3).toString('hex');
            const comunidadeSlug = `uemasul-pool-${hash}`;
            const comunidadeNome = `UEMASUL - Sala Pool #${i.toString().padStart(2, '0')}`;
            const pinModerador = gerarPinModerador();

            console.log(`[${i}/${quantidade}] Criando sala de estoque: ${comunidadeSlug}...`);

            let resultadoRnp;
            if (MOCK_RNP) {
                resultadoRnp = await simularCriacaoRNP(comunidadeSlug, comunidadeNome, pinModerador);
            } else {
                if (!browser) {
                    browser = await chromium.launch({
                        headless: HEADLESS,
                        args: ['--no-sandbox', '--disable-setuid-sandbox']
                    });
                }
                const context = await browser.newContext({
                    storageState: STORAGE_STATE_PATH,
                    viewport: { width: 1280, height: 720 }
                });
                const page = await context.newPage();
                try {
                    resultadoRnp = await criarComunidadeRNP(page, context, comunidadeSlug, comunidadeNome, pinModerador, i);
                } finally {
                    await context.close();
                }
            }

            // Inserir no estoque
            await connection.execute(
                `INSERT INTO rnp_salas_estoque 
                 (comunidade_nome, comunidade_slug, rnp_url, rnp_moderator_pin, status)
                 VALUES (?, ?, ?, ?, 'DISPONIVEL')`,
                [comunidadeNome, resultadoRnp.comunidadeSlug, resultadoRnp.rnpUrl, resultadoRnp.pinModerador]
            );

            criadasComSucesso++;
            console.log(`[OK] Sala ${comunidadeSlug} adicionada ao estoque.`);
        }

        console.log(`\n=======================================================`);
        console.log(`[CONCLUÍDO] ${criadasComSucesso} salas adicionadas ao estoque com status DISPONIVEL!`);
        console.log(`            Novas turmas poderão ser criadas em 0 segundos.`);
        console.log(`=======================================================`);

    } catch (err) {
        console.error(`[ERRO ESTOQUE] Falha durante criação em lote:`, err.message);
    } finally {
        if (browser) await browser.close();
        if (connection) await connection.end();
    }
}

// ==============================================================================
// FLUXO TERCIÁRIO: PROCESSAR FILA PENDENTE
// ==============================================================================
async function processarFila() {
    let connection;
    try {
        connection = await getDbConnection();
        const [itens] = await connection.execute(
            `SELECT f.turma_id, t.nome 
             FROM fila_provisionamento_rnp f
             JOIN turmas t ON t.id = f.turma_id
             WHERE f.status = 'AGUARDANDO' AND f.tentativas < f.max_tentativas
             ORDER BY f.created_at ASC LIMIT 10`
        );

        console.log(`[FILA] Encontrados ${itens.length} itens aguardando processamento.`);

        for (const item of itens) {
            await provisionarTurma(item.turma_id, item.nome);
        }
    } catch (err) {
        console.error(`[ERRO FILA]`, err.message);
    } finally {
        if (connection) await connection.end();
    }
}

// ==============================================================================
// BOOTSTRAP / ENTRADA
// ==============================================================================
async function main() {
    const args = parseArguments();

    if (args.gerarEstoque) {
        await gerarEstoqueSalas(args.gerarEstoque);
    } else if (args.turmaId) {
        await provisionarTurma(args.turmaId, args.nomeTurma);
    } else if (args.processarFila) {
        await processarFila();
    } else {
        console.log(`
Uso do Robô Playwright RNP (AVA UEMASUL):
  node provisionar_sala.js --turma-id=12 [--nome="Cálculo I"]
  node provisionar_sala.js --gerar-estoque=50
  node provisionar_sala.js --processar-fila
        `);
    }
}

main().catch(err => {
    console.error('[ERRO CRÍTICO]', err);
    process.exit(1);
});
