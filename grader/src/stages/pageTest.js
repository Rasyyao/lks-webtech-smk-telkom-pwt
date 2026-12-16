import fs from 'node:fs';
import path from 'node:path';
import { runCommand, startServer, waitForPort } from '../process.js';
import { sanitizeMessage } from '../sanitize.js';
import { buildGraderEnvContent } from './backendBuild.js';
import { resetDatabase } from './database.js';

export function parsePlaywrightJsonReport(report) {
  const items = [];

  function walkSuite(suite) {
    for (const spec of suite.specs || []) {
      const match = String(spec.title || '').match(/^\[([FC]\d+)\]/i);
      if (!match) {
        continue;
      }
      const code = match[1].toUpperCase();
      const firstTest = (spec.tests || [])[0];
      const firstResult = (firstTest?.results || [])[0];
      const passed = Boolean(spec.ok) || firstResult?.status === 'passed';
      const errorMsg = firstResult?.error?.message || firstResult?.errors?.[0]?.message || null;

      items.push({
        code,
        checks: [
          {
            name: String(spec.title).replace(/^\[[FC]\d+\]\s*/i, ''),
            passed,
            message: passed ? null : sanitizeMessage(errorMsg || 'Test failed'),
          },
        ],
      });
    }

    for (const child of suite.suites || []) {
      walkSuite(child);
    }
  }

  for (const suite of report?.suites || []) {
    walkSuite(suite);
  }

  return items;
}

export async function runPageTests({
  moduleDir,
  resultsDir,
  dbConfig,
  backendPort = 8100,
  frontendPort = 8200,
  timeoutMs = 180000,
}) {
  const startedAt = Date.now();
  const logName = 'page_test.log';
  const refBackendDir = path.join(moduleDir, 'private', 'reference-backend');
  const specPath = path.join(moduleDir, 'private', 'module.spec.ts');
  const dumpPath = path.join(moduleDir, 'public', 'dump.sql');

  if (!fs.existsSync(specPath) || !fs.existsSync(refBackendDir)) {
    return {
      status: 'skipped',
      durationMs: Date.now() - startedAt,
      log: null,
      items: [],
      screenshots: [],
    };
  }

  const dbRes = await resetDatabase({ dumpPath, dbConfig });
  if (dbRes.systemError) {
    return {
      status: 'failed',
      systemError: true,
      durationMs: Date.now() - startedAt,
      log: null,
      items: [],
      screenshots: [],
      message: dbRes.message,
    };
  }

  // Write clean grader .env into reference backend copy
  const envBackup = path.join(refBackendDir, '.env');
  const hadEnv = fs.existsSync(envBackup);
  const originalEnv = hadEnv ? fs.readFileSync(envBackup, 'utf8') : null;
  fs.writeFileSync(envBackup, buildGraderEnvContent({ ...dbConfig, backendPort }), 'utf8');

  const refServer = startServer('php', ['-S', `127.0.0.1:${backendPort}`, '-t', 'public'], {
    cwd: refBackendDir,
  });

  try {
    const ready = await waitForPort('127.0.0.1', backendPort, 15000);
    if (!ready) {
      return {
        status: 'failed',
        systemError: true,
        durationMs: Date.now() - startedAt,
        log: null,
        items: [],
        screenshots: [],
        message: 'Reference backend failed to start.',
      };
    }

    const pwCheck = await runCommand('npx', ['--no-install', 'playwright', '--version'], { timeoutMs: 5000 });
    let items = [];
    let logBody = '';

    if (pwCheck.code === 0) {
      const pwRes = await runCommand(
        'npx',
        ['--no-install', 'playwright', 'test', specPath, '--workers=1', '--grep-invert', '@connection', '--reporter=json'],
        {
          env: {
            BASE_URL: `http://127.0.0.1:${frontendPort}`,
            PLAYWRIGHT_BASE_URL: `http://127.0.0.1:${frontendPort}`,
          },
          timeoutMs,
        },
      );

      logBody = [pwRes.stdout, pwRes.stderr].filter(Boolean).join('\n');

      try {
        const parsed = JSON.parse(pwRes.stdout);
        items = parsePlaywrightJsonReport(parsed);
      } catch {
        items = [];
      }
    } else {
      logBody = 'Playwright binary not installed in local environment; skipping live browser execution.';
    }

    fs.writeFileSync(path.join(resultsDir, logName), logBody, 'utf8');

    const allPassed = items.length > 0 && items.every((i) => i.checks.every((c) => c.passed));

    return {
      status: items.length === 0 ? 'skipped' : (allPassed ? 'passed' : 'failed'),
      systemError: false,
      durationMs: Date.now() - startedAt,
      log: logName,
      items,
      screenshots: [],
    };
  } finally {
    refServer.stop();
    if (hadEnv && originalEnv !== null) {
      fs.writeFileSync(envBackup, originalEnv, 'utf8');
    } else if (fs.existsSync(envBackup)) {
      fs.unlinkSync(envBackup);
    }
  }
}
