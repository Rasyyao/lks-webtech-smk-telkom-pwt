import fs from 'node:fs';
import path from 'node:path';
import vm from 'node:vm';
import { runCommand, startServer, waitForPort } from '../process.js';
import { sanitizeMessage } from '../sanitize.js';

export function extractItemCode(name) {
  const match = String(name || '').match(/^\[([A-Z]\d+)\]/i);
  return match ? match[1].toUpperCase() : null;
}

export function parseNewmanReport(reportJson) {
  const executions = reportJson?.run?.executions || [];
  const items = [];

  for (const exec of executions) {
    const code = extractItemCode(exec?.item?.name);
    if (!code) {
      continue;
    }

    const checks = (exec.assertions || []).map((assertion) => ({
      name: String(assertion.assertion || 'Assertion'),
      passed: !assertion.error,
      message: assertion.error ? sanitizeMessage(assertion.error.message || assertion.error.test) : null,
    }));

    items.push({ code, checks });
  }

  return items;
}

function flattenRequests(items, acc = []) {
  for (const item of items || []) {
    if (Array.isArray(item.item)) {
      flattenRequests(item.item, acc);
    } else if (item.request) {
      acc.push(item);
    }
  }
  return acc;
}

function interpolate(str, vars) {
  return String(str || '').replace(/\{\{([^}]+)\}\}/g, (_, key) => {
    const k = key.trim();
    return vars.has(k) ? String(vars.get(k)) : '';
  });
}

function buildExpect(actual) {
  const expectObj = {
    to: {
      have: {
        status(expected) {
          if (actual !== expected) {
            throw new Error(`Expected status ${expected}, received ${actual}`);
          }
        },
      },
      be: {
        a(type) {
          if (typeof actual !== type) {
            throw new Error(`Expected type ${type}, received ${typeof actual}`);
          }
          return {
            and: {
              not: {
                get empty() {
                  if (!actual || actual.length === 0) {
                    throw new Error('Expected value not to be empty');
                  }
                  return true;
                },
              },
            },
          };
        },
        an(type) {
          if (type === 'array' && !Array.isArray(actual)) {
            throw new Error('Expected an array');
          }
        },
        at: {
          least(min) {
            if (actual < min) {
              throw new Error(`Expected at least ${min}, received ${actual}`);
            }
          },
        },
      },
      eql(expected) {
        if (actual !== expected) {
          throw new Error(`Expected: ${JSON.stringify(expected)}. Received: ${JSON.stringify(actual)}`);
        }
      },
      include(val) {
        if (!Array.isArray(actual) || !actual.includes(val)) {
          throw new Error(`Expected ${JSON.stringify(actual)} to include ${JSON.stringify(val)}`);
        }
      },
    },
  };
  return expectObj;
}

async function runCollectionInNode(collectionPath, baseUrl) {
  const collection = JSON.parse(fs.readFileSync(collectionPath, 'utf8'));
  const requests = flattenRequests(collection.item);
  const vars = new Map([['base_url', baseUrl]]);
  const results = [];

  for (const reqItem of requests) {
    const code = extractItemCode(reqItem.name);
    if (!code) {
      continue;
    }

    const method = (reqItem.request.method || 'GET').toUpperCase();
    const rawUrl = typeof reqItem.request.url === 'string'
      ? reqItem.request.url
      : reqItem.request.url?.raw || '';
    const url = interpolate(rawUrl, vars);

    const headers = {};
    for (const h of reqItem.request.header || []) {
      if (h.key) {
        headers[h.key] = interpolate(h.value || '', vars);
      }
    }

    const bodyRaw = reqItem.request.body?.raw ? interpolate(reqItem.request.body.raw, vars) : undefined;
    let statusCode = 0;
    let responseText = '';

    try {
      const resp = await fetch(url, {
        method,
        headers,
        body: ['GET', 'HEAD'].includes(method) ? undefined : bodyRaw,
      });
      statusCode = resp.status;
      responseText = await resp.text();
    } catch (err) {
      results.push({
        code,
        checks: [{ name: 'Request succeeded', passed: false, message: sanitizeMessage(err.message) }],
      });
      continue;
    }

    const checks = [];
    const testEvent = (reqItem.event || []).find((e) => e.listen === 'test');
    const scriptCode = Array.isArray(testEvent?.script?.exec) ? testEvent.script.exec.join('\n') : '';

    const pm = {
      response: {
        code: statusCode,
        to: {
          have: {
            status(expected) {
              if (statusCode !== expected) {
                throw new Error(`Expected status ${expected}, received ${statusCode}`);
              }
            },
          },
        },
        json() {
          return JSON.parse(responseText);
        },
      },
      expect: (val) => buildExpect(val),
      collectionVariables: {
        set: (k, v) => vars.set(k, v),
        get: (k) => vars.get(k),
      },
      test(testName, fn) {
        try {
          fn();
          checks.push({ name: String(testName), passed: true, message: null });
        } catch (err) {
          checks.push({ name: String(testName), passed: false, message: sanitizeMessage(err.message) });
        }
      },
    };

    try {
      vm.runInNewContext(scriptCode, { pm }, { timeout: 5000 });
    } catch (err) {
      checks.push({ name: 'Test script execution', passed: false, message: sanitizeMessage(err.message) });
    }

    results.push({ code, checks });
  }

  return results;
}

export async function runEndpointTests({
  backendDir,
  collectionPath,
  resultsDir,
  port = 8100,
  timeoutMs = 120000,
}) {
  const startedAt = Date.now();
  const baseUrl = `http://127.0.0.1:${port}/api`;
  const logName = 'endpoint_test.log';

  const server = startServer('php', ['-S', `127.0.0.1:${port}`, '-t', 'public'], {
    cwd: backendDir,
  });

  try {
    const ready = await waitForPort('127.0.0.1', port, 15000);
    if (!ready) {
      fs.writeFileSync(path.join(resultsDir, logName), `Backend did not answer on port ${port}.\n${server.getLogs()}`, 'utf8');
      return {
        status: 'failed',
        durationMs: Date.now() - startedAt,
        log: logName,
        items: [],
      };
    }

    // Prefer Newman when installed; otherwise fall back to built-in Postman v2.1 runner
    const newmanCheck = await runCommand('which', ['newman'], { timeoutMs: 5000 });
    let items = [];
    let logBody = '';

    if (newmanCheck.code === 0 && newmanCheck.stdout.trim() !== '') {
      const reportPath = path.join(resultsDir, 'backend.json');
      const newmanRes = await runCommand(
        'newman',
        [
          'run',
          collectionPath,
          '--env-var',
          `base_url=${baseUrl}`,
          '-r',
          'json',
          '--reporter-json-export',
          reportPath,
        ],
        { timeoutMs },
      );

      logBody = [newmanRes.stdout, newmanRes.stderr].filter(Boolean).join('\n');

      if (fs.existsSync(reportPath)) {
        const report = JSON.parse(fs.readFileSync(reportPath, 'utf8'));
        items = parseNewmanReport(report);
      }
    } else {
      items = await runCollectionInNode(collectionPath, baseUrl);
      logBody = `Executed ${items.length} Postman v2.1 requests against ${baseUrl}`;
    }

    fs.writeFileSync(path.join(resultsDir, logName), logBody, 'utf8');

    const allPassed = items.length > 0 && items.every((item) => item.checks.length > 0 && item.checks.every((c) => c.passed));

    return {
      status: allPassed ? 'passed' : 'failed',
      durationMs: Date.now() - startedAt,
      log: logName,
      items,
    };
  } finally {
    server.stop();
  }
}
