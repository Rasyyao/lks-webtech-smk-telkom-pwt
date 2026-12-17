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

function flattenRequests(items, inheritedAuth = null, acc = []) {
  for (const item of items || []) {
    const currentAuth = item.auth !== undefined ? item.auth : inheritedAuth;
    if (Array.isArray(item.item)) {
      flattenRequests(item.item, currentAuth, acc);
    } else if (item.request) {
      const effectiveAuth = item.request.auth !== undefined ? item.request.auth : currentAuth;
      acc.push({ item, auth: effectiveAuth });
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

function deepEqual(a, b) {
  if (a === b) return true;
  if (a === null || b === null || typeof a !== 'object' || typeof b !== 'object') return false;
  if (Array.isArray(a) !== Array.isArray(b)) return false;
  if (Array.isArray(a)) {
    if (a.length !== b.length) return false;
    return a.every((v, i) => deepEqual(v, b[i]));
  }
  const keysA = Object.keys(a);
  const keysB = Object.keys(b);
  if (keysA.length !== keysB.length) return false;
  return keysA.every((k) => Object.prototype.hasOwnProperty.call(b, k) && deepEqual(a[k], b[k]));
}

function valueTypeOf(val) {
  if (val === null) return 'null';
  if (Array.isArray(val)) return 'array';
  return typeof val;
}

function isEmptyValue(val) {
  if (val === null || val === undefined) return true;
  if (typeof val === 'string' || Array.isArray(val)) return val.length === 0;
  if (typeof val === 'object') return Object.keys(val).length === 0;
  return false;
}

export function buildExpect(actual, negated = false) {
  const assertCond = (cond, posMsg, negMsg) => {
    const passed = negated ? !cond : cond;
    if (!passed) {
      throw new Error(negated ? (negMsg || `Unexpectedly matched: ${posMsg}`) : posMsg);
    }
  };

  const makeChain = (neg) => {
    const api = {};

    const selfRef = () => api;

    Object.defineProperties(api, {
      to: { get: selfRef },
      be: { get: selfRef },
      been: { get: selfRef },
      is: { get: selfRef },
      that: { get: selfRef },
      which: { get: selfRef },
      and: { get: selfRef },
      has: { get: selfRef },
      have: { get: selfRef },
      with: { get: selfRef },
      at: { get: selfRef },
      of: { get: selfRef },
      same: { get: selfRef },
      but: { get: selfRef },
      not: { get: () => makeChain(!neg) },
      null: {
        get() {
          const cond = actual === null;
          if (neg ? cond : !cond) {
            throw new Error(neg ? 'Expected value not to be null' : `Expected null, received ${JSON.stringify(actual)}`);
          }
          return api;
        },
      },
      undefined: {
        get() {
          const cond = actual === undefined;
          if (neg ? cond : !cond) {
            throw new Error(neg ? 'Expected value not to be undefined' : `Expected undefined, received ${JSON.stringify(actual)}`);
          }
          return api;
        },
      },
      true: {
        get() {
          const cond = actual === true;
          if (neg ? cond : !cond) {
            throw new Error(neg ? 'Expected value not to be true' : `Expected true, received ${JSON.stringify(actual)}`);
          }
          return api;
        },
      },
      false: {
        get() {
          const cond = actual === false;
          if (neg ? cond : !cond) {
            throw new Error(neg ? 'Expected value not to be false' : `Expected false, received ${JSON.stringify(actual)}`);
          }
          return api;
        },
      },
      empty: {
        get() {
          const cond = isEmptyValue(actual);
          if (neg ? cond : !cond) {
            throw new Error(neg ? 'Expected value not to be empty' : `Expected value to be empty, received ${JSON.stringify(actual)}`);
          }
          return api;
        },
      },
      ok: {
        get() {
          const cond = Boolean(actual);
          if (neg ? cond : !cond) {
            throw new Error(neg ? `Expected ${JSON.stringify(actual)} to be falsy` : `Expected ${JSON.stringify(actual)} to be truthy`);
          }
          return api;
        },
      },
    });

    const checkType = (type) => {
      const expectedType = String(type).toLowerCase();
      const got = valueTypeOf(actual);
      const cond = got === expectedType;
      if (neg ? cond : !cond) {
        throw new Error(neg ? `Expected value not to be a ${expectedType}` : `Expected type ${expectedType}, received ${got}`);
      }
      return api;
    };

    api.a = checkType;
    api.an = checkType;

    api.status = (expected) => {
      const cond = actual === expected;
      if (neg ? cond : !cond) {
        throw new Error(`Expected status ${expected}, received ${actual}`);
      }
      return api;
    };

    const checkEql = (expected) => {
      const cond = deepEqual(actual, expected);
      if (neg ? cond : !cond) {
        throw new Error(
          neg
            ? `Expected value not to equal ${JSON.stringify(expected)}`
            : `Expected: ${JSON.stringify(expected)}. Received: ${JSON.stringify(actual)}`,
        );
      }
      return api;
    };

    api.eql = checkEql;
    api.equal = (expected) => {
      const cond = actual === expected;
      if (neg ? cond : !cond) {
        throw new Error(
          neg
            ? `Expected value not to equal ${JSON.stringify(expected)}`
            : `Expected: ${JSON.stringify(expected)}. Received: ${JSON.stringify(actual)}`,
        );
      }
      return api;
    };
    api.equals = api.equal;

    api.property = (key, expectedVal) => {
      const hasProp = actual !== null && actual !== undefined && typeof actual === 'object' && Object.prototype.hasOwnProperty.call(actual, key);
      if (arguments.length >= 2) {
        const cond = hasProp && deepEqual(actual[key], expectedVal);
        if (neg ? cond : !cond) {
          throw new Error(
            neg
              ? `Expected object not to have property "${key}" with value ${JSON.stringify(expectedVal)}`
              : `Expected property "${key}" to equal ${JSON.stringify(expectedVal)}, received ${JSON.stringify(hasProp ? actual[key] : undefined)}`,
          );
        }
      } else if (neg ? hasProp : !hasProp) {
        throw new Error(
          neg
            ? `Expected object not to have property "${key}"`
            : `Expected object to have property "${key}"`,
        );
      }
      return api;
    };

    const includeFn = (val) => {
      let cond = false;
      if (Array.isArray(actual)) {
        cond = actual.some((item) => deepEqual(item, val));
      } else if (typeof actual === 'string') {
        cond = actual.includes(String(val));
      } else if (actual !== null && typeof actual === 'object' && val !== null && typeof val === 'object') {
        cond = Object.entries(val).every(([k, v]) => Object.prototype.hasOwnProperty.call(actual, k) && deepEqual(actual[k], v));
      }
      if (neg ? cond : !cond) {
        throw new Error(
          neg
            ? `Expected ${JSON.stringify(actual)} not to include ${JSON.stringify(val)}`
            : `Expected ${JSON.stringify(actual)} to include ${JSON.stringify(val)}`,
        );
      }
      return api;
    };

    includeFn.keys = (...rawKeys) => {
      const keys = rawKeys.length === 1 && Array.isArray(rawKeys[0]) ? rawKeys[0] : rawKeys;
      const isObj = actual !== null && typeof actual === 'object';
      const missing = isObj ? keys.filter((k) => !Object.prototype.hasOwnProperty.call(actual, k)) : keys;
      const cond = isObj && missing.length === 0;
      if (neg ? cond : !cond) {
        throw new Error(
          neg
            ? `Expected object not to include keys ${JSON.stringify(keys)}`
            : `Expected object to include keys ${JSON.stringify(keys)}; missing ${JSON.stringify(missing)}`,
        );
      }
      return api;
    };

    includeFn.members = (subset) => {
      const isArr = Array.isArray(actual);
      const missing = isArr ? (subset || []).filter((m) => !actual.some((a) => deepEqual(a, m))) : subset;
      const cond = isArr && missing.length === 0;
      if (neg ? cond : !cond) {
        throw new Error(
          neg
            ? `Expected array not to include members ${JSON.stringify(subset)}`
            : `Expected array to include members ${JSON.stringify(subset)}; missing ${JSON.stringify(missing)}`,
        );
      }
      return api;
    };

    api.include = includeFn;
    api.includes = includeFn;
    api.contain = includeFn;
    api.contains = includeFn;
    api.keys = includeFn.keys;
    api.members = includeFn.members;

    api.match = (regex) => {
      const cond = typeof actual === 'string' && regex.test(actual);
      if (neg ? cond : !cond) {
        throw new Error(
          neg
            ? `Expected ${JSON.stringify(actual)} not to match ${regex}`
            : `Expected ${JSON.stringify(actual)} to match ${regex}`,
        );
      }
      return api;
    };

    api.closeTo = (expected, delta) => {
      const cond = typeof actual === 'number' && Math.abs(actual - expected) <= delta;
      if (neg ? cond : !cond) {
        throw new Error(`Expected ${actual} to be close to ${expected} +/- ${delta}`);
      }
      return api;
    };

    api.least = (min) => {
      const cond = actual >= min;
      if (neg ? cond : !cond) {
        throw new Error(`Expected at least ${min}, received ${actual}`);
      }
      return api;
    };

    api.most = (max) => {
      const cond = actual <= max;
      if (neg ? cond : !cond) {
        throw new Error(`Expected at most ${max}, received ${actual}`);
      }
      return api;
    };

    api.above = (min) => {
      const cond = actual > min;
      if (neg ? cond : !cond) {
        throw new Error(`Expected greater than ${min}, received ${actual}`);
      }
      return api;
    };

    api.below = (max) => {
      const cond = actual < max;
      if (neg ? cond : !cond) {
        throw new Error(`Expected less than ${max}, received ${actual}`);
      }
      return api;
    };

    api.lengthOf = (len) => {
      const actualLen = actual?.length;
      const cond = actualLen === len;
      if (neg ? cond : !cond) {
        throw new Error(`Expected length ${len}, received ${actualLen}`);
      }
      return api;
    };

    api.oneOf = (list) => {
      const cond = Array.isArray(list) && list.some((item) => deepEqual(item, actual));
      if (neg ? cond : !cond) {
        throw new Error(`Expected ${JSON.stringify(actual)} to be one of ${JSON.stringify(list)}`);
      }
      return api;
    };

    return api;
  };

  return makeChain(negated);
}

function applyAuthHeader(headers, auth, vars) {
  if (!auth || auth.type === 'noauth') {
    return;
  }

  const hasAuthHeader = Object.keys(headers).some((k) => k.toLowerCase() === 'authorization');
  if (hasAuthHeader) {
    return;
  }

  if (auth.type === 'bearer') {
    let rawToken = '';
    if (Array.isArray(auth.bearer)) {
      const tokenEntry = auth.bearer.find((entry) => entry?.key === 'token');
      rawToken = tokenEntry?.value || '';
    } else if (auth.bearer && typeof auth.bearer === 'object') {
      rawToken = auth.bearer.token || '';
    }

    const token = interpolate(rawToken, vars);
    if (token !== '') {
      headers.Authorization = `Bearer ${token}`;
    }
  }
}

export async function runCollectionInNode(collectionPath, baseUrl) {
  const collection = JSON.parse(fs.readFileSync(collectionPath, 'utf8'));
  const requests = flattenRequests(collection.item, collection.auth || null);

  const vars = new Map();
  for (const v of collection.variable || []) {
    if (v?.key) {
      vars.set(String(v.key), v.value ?? '');
    }
  }
  vars.set('base_url', baseUrl);

  const results = [];

  for (const { item: reqItem, auth } of requests) {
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
      if (h.key && !h.disabled) {
        headers[h.key] = interpolate(h.value || '', vars);
      }
    }

    applyAuthHeader(headers, auth, vars);

    const bodyRaw = reqItem.request.body?.raw ? interpolate(reqItem.request.body.raw, vars) : undefined;
    let statusCode = 0;
    let responseText = '';
    const responseHeaders = new Map();

    try {
      const resp = await fetch(url, {
        method,
        headers,
        body: ['GET', 'HEAD'].includes(method) ? undefined : bodyRaw,
      });
      statusCode = resp.status;
      responseText = await resp.text();
      resp.headers.forEach((value, key) => {
        responseHeaders.set(key.toLowerCase(), value);
      });
    } catch (err) {
      results.push({
        code,
        checks: [{ name: 'Request succeeded', passed: false, message: sanitizeMessage(err.message) }],
      });
      continue;
    }

    const checks = [];
    const testEvents = (reqItem.event || []).filter((e) => e.listen === 'test');
    const scriptCode = testEvents
      .map((e) => (Array.isArray(e?.script?.exec) ? e.script.exec.join('\n') : ''))
      .join('\n');

    const varStore = {
      set: (k, v) => vars.set(String(k), v),
      get: (k) => vars.get(String(k)),
      unset: (k) => vars.delete(String(k)),
    };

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
        text() {
          return responseText;
        },
        json() {
          return JSON.parse(responseText);
        },
        headers: {
          get: (name) => responseHeaders.get(String(name).toLowerCase()),
          has: (name) => responseHeaders.has(String(name).toLowerCase()),
        },
      },
      expect: (val) => buildExpect(val),
      collectionVariables: varStore,
      environment: varStore,
      variables: varStore,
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
      vm.runInNewContext(scriptCode, { pm, console: { log() {}, error() {}, warn() {} } }, { timeout: 5000 });
    } catch (err) {
      checks.push({ name: 'Test script execution', passed: false, message: sanitizeMessage(err.message) });
    }

    results.push({ code, checks });
  }

  return results;
}

function formatEndpointSummaryLog(items, baseUrl) {
  const passedItems = items.filter((item) => item.checks.length > 0 && item.checks.every((c) => c.passed));
  const failedItems = items.filter((item) => item.checks.length === 0 || item.checks.some((c) => !c.passed));

  const lines = [
    `Executed ${items.length} Postman v2.1 requests against ${baseUrl}`,
    `Summary: ${passedItems.length}/${items.length} items passed, ${failedItems.length} failed`,
  ];

  if (failedItems.length > 0) {
    lines.push('');
    lines.push('Failed items:');
    for (const item of failedItems) {
      const failedChecks = item.checks.filter((c) => !c.passed);
      if (failedChecks.length === 0) {
        lines.push(`  [${item.code}] No assertions executed`);
      } else {
        for (const c of failedChecks) {
          lines.push(`  [${item.code}] ${c.name}: ${c.message || 'failed'}`);
        }
      }
    }
  }

  return lines.join('\n');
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

    // Prefer Newman when installed; otherwise use built-in Postman v2.1 runner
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
      logBody = formatEndpointSummaryLog(items, baseUrl);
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
