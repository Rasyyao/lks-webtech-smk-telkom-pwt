import assert from 'node:assert/strict';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import test from 'node:test';
import { fileURLToPath } from 'node:url';
import { gradeSubmission } from '../src/index.js';
import { isPortOpen, runCommand } from '../src/process.js';
import { sanitizeMessage } from '../src/sanitize.js';
import { generateEphemeralDbName } from '../src/stages/database.js';
import { buildExpect } from '../src/stages/endpointTest.js';
import { prepareBackend } from '../src/stages/prepare.js';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const repoRoot = path.resolve(__dirname, '..', '..');
const sampleModuleDir = path.join(repoRoot, 'modules', 'sample-01');

async function zipDirectory(sourceDir, outZip) {
  const script = [
    'import os, sys, zipfile',
    'src, out = sys.argv[1], sys.argv[2]',
    'with zipfile.ZipFile(out, "w", zipfile.ZIP_DEFLATED) as zf:',
    '  for root, dirs, files in os.walk(src):',
    '    for f in files:',
    '      full = os.path.join(root, f)',
    '      zf.write(full, os.path.relpath(full, src))',
  ].join('\n');

  const res = await runCommand('python3', ['-c', script, sourceDir, outZip], { timeoutMs: 15000 });
  assert.equal(res.code, 0, `Failed to zip ${sourceDir}: ${res.stderr}`);
}

test('sanitizeMessage removes ANSI codes, file paths, stack traces, and truncates to 500 chars', () => {
  const dirty = '\x1B[31mError in /var/www/lks/app/Test.php\x1B[0m\n  at Object.<anonymous> (/srv/grader/run.js:12:4)\n#0 /var/www/lks/vendor/file.php';
  const clean = sanitizeMessage(dirty);
  assert.equal(clean.includes('\x1B'), false);
  assert.equal(clean.includes('/var/www/lks'), false);
  assert.equal(clean.includes('/srv/grader'), false);
  assert.equal(clean.includes('#0'), false);

  const longText = 'a'.repeat(700);
  assert.equal(sanitizeMessage(longText).length, 500);
});

test('runCommand enforces minimal environment and kills timed-out infinite loops', async () => {
  process.env.SECRET_WEBSITE_APP_KEY = 'must-not-leak';
  const envRes = await runCommand('node', ['-e', 'console.log(process.env.SECRET_WEBSITE_APP_KEY || "CLEAN")']);
  assert.equal(envRes.code, 0);
  assert.equal(envRes.stdout.trim(), 'CLEAN');
  delete process.env.SECRET_WEBSITE_APP_KEY;

  const loopRes = await runCommand('node', ['-e', 'while (true) {}'], { timeoutMs: 300 });
  assert.equal(loopRes.timedOut, true);
});

test('grader passes all 5 items on reference backend, fails only B4 on broken copy, and leaves ports free', async () => {
  const tmpDir = fs.mkdtempSync(path.join(os.tmpdir(), 'lks-grader-test-'));
  const refZip = path.join(tmpDir, 'ref.zip');
  const brokenZip = path.join(tmpDir, 'broken.zip');
  const sqliteFile = path.join(tmpDir, 'grading.sqlite');
  const refResults = path.join(tmpDir, 'ref-results');
  const brokenResults = path.join(tmpDir, 'broken-results');
  const refWork = path.join(tmpDir, 'ref-work');
  const brokenWork = path.join(tmpDir, 'broken-work');

  try {
    await zipDirectory(path.join(sampleModuleDir, 'private', 'reference-backend'), refZip);
    await zipDirectory(path.join(sampleModuleDir, 'private', 'broken-backend'), brokenZip);

    // Reference backend -> all 5 items (B1..B5) pass
    const refResult = await gradeSubmission({
      submissionId: 101,
      backendZip: refZip,
      moduleDir: sampleModuleDir,
      resultsDir: refResults,
      workDir: refWork,
      dbConfig: { connection: 'sqlite', database: sqliteFile },
      backendPort: 8100,
    });

    assert.equal(refResult.status, 'graded');
    assert.equal(refResult.items.length, 5);
    for (const item of refResult.items) {
      assert.ok(item.checks.length > 0, `Item ${item.code} should have checks`);
      assert.ok(item.checks.every((c) => c.passed), `Item ${item.code} should pass all checks`);
    }
    assert.equal(fs.existsSync(refWork), false, 'Work folder must be deleted after run');

    // Broken backend -> fails ONLY B4
    const brokenResult = await gradeSubmission({
      submissionId: 102,
      backendZip: brokenZip,
      moduleDir: sampleModuleDir,
      resultsDir: brokenResults,
      workDir: brokenWork,
      dbConfig: { connection: 'sqlite', database: sqliteFile },
      backendPort: 8100,
    });

    assert.equal(brokenResult.status, 'graded');
    assert.equal(brokenResult.items.length, 5);
    const failedCodes = brokenResult.items
      .filter((item) => item.checks.some((c) => !c.passed))
      .map((item) => item.code);
    assert.deepEqual(failedCodes, ['B4']);
    assert.equal(fs.existsSync(brokenWork), false, 'Work folder must be deleted after broken run');

    // Wait briefly for OS socket teardown, then confirm ports 8100 and 8200 are free
    await new Promise((r) => setTimeout(r, 400));
    assert.equal(await isPortOpen('127.0.0.1', 8100), false, 'Port 8100 must be free');
    assert.equal(await isPortOpen('127.0.0.1', 8200), false, 'Port 8200 must be free');
  } finally {
    fs.rmSync(tmpDir, { recursive: true, force: true });
  }
});

test('frontend build serves reference frontend on port 8200 and cleans up afterwards', async () => {
  const tmpDir = fs.mkdtempSync(path.join(os.tmpdir(), 'lks-fe-test-'));
  const feZip = path.join(tmpDir, 'fe.zip');
  const resultsDir = path.join(tmpDir, 'results');
  const workDir = path.join(tmpDir, 'work');
  const sqliteFile = path.join(tmpDir, 'grading.sqlite');

  try {
    await zipDirectory(path.join(sampleModuleDir, 'private', 'reference-frontend'), feZip);

    const res = await gradeSubmission({
      submissionId: 103,
      backendZip: null,
      frontendZip: feZip,
      moduleDir: sampleModuleDir,
      resultsDir,
      workDir,
      dbConfig: { connection: 'sqlite', database: sqliteFile },
      backendPort: 8100,
      frontendPort: 8200,
    });

    assert.equal(res.status, 'graded');
    const feBuildStage = res.stages.find((s) => s.name === 'frontend_build');
    assert.equal(feBuildStage?.status, 'passed');
    assert.equal(fs.existsSync(workDir), false, 'Work folder must be deleted');

    await new Promise((r) => setTimeout(r, 300));
    assert.equal(await isPortOpen('127.0.0.1', 8100), false, 'Port 8100 must be free');
    assert.equal(await isPortOpen('127.0.0.1', 8200), false, 'Port 8200 must be free');
  } finally {
    fs.rmSync(tmpDir, { recursive: true, force: true });
  }
});

test('prepareBackend auto-unwraps a single top-level Finder wrapper folder and ignores __MACOSX', async () => {
  const tmpDir = fs.mkdtempSync(path.join(os.tmpdir(), 'lks-unwrap-test-'));
  const wrappedZip = path.join(tmpDir, 'reference-backend.zip');
  const workDir = path.join(tmpDir, 'work');

  try {
    const script = [
      'import sys, zipfile',
      'with zipfile.ZipFile(sys.argv[1], "w") as zf:',
      '  zf.writestr("reference-backend/", "")',
      '  zf.writestr("__MACOSX/._reference-backend", "junk")',
      '  zf.writestr("reference-backend/composer.json", "{}")',
      '  zf.writestr("reference-backend/composer.lock", "{}")',
      '  zf.writestr("reference-backend/artisan", "#!/usr/bin/env php")',
      '  zf.writestr("reference-backend/routes/api.php", "<?php")',
      '  zf.writestr("__MACOSX/reference-backend/._composer.json", "junk")',
      '  zf.writestr("reference-backend/.DS_Store", "junk")',
    ].join('\n');

    const res = await runCommand('python3', ['-c', script, wrappedZip], { timeoutMs: 15000 });
    assert.equal(res.code, 0);

    const prep = await prepareBackend({ zipPath: wrappedZip, workDir });
    assert.equal(prep.ok, true, prep.reason);
    assert.equal(fs.existsSync(path.join(prep.backendDir, 'composer.json')), true);
    assert.equal(fs.existsSync(path.join(prep.backendDir, 'routes', 'api.php')), true);
    assert.equal(fs.existsSync(path.join(prep.backendDir, '__MACOSX')), false);
  } finally {
    fs.rmSync(tmpDir, { recursive: true, force: true });
  }
});

test('generateEphemeralDbName creates unique SQL-safe randomized database names per run', () => {
  const name1 = generateEphemeralDbName(42, 'grading_run');
  const name2 = generateEphemeralDbName(42, 'grading_run');

  assert.match(name1, /^grading_run_42_[0-9a-f]{8}$/);
  assert.match(name2, /^grading_run_42_[0-9a-f]{8}$/);
  assert.notEqual(name1, name2);
});

test('buildExpect supports Chai chains used by Postman v2.1 grading suites', () => {
  buildExpect({ id: 1, name: 'Course', score: 99.5, tags: ['php', 'vue'] }).to.include.keys('id', 'name');
  buildExpect({ id: 1 }).to.have.property('id', 1);
  buildExpect({ id: 1 }).to.not.have.property('password');
  buildExpect(99.5).to.be.closeTo(100, 0.5);
  buildExpect(null).to.be.null;
  buildExpect('abc123').to.not.be.empty;
  buildExpect('abc123').to.match(/^[a-z0-9]+$/);
  buildExpect(['a', 'b', 'c']).to.include.members(['a', 'c']);
  assert.throws(() => buildExpect({ id: 1 }).to.have.property('missing'));
  assert.throws(() => buildExpect('').to.not.be.empty);
});
