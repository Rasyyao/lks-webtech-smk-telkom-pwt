import fs from 'node:fs';
import path from 'node:path';
import { runCommand, startServer, waitForPort } from '../process.js';
import { resetDatabase } from './database.js';
import {
  formatPlaywrightLog,
  parsePlaywrightJsonReport,
  preparePlaywrightWorkspace,
  resolvePlaywrightRunner,
} from './pageTest.js';

export async function runConnectionTests({
  backendDir,
  moduleDir,
  resultsDir,
  workDir = null,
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

  const pwRunner = await resolvePlaywrightRunner();
  if (!pwRunner) {
    fs.writeFileSync(
      path.join(resultsDir, logName),
      'Playwright not installed locally; connection test skipped.\nInstall once with: cd grader && npm install @playwright/test && npx playwright install chromium',
      'utf8',
    );
    return {
      status: 'skipped',
      connectionStatus: 'skipped',
      durationMs: Date.now() - startedAt,
      log: logName,
      items: [],
    };
  }

  const dbRes = await resetDatabase({ dumpPath, dbConfig, workDir });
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

  const pwWorkspace = preparePlaywrightWorkspace({
    workDir,
    specPath,
    stageTag: 'connection',
    nodeModulesDir: pwRunner.nodeModulesDir,
    frontendPort,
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

    const pwRes = await runCommand(
      pwRunner.command,
      [
        ...pwRunner.prefixArgs,
        'test',
        pwWorkspace.specFile,
        '--config',
        pwWorkspace.configFile,
        '--workers=1',
        '--grep',
        '@connection',
      ],
      {
        cwd: pwWorkspace.pwDir,
        env: {
          BASE_URL: `http://127.0.0.1:${frontendPort}`,
          PLAYWRIGHT_BASE_URL: `http://127.0.0.1:${frontendPort}`,
          ...(process.env.PLAYWRIGHT_BROWSERS_PATH ? { PLAYWRIGHT_BROWSERS_PATH: process.env.PLAYWRIGHT_BROWSERS_PATH } : {}),
        },
        timeoutMs,
      },
    );

    let parsed = null;
    let items = [];
    try {
      parsed = JSON.parse(pwRes.stdout);
      items = parsePlaywrightJsonReport(parsed);
    } catch {
      items = [];
    }

    fs.writeFileSync(
      path.join(resultsDir, logName),
      formatPlaywrightLog(items, parsed, pwRes.stdout, pwRes.stderr),
      'utf8',
    );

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
    pwWorkspace.cleanup();
  }
}
