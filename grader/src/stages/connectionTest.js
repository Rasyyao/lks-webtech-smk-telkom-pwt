import fs from 'node:fs';
import path from 'node:path';
import { runCommand, startServer, waitForPort } from '../process.js';
import { resetDatabase } from './database.js';
import { parsePlaywrightJsonReport } from './pageTest.js';

export async function runConnectionTests({
  backendDir,
  moduleDir,
  resultsDir,
  dbConfig,
  backendPort = 8100,
  frontendPort = 8200,
  timeoutMs = 90000,
}) {
  const startedAt = Date.now();
  const logName = 'connection_test.log';
  const specPath = path.join(moduleDir, 'private', 'module.spec.ts');
  const dumpPath = path.join(moduleDir, 'public', 'dump.sql');

  if (!backendDir || !fs.existsSync(specPath)) {
    return {
      status: 'skipped',
      connectionStatus: 'skipped',
      durationMs: Date.now() - startedAt,
      log: null,
      items: [],
    };
  }

  const dbRes = await resetDatabase({ dumpPath, dbConfig });
  if (dbRes.systemError) {
    return {
      status: 'failed',
      connectionStatus: 'failed',
      systemError: true,
      durationMs: Date.now() - startedAt,
      log: null,
      items: [],
      message: dbRes.message,
    };
  }

  const studentServer = startServer('php', ['-S', `127.0.0.1:${backendPort}`, '-t', 'public'], {
    cwd: backendDir,
  });

  try {
    const ready = await waitForPort('127.0.0.1', backendPort, 15000);
    if (!ready) {
      fs.writeFileSync(path.join(resultsDir, logName), 'Student backend did not answer on port 8100.', 'utf8');
      return {
        status: 'failed',
        connectionStatus: 'failed',
        durationMs: Date.now() - startedAt,
        log: logName,
        items: [],
      };
    }

    const pwCheck = await runCommand('npx', ['--no-install', 'playwright', '--version'], { timeoutMs: 5000 });
    if (pwCheck.code !== 0) {
      fs.writeFileSync(path.join(resultsDir, logName), 'Playwright not installed locally; connection test skipped.', 'utf8');
      return {
        status: 'skipped',
        connectionStatus: 'skipped',
        durationMs: Date.now() - startedAt,
        log: logName,
        items: [],
      };
    }

    const pwRes = await runCommand(
      'npx',
      ['--no-install', 'playwright', 'test', specPath, '--workers=1', '--grep', '@connection', '--reporter=json'],
      {
        env: {
          BASE_URL: `http://127.0.0.1:${frontendPort}`,
          PLAYWRIGHT_BASE_URL: `http://127.0.0.1:${frontendPort}`,
        },
        timeoutMs,
      },
    );

    fs.writeFileSync(path.join(resultsDir, logName), [pwRes.stdout, pwRes.stderr].filter(Boolean).join('\n'), 'utf8');

    let items = [];
    try {
      items = parsePlaywrightJsonReport(JSON.parse(pwRes.stdout));
    } catch {
      items = [];
    }

    const passed = items.length > 0 && items.every((i) => i.checks.every((c) => c.passed));

    return {
      status: passed ? 'passed' : 'failed',
      connectionStatus: passed ? 'passed' : 'failed',
      durationMs: Date.now() - startedAt,
      log: logName,
      items,
    };
  } finally {
    studentServer.stop();
  }
}
