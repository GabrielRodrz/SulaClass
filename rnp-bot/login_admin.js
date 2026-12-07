/**
 * ==============================================================================
 * Robô RNP ConferênciaWeb - AVA UEMASUL
 * Script de Login e Persistência de Sessão Admin (storageState.json)
 * ==============================================================================
 * Este script é executado uma vez (ou quando a sessão expirar) pela equipe de TI.
 * Ele abre o navegador, realiza o login da Conta Institucional Admin e salva
 * todos os cookies, tokens e dados de sessão no arquivo storageState.json.
 * 
 * Uso:
 *   node login_admin.js [--auto]
 * ==============================================================================
 */

import { chromium } from 'playwright';
import fs from 'fs';
import path from 'path';
import readline from 'readline';
import dotenv from 'dotenv';
import { fileURLToPath } from 'url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

dotenv.config({ path: path.join(__dirname, '.env') });

const RNP_BASE_URL = process.env.RNP_BASE_URL || 'https://conferenciaweb.rnp.br';
const RNP_ADMIN_USER = process.env.RNP_ADMIN_USER || process.env.RNP_CAFE_USER || '';
const RNP_ADMIN_PASS = process.env.RNP_ADMIN_PASS || process.env.RNP_CAFE_PASS || '';
const RNP_CAFE_USER = process.env.RNP_CAFE_USER || 'saladeaulauemasul';
const RNP_GOOGLE_USER = process.env.RNP_GOOGLE_USER || 'noreplay.sda@uemasul.edu.br';
const STORAGE_STATE_PATH = path.resolve(__dirname, process.env.STORAGE_STATE_PATH || 'storageState.json');

const args = process.argv.slice(2);
const autoMode = args.includes('--auto');

function askQuestion(query) {
    const rl = readline.createInterface({
        input: process.stdin,
        output: process.stdout,
    });
    return new Promise(resolve => rl.question(query, ans => {
        rl.close();
        resolve(ans);
    }));
}

async function runLogin() {
    console.log('='.repeat(70));
    console.log('  UEMASUL - Autenticação Admin ConferênciaWeb (RNP)');
    console.log('  Persistência de Sessão para Robô Headless');
    console.log('='.repeat(70));
    console.log(`[INFO] Alvo: ${RNP_BASE_URL}`);
    console.log(`[INFO] Usuário CAFe: ${RNP_CAFE_USER}`);
    console.log(`[INFO] Usuário Google: ${RNP_GOOGLE_USER}`);
    console.log(`[INFO] Destino do storageState: ${STORAGE_STATE_PATH}`);
    console.log('-'.repeat(70));

    const browser = await chromium.launch({
        headless: autoMode,
        channel: 'chrome',
        args: ['--no-sandbox', '--disable-setuid-sandbox', '--disable-blink-features=AutomationControlled']
    }).catch(async () => {
        return await chromium.launch({
            headless: autoMode,
            args: ['--no-sandbox', '--disable-setuid-sandbox', '--disable-blink-features=AutomationControlled']
        });
    });

    const context = await browser.newContext({
        viewport: { width: 1280, height: 800 },
        userAgent: 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36'
    });

    const page = await context.newPage();

    try {
        console.log('[1/4] Acessando autenticação federada CAFe (/users/shibboleth) no ConferênciaWeb RNP...');
        const cafeUser = RNP_CAFE_USER || RNP_ADMIN_USER || 'saladeaulauemasul';
        const cafePass = RNP_ADMIN_PASS || '1q2w3e4r5t';

        await page.goto(`${RNP_BASE_URL}/users/shibboleth`, { waitUntil: 'networkidle', timeout: 45000 });
        await page.waitForTimeout(1500);

        // Na tela WAYF da CAFe (ds.cafe.rnp.br), redirecionar diretamente para o IdP Shibboleth da UEMASUL
        const UEMASUL_IDP_ENTITY_ID = 'https://idpuemasul.uemasul.edu.br/idp/shibboleth';
        if (page.url().includes('ds.cafe.rnp.br') || page.url().includes('WAYF')) {
            console.log('[2/4] Selecionando IdP CAFe da UEMASUL (idpuemasul.uemasul.edu.br)...');
            const parsedWayf = new URL(page.url());
            const returnUrl = parsedWayf.searchParams.get('return');
            if (returnUrl) {
                const sep = returnUrl.includes('?') ? '&' : '?';
                const dsRedirectUrl = `${returnUrl}${sep}entityID=${encodeURIComponent(UEMASUL_IDP_ENTITY_ID)}`;
                await page.goto(dsRedirectUrl, { waitUntil: 'domcontentloaded', timeout: 45000 });
                await page.waitForTimeout(2000);
            }
        }

        // Caso já esteja na página do IdP da UEMASUL (idpuemasul.uemasul.edu.br), preencher usuário (saladeaulauemasul) e senha
        if (!page.url().includes('conferenciaweb.rnp.br')) {
            console.log(`[3/4] Autenticando no IdP CAFe (${page.url()}) com o usuário "${cafeUser}"...`);
            await page.waitForSelector('input[name="j_username"], input#username, input[name="username"], input[type="password"]', { timeout: 15000 }).catch(() => {});

            const pageInfo = await page.evaluate(() => {
                const inputs = Array.from(document.querySelectorAll('input, button')).map(el => ({
                    tag: el.tagName,
                    type: el.type || '',
                    name: el.name || '',
                    id: el.id || '',
                    value: el.value || '',
                    text: (el.textContent || '').trim()
                }));
                return { title: document.title, inputs };
            });
            console.log('[CAFe] Campos no IdP:', JSON.stringify(pageInfo.inputs));

            const idpUser = page.locator('input[name="j_username"], input#username, input[name="username"]').first();
            const idpPass = page.locator('input[name="j_password"], input#password, input[name="password"], input[type="password"]').first();

            if (await idpUser.count() > 0 && await idpPass.count() > 0) {
                await idpUser.fill(cafeUser);
                await idpPass.fill(cafePass);

                await Promise.all([
                    page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 35000 }).catch(() => {}),
                    page.evaluate(() => {
                        const form = document.querySelector('form');
                        if (form) form.submit();
                    })
                ]);
                await page.waitForTimeout(4000);
                console.log(`[CAFe] URL após submit no IdP: ${page.url()}`);

                // Aceitar tela de consentimento de atributos da CAFe / SAML Post se exibida
                for (let step = 0; step < 5; step++) {
                    const curUrl = page.url();
                    if (curUrl.includes('conferenciaweb.rnp.br') && !curUrl.includes('/shibboleth') && !curUrl.includes('Shibboleth.sso')) {
                        break;
                    }
                    const hasForm = await page.evaluate(() => {
                        const btn = document.querySelector('input[type="submit"][name="_eventId_proceed"], button[type="submit"][name="_eventId_proceed"], input[type="submit"][value*="Aceitar"], input[type="submit"][value*="Confirmar"]');
                        if (btn) {
                            btn.click();
                            return 'clicked:' + (btn.value || btn.name);
                        }
                        const samlInput = document.querySelector('input[name="SAMLResponse"]');
                        if (samlInput) {
                            const f = samlInput.closest('form') || document.querySelector('form');
                            if (f) {
                                f.submit();
                                return 'saml_submitted';
                            }
                        }
                        return null;
                    });
                    if (hasForm) {
                        console.log(`[CAFe] Passo intermediário (${hasForm}) em ${curUrl}...`);
                        await page.waitForTimeout(4000);
                    } else {
                        await page.waitForTimeout(2000);
                    }
                }
            }
        }

        // Se estiver no modo interativo e ainda não redirecionou para o ConferênciaWeb, aguarda conclusão na janela
        if (!autoMode && (!page.url().includes('conferenciaweb.rnp.br') || page.url().includes('/login') || page.url().includes('auth=true'))) {
            console.log('[AGUARDANDO] Conclua o login CAFe na janela aberta. O script salvará a sessão assim que entrar no ConferênciaWeb...');
            for (let s = 0; s < 180; s++) {
                const cur = page.url();
                if (cur.includes('conferenciaweb.rnp.br') && !cur.includes('/login') && !cur.includes('auth=true') && !cur.includes('/shibboleth')) {
                    break;
                }
                await page.waitForTimeout(1000);
            }
        }

        const finalUrl = page.url();
        console.log(`[INFO] URL final: ${finalUrl}`);

        if (!finalUrl.includes('conferenciaweb.rnp.br') || finalUrl.includes('/login') || finalUrl.includes('auth=true')) {
            throw new Error(`Autenticação não concluída (URL atual: ${finalUrl}). Conclua a verificação na janela do navegador.`);
        }

        console.log('[4/4] Salvando estado de sessão (cookies e storage)...');
        await context.storageState({ path: STORAGE_STATE_PATH });

        console.log('='.repeat(70));
        console.log(`[SUCESSO] Sessão salva com sucesso em: ${STORAGE_STATE_PATH}`);
        console.log('          O robô headless agora usará este arquivo para provisionar salas');
        console.log('          automaticamente sem necessidade de login manual.');
        console.log('='.repeat(70));

    } catch (err) {
        console.error('[ERRO] Falha durante o processo de autenticação:', err.message);
    } finally {
        await browser.close();
    }
}

runLogin();

