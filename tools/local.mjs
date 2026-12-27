// Runs the site on your own computer: `node tools/local.mjs`
// Needs Git, Node 20+, PHP 8 and a running MySQL (XAMPP has both PHP and MySQL).
// Builds the same assets as GitHub Actions, prepares the database, then starts PHP's built-in server.
// `--check` stops after one successful page load (used by the tests).

import { execFileSync, execSync, spawn } from 'node:child_process';
import { createHash } from 'node:crypto';
import { copyFileSync, existsSync, mkdirSync, readdirSync, readFileSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
process.chdir(root);
const address = '127.0.0.1:8000';
const check = process.argv.includes('--check');

// Keep these two in step with .github/actions/build-assets/action.yml.
const SOURCE_REF = 'b455c44d84179c756ed944bd29cec5cac85be731';
const TAILWIND = 'v4.3.3';

const step = (text) => console.log(`\n== ${text}`);
const run = (command, args, options = {}) => execFileSync(command, args, { stdio: 'inherit', ...options });

function findPhp() {
  for (const php of [process.env.PHP, 'php', 'C:\\xampp\\php\\php.exe', '/Applications/XAMPP/bin/php', '/opt/lampp/bin/php']) {
    if (!php) continue;
    try {
      execFileSync(php, ['-v'], { stdio: 'ignore' });
      return php;
    } catch { /* try the next one */ }
  }
  throw new Error('PHP was not found. Install XAMPP, or set the PHP variable to the path of php.exe.');
}

async function download(url) {
  const response = await fetch(url);
  if (!response.ok) throw new Error(`Download failed (${response.status}): ${url}`);
  return Buffer.from(await response.arrayBuffer());
}

async function tailwind() {
  const os = { win32: 'windows', darwin: 'macos', linux: 'linux' }[process.platform];
  const name = `tailwindcss-${os}-${process.arch}${os === 'windows' ? '.exe' : ''}`;
  const file = join(root, '.site-source', `${TAILWIND}-${name}`);
  if (!existsSync(file)) {
    const base = `https://github.com/tailwindlabs/tailwindcss/releases/download/${TAILWIND}`;
    const sums = (await download(`${base}/sha256sums.txt`)).toString();
    const expected = sums.split('\n').find((line) => line.trim().endsWith(name))?.split(/\s+/)[0];
    const binary = await download(`${base}/${name}`);
    if (createHash('sha256').update(binary).digest('hex') !== expected) throw new Error('Tailwind checksum does not match.');
    writeFileSync(file, binary, { mode: 0o755 });
  }
  return file;
}

async function build() {
  const source = join(root, '.site-source');
  if (!existsSync(join(source, 'app', 'fonts'))) {
    step('Getting fonts and the hall model from the Next.js repository');
    mkdirSync(source, { recursive: true });
    const git = (...args) => run('git', ['-C', source, ...args]);
    git('init', '-q');
    git('config', 'core.sparseCheckout', 'true');
    mkdirSync(join(source, '.git', 'info'), { recursive: true });
    writeFileSync(join(source, '.git', 'info', 'sparse-checkout'), '/app/fonts/\n/public/models/\n/package.json\n/package-lock.json\n');
    git('fetch', '-q', '--depth', '1', 'https://github.com/saman2079/nima_bagherzadeh', SOURCE_REF);
    git('checkout', '-q', 'FETCH_HEAD');
  }
  if (!existsSync(join(source, 'node_modules', 'three'))) {
    step('Installing packages (first time only, a few minutes)');
    execSync('npm ci --ignore-scripts --no-audit --no-fund', { cwd: source, stdio: 'inherit' });
  }

  step('Building CSS and JavaScript');
  const esbuild = createRequire(join(source, 'package.json'))('esbuild');
  for (const [entry, out, target] of [['editor.js', 'editor.js', 'es2019'], ['cinema3d.ts', 'cinema3d.js', 'es2020']]) {
    esbuild.buildSync({
      entryPoints: [join('js-src', entry)], outfile: join('public', 'assets', 'js', out),
      bundle: true, minify: true, format: 'iife', target, nodePaths: [join(source, 'node_modules')], logLevel: 'warning',
    });
  }
  run(await tailwind(), ['--input', 'styles/app.css', '--output', 'public/assets/app.css', '--minify']);

  mkdirSync(join('public', 'assets', 'fonts'), { recursive: true });
  for (const font of readdirSync(join(source, 'app', 'fonts')).filter((f) => f.endsWith('.ttf'))) {
    copyFileSync(join(source, 'app', 'fonts', font), join('public', 'assets', 'fonts', font));
  }
  mkdirSync(join('public', 'assets', 'models'), { recursive: true });
  copyFileSync(join(source, 'public', 'models', 'hall.glb'), join('public', 'assets', 'models', 'hall.glb'));
}

async function database(php) {
  step('Preparing the database');
  if (!existsSync('app/config.php')) {
    // XAMPP's default account. Edit app/config.php if yours is different.
    writeFileSync('app/config.php', `<?php
return [
    'db' => ['host' => '127.0.0.1', 'name' => 'nima', 'user' => 'root', 'password' => ''],
    'setup_key' => '',
];
`);
  }
  let content = readFileSync('tests/fixtures/content.json');
  try {
    content = await download('https://nima-bagherzadeh.vercel.app/api/public/content');
  } catch {
    console.log('The current site could not be reached, using sample content.');
  }
  writeFileSync(join('.site-source', 'content.json'), content);
  run(php, ['tools/local-db.php', join('.site-source', 'content.json')]);
}

try {
  const php = findPhp();
  await build();
  await database(php);

  step(`Starting http://${address}  (Ctrl+C to stop)`);
  console.log('Admin panel: /admin   email: admin@example.com   password: local-admin-1234');
  const server = spawn(php, ['-S', address, '-t', 'public', 'public/index.php'], { stdio: check ? 'ignore' : 'inherit' });
  if (check) {
    let status = 0;
    for (let i = 0; i < 30 && status !== 200; i++) {
      await new Promise((done) => setTimeout(done, 500));
      status = await fetch(`http://${address}/`).then((r) => r.status, () => 0);
    }
    server.kill();
    if (status !== 200) throw new Error(`The home page answered ${status}.`);
    console.log('OK: the home page loads.');
  }
} catch (error) {
  console.error(`\nERROR: ${error.message}`);
  process.exit(1);
}
