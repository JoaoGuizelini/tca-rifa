import assert from 'node:assert/strict';
import { chromium } from 'playwright-core';

// Exercise the actual Compose HTTP server; CLI tests cannot catch lost DB_* variables.
const base = process.env.LOGIN_TEST_URL || 'http://localhost:5173';
const browser = await chromium.launch({ channel: 'msedge', headless: true });
let token;
const context = await browser.newContext();
try {
  const page = await context.newPage();
  const errors = [];
  page.on('pageerror', (error) => errors.push(error.message));
  await page.goto(base);
  await page.getByLabel('E-mail', { exact: true }).fill(
    process.env.LOGIN_TEST_EMAIL || 'alex@bilhete.test',
  );
  await page.getByLabel('Senha', { exact: true }).fill('senha-incorreta');
  const rejected = page.waitForResponse((r) => r.url().endsWith('/api/login'));
  await page.getByRole('button', { name: 'Entrar', exact: true }).click();
  assert.equal((await rejected).status(), 422);
  await page.getByLabel('Senha', { exact: true }).fill(
    process.env.LOGIN_TEST_PASSWORD || 'Bilhete123!',
  );
  const accepted = page.waitForResponse((r) => r.url().endsWith('/api/login'));
  await page.getByRole('button', { name: 'Entrar', exact: true }).click();
  assert.equal((await accepted).status(), 200);
  await page.getByRole('heading', { name: 'Explore as campanhas', exact: true }).waitFor();
  token = await page.evaluate(() => sessionStorage.getItem('bilhete_access_token'));
  assert.ok(token);
  await page.reload();
  await page.getByRole('heading', { name: 'Explore as campanhas', exact: true }).waitFor();
  assert.equal((await context.request.get(base + '/api/eu')).status(), 401);
  await page.getByRole('button', { name: 'Sair', exact: true }).click();
  await page.getByRole('heading', { name: 'Boas-vindas.', exact: true }).waitFor();
  assert.equal(await page.evaluate(() => sessionStorage.getItem('bilhete_access_token')), null);
  assert.equal((await context.request.get(base + '/api/eu', {
    headers: { Authorization: 'Bearer ' + token },
  })).status(), 401);
  assert.deepEqual(errors, []);
  console.log('OK: Compose real, senha incorreta, login, recarga, acesso protegido e logout.');
} finally {
  if (token) await context.request.post(base + '/api/logout', {
    headers: { Authorization: 'Bearer ' + token },
  }).catch(() => {});
  await browser.close();
}
