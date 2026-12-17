import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { prepareBackend } from './stages/prepare.js';
import { runBackendBuild } from './stages/backendBuild.js';
import { dropDatabase, generateEphemeralDbName, resetDatabase } from './stages/database.js';
import { runEndpointTests } from './stages/endpointTest.js';
import { prepareFrontend, runFrontendBuild } from './stages/frontendBuild.js';
import { runPageTests } from './stages/pageTest.js';
import { runConnectionTests } from './stages/connectionTest.js';
import { sanitizeMessage } from './sanitize.js';

function emitStage(name, status, durationMs = null) {
  const payload = { event: 'stage', name, status };
  if (durationMs !== null) {
    payload.duration_ms = durationMs;
  }
  process.stdout.write(`${JSON.stringify(payload)}\n`);
}

export async function gradeSubmission({
  submissionId = 0,
  backendZip = null,
  frontendZip = null,
  moduleDir,
  resultsDir,
  workDir = null,
  dbConfig = {},
  backendPort = 8100,
  frontendPort = 8200,
}) {
  const ownedWorkDir = workDir || fs.mkdtempSync(path.join(os.tmpdir(), 'lks-grade-run-'));
  fs.mkdirSync(resultsDir, { recursive: true });

  const shouldRandomizeDb = dbConfig.connection !== 'sqlite' && dbConfig.randomize !== false;
  const effectiveDbConfig = shouldRandomizeDb
    ? {
        ...dbConfig,
        database: generateEphemeralDbName(submissionId, dbConfig.databasePrefix || 'grading_run'),
      }
    : { ...dbConfig };

  const stages = [];
  let items = [];
  let screenshots = [];
  let status = 'graded';
  let statusMessage = null;
  let connectionStatus = 'skipped';
  let backendDir = null;
  let backendBuilt = false;
  let frontendServer = null;

  try {
    // Stages 1-4: Backend
    if (!backendZip) {
      stages.push({ name: 'prepare', status: 'skipped', duration_ms: 0 });
      stages.push({ name: 'backend_build', status: 'skipped', duration_ms: 0 });
      stages.push({ name: 'database', status: 'skipped', duration_ms: 0 });
      stages.push({ name: 'endpoint_test', status: 'skipped', duration_ms: 0 });
    } else {
      const t1 = Date.now();
      emitStage('prepare', 'running');
      const prep = await prepareBackend({ zipPath: backendZip, workDir: ownedWorkDir });
      const d1 = Date.now() - t1;

      if (!prep.ok) {
        emitStage('prepare', 'failed', d1);
        stages.push({ name: 'prepare', status: 'failed', duration_ms: d1 });
        status = 'rejected';
        statusMessage = sanitizeMessage(prep.reason);
      } else {
        backendDir = prep.backendDir;
        emitStage('prepare', 'passed', d1);
        stages.push({ name: 'prepare', status: 'passed', duration_ms: d1 });

        emitStage('backend_build', 'running');
        const buildRes = await runBackendBuild({
          backendDir,
          resultsDir,
          dbConfig: { ...effectiveDbConfig, backendPort },
        });
        emitStage('backend_build', buildRes.status, buildRes.durationMs);
        stages.push({
          name: 'backend_build',
          status: buildRes.status,
          duration_ms: buildRes.durationMs,
          log: buildRes.log,
        });

        if (buildRes.status === 'passed') {
          backendBuilt = true;
          emitStage('database', 'running');
          const dumpPath = path.join(moduleDir, 'public', 'dump.sql');
          const dbRes = await resetDatabase({
            dumpPath,
            dbConfig: effectiveDbConfig,
            resultsDir,
            workDir: ownedWorkDir,
          });
          emitStage('database', dbRes.status, dbRes.durationMs);
          stages.push({
            name: 'database',
            status: dbRes.status,
            duration_ms: dbRes.durationMs,
            log: dbRes.log,
          });

          if (dbRes.systemError) {
            status = 'system_error';
            statusMessage = sanitizeMessage(dbRes.message);
          } else {
            emitStage('endpoint_test', 'running');
            const collectionPath = path.join(moduleDir, 'private', 'collection.json');
            const epRes = await runEndpointTests({
              backendDir,
              collectionPath,
              resultsDir,
              port: backendPort,
            });
            emitStage('endpoint_test', epRes.status, epRes.durationMs);
            stages.push({
              name: 'endpoint_test',
              status: epRes.status,
              duration_ms: epRes.durationMs,
              log: epRes.log,
            });
            items.push(...epRes.items);
          }
        } else {
          stages.push({ name: 'database', status: 'skipped', duration_ms: 0 });
          stages.push({ name: 'endpoint_test', status: 'skipped', duration_ms: 0 });
        }
      }
    }

    // Stages 5-7: Frontend (runs even if backend build failed!)
    if (status === 'graded' && frontendZip) {
      const fePrep = await prepareFrontend({ zipPath: frontendZip, workDir: ownedWorkDir });

      if (!fePrep.ok) {
        emitStage('frontend_build', 'failed', 0);
        stages.push({ name: 'frontend_build', status: 'failed', duration_ms: 0 });
        stages.push({ name: 'page_test', status: 'skipped', duration_ms: 0 });
        stages.push({ name: 'connection_test', status: 'skipped', duration_ms: 0 });
      } else {
        emitStage('frontend_build', 'running');
        const feBuild = await runFrontendBuild({
          frontendDir: fePrep.frontendDir,
          resultsDir,
          backendPort,
          frontendPort,
        });
        emitStage('frontend_build', feBuild.status, feBuild.durationMs);
        stages.push({
          name: 'frontend_build',
          status: feBuild.status,
          duration_ms: feBuild.durationMs,
          log: feBuild.log,
        });

        if (feBuild.status === 'passed') {
          frontendServer = feBuild.server;

          // Stage 6: page_test with reference backend
          emitStage('page_test', 'running');
          const pageRes = await runPageTests({
            moduleDir,
            resultsDir,
            workDir: ownedWorkDir,
            dbConfig: effectiveDbConfig,
            backendPort,
            frontendPort,
          });
          emitStage('page_test', pageRes.status, pageRes.durationMs);
          stages.push({
            name: 'page_test',
            status: pageRes.status,
            duration_ms: pageRes.durationMs,
            log: pageRes.log,
          });

          if (pageRes.systemError) {
            status = 'system_error';
            statusMessage = sanitizeMessage(pageRes.message);
          } else {
            items.push(...pageRes.items);
            screenshots.push(...pageRes.screenshots);

            // Stage 7: connection_test only when both parts built cleanly
            if (backendBuilt && backendDir) {
              emitStage('connection_test', 'running');
              const connRes = await runConnectionTests({
                backendDir,
                moduleDir,
                resultsDir,
                workDir: ownedWorkDir,
                dbConfig: effectiveDbConfig,
                backendPort,
                frontendPort,
              });
              emitStage('connection_test', connRes.status, connRes.durationMs);
              stages.push({
                name: 'connection_test',
                status: connRes.status,
                duration_ms: connRes.durationMs,
                log: connRes.log,
              });
              connectionStatus = connRes.connectionStatus;
              items.push(...connRes.items);
            } else {
              stages.push({ name: 'connection_test', status: 'skipped', duration_ms: 0 });
              connectionStatus = 'skipped';
            }
          }
        } else {
          stages.push({ name: 'page_test', status: 'skipped', duration_ms: 0 });
          stages.push({ name: 'connection_test', status: 'skipped', duration_ms: 0 });
        }
      }
    } else if (!frontendZip) {
      stages.push({ name: 'frontend_build', status: 'skipped', duration_ms: 0 });
      stages.push({ name: 'page_test', status: 'skipped', duration_ms: 0 });
      stages.push({ name: 'connection_test', status: 'skipped', duration_ms: 0 });
    }
  } catch (err) {
    status = 'system_error';
    statusMessage = sanitizeMessage(err.message);
  } finally {
    if (frontendServer) {
      try {
        await frontendServer.stop();
      } catch {
        // Ignore teardown errors
      }
    }

    if (shouldRandomizeDb) {
      try {
        await dropDatabase({ dbConfig: effectiveDbConfig });
      } catch {
        // Best-effort ephemeral DB cleanup
      }
    }

    const t8 = Date.now();
    try {
      fs.rmSync(ownedWorkDir, { recursive: true, force: true });
    } catch {
      // Best-effort cleanup
    }
    const d8 = Date.now() - t8;
    emitStage('finish', 'passed', d8);
    stages.push({ name: 'finish', status: 'passed', duration_ms: d8 });

    const result = {
      submission_id: submissionId,
      status,
      status_message: statusMessage,
      connection_status: connectionStatus,
      stages,
      items,
      screenshots,
    };

    fs.writeFileSync(path.join(resultsDir, 'result.json'), JSON.stringify(result, null, 2), 'utf8');
  }

  return JSON.parse(fs.readFileSync(path.join(resultsDir, 'result.json'), 'utf8'));
}
