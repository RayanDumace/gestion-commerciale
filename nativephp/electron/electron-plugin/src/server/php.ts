import { appendFileSync, existsSync, mkdirSync, readFileSync, statSync, writeFileSync } from 'fs';
import fs_extra from 'fs-extra';

const { copySync, mkdirpSync } = fs_extra;

import { execFile, spawn } from 'child_process';
import { app } from 'electron';
import Store from 'electron-store';
import getPort, { portNumbers } from 'get-port';
import { createConnection, createServer } from 'net';
import { join } from 'path';
import { promisify } from 'util';
import { configureSigning } from './nativeEventSignature.js';
import { ProcessResult } from './ProcessResult.js';
import { optimizeArguments, shouldOptimizeForVersion } from './startupCache.js';
import { parseMigrationMarker, type StartupProgress } from './startupProgress.js';
import state from './state.js';

// TODO: maybe in dev, don't go to the userData folder and stay in the Laravel app folder
const storagePath = join(app.getPath('userData'), 'storage');
const databasePath = join(app.getPath('userData'), 'database');
const databaseFile = join(databasePath, 'database.sqlite');
const bootstrapCache = join(app.getPath('userData'), 'bootstrap', 'cache');
const argumentEnv = getArgumentEnv();

mkdirpSync(bootstrapCache);
mkdirpSync(join(storagePath, 'logs'));
mkdirpSync(join(storagePath, 'framework', 'cache'));
mkdirpSync(join(storagePath, 'framework', 'sessions'));
mkdirpSync(join(storagePath, 'framework', 'views'));
mkdirpSync(join(storagePath, 'framework', 'testing'));

const startupLogFile = join(storagePath, 'logs', 'nativephp-startup.log');

/**
 * Trace each startup step so a stuck launch can still be diagnosed after the
 * fact. Never throws: logging must not be able to block startup.
 */
export function logStartup(message: string, details?: Record<string, unknown>): void {
    try {
        appendFileSync(
            startupLogFile,
            `[${new Date().toISOString()}] ${message}${details ? ' ' + JSON.stringify(details) : ''}\n`,
        );
    } catch {
        // ignore
    }
}

/**
 * Dernières étapes du démarrage, pour les afficher dans la boîte d'erreur.
 */
export function startupLogTail(lines = 12): string {
    try {
        const content = readFileSync(startupLogFile, 'utf8').trim();

        if (content === '') {
            return '';
        }

        return content.split('\n').slice(-lines).join('\n');
    } catch {
        return '';
    }
}

/**
 * Resolve once something accepts connections on the given port.
 */
function waitForPort(port: number, timeoutMs: number): Promise<boolean> {
    return new Promise((resolve) => {
        const deadline = Date.now() + timeoutMs;

        const attempt = (): void => {
            const socket = createConnection({ host: '127.0.0.1', port });

            socket.once('connect', () => {
                socket.destroy();
                resolve(true);
            });

            socket.once('error', () => {
                socket.destroy();

                if (Date.now() >= deadline) {
                    resolve(false);

                    return;
                }

                setTimeout(attempt, 250);
            });
        };

        attempt();
    });
}

function runningSecureBuild() {
    return existsSync(join(getAppPath(), 'build', '__nativephp_app_bundle')) && process.env.NODE_ENV !== 'development';
}

function shouldMigrateDatabase(store) {
    return store.get('migrated_version') !== app.getVersion() && process.env.NODE_ENV !== 'development';
}

/**
 * Publie une progression réelle vers l'écran de démarrage (splash).
 * Le process principal (src/main/index.js) relaie l'événement au renderer.
 */
export function reportStartupProgress(progress: StartupProgress): void {
    try {
        app.emit('em360-startup-progress', progress);
    } catch {
        // La progression ne doit jamais empêcher le démarrage.
    }
}

function pause(ms: number): Promise<void> {
    return new Promise((resolve) => setTimeout(resolve, ms));
}

type PhpStreamResult = {
    status: number;
    stdout: string;
    stderr: string;
};

/**
 * Lance une commande artisan en streaming pour pouvoir afficher une
 * progression réelle (notamment migration par migration).
 */
function runPhpStreaming(
    args: string[],
    options: { cwd: string; env: NodeJS.ProcessEnv },
    phpIniSettings: Record<string, string>,
    onLine?: (line: string) => void,
    timeoutMs = 600_000,
): Promise<PhpStreamResult> {
    return new Promise((resolve, reject) => {
        const child = callPhp(args, options, phpIniSettings);
        let stdout = '';
        let stderr = '';
        const buffers = { stdout: '', stderr: '' };
        let timedOut = false;

        const timer = setTimeout(() => {
            timedOut = true;
            child.kill();
        }, timeoutMs);

        const consume = (stream: 'stdout' | 'stderr', chunk: Buffer): void => {
            const text = chunk.toString();

            if (stream === 'stdout') {
                stdout += text;
            } else {
                stderr += text;
            }

            buffers[stream] += text;

            let index: number;
            while ((index = buffers[stream].indexOf('\n')) >= 0) {
                const line = buffers[stream].slice(0, index).replace(/\r$/, '');
                buffers[stream] = buffers[stream].slice(index + 1);
                onLine?.(line);
            }
        };

        child.stdout.on('data', (chunk: Buffer) => consume('stdout', chunk));
        child.stderr.on('data', (chunk: Buffer) => consume('stderr', chunk));

        child.on('error', (error) => {
            clearTimeout(timer);
            reject(error);
        });

        child.on('close', (code) => {
            clearTimeout(timer);

            if (buffers.stdout.trim() !== '') {
                onLine?.(buffers.stdout.trim());
            }

            if (buffers.stderr.trim() !== '') {
                onLine?.(buffers.stderr.trim());
            }

            resolve({
                status: timedOut ? 124 : (code ?? 1),
                stdout,
                stderr,
            });
        });
    });
}

/**
 * Applique les migrations avec une progression réelle.
 *
 * La commande `app:migrate-with-progress` annonce le nombre de migrations
 * restantes puis chaque migration terminée. En cas d'ancien build sans cette
 * commande, on bascule sur `migrate --force` classique.
 */
async function runMigrationsWithProgress(
    options: { cwd: string; env: NodeJS.ProcessEnv },
    phpIniSettings: Record<string, string>,
    installationInitiale: boolean,
): Promise<{ status: number; stderr: string }> {
    const label = installationInitiale
        ? 'Installation initiale de la base de données…'
        : 'Mise à jour de la base de données…';

    reportStartupProgress({
        percent: 52,
        label,
        detail: installationInitiale
            ? 'Création du schéma et des données de référence'
            : 'Recherche des migrations à appliquer',
        stage: 'database',
    });

    await pause(220);

    let total = 0;
    let done = 0;
    let sawMarker = false;

    const onLine = (line: string): void => {
        const marker = parseMigrationMarker(line);

        if (marker?.type === 'total') {
            sawMarker = true;
            total = marker.value;

            reportStartupProgress({
                percent: total > 0 ? 56 : 80,
                label,
                detail:
                    total > 0
                        ? `${total} migration(s) à appliquer`
                        : installationInitiale
                          ? 'Base de données initialisée'
                          : 'Base de données déjà à jour',
                stage: 'database',
            });

            return;
        }

        if (marker?.type === 'migrated') {
            done = marker.value;
            const percent = total > 0 ? Math.min(88, 56 + Math.round((done / total) * 30)) : 70;

            reportStartupProgress({
                percent,
                label,
                detail: `${done}/${total || '?'} migration(s) appliquée(s)`,
                stage: 'database',
            });
        }
    };

    let result = await runPhpStreaming(
        ['artisan', 'app:migrate-with-progress', '--force', '--no-interaction'],
        options,
        phpIniSettings,
        onLine,
    );

    if (!sawMarker || result.status !== 0) {
        if (result.status !== 0) {
            reportStartupProgress({
                percent: 58,
                label,
                detail: 'Application des migrations…',
                stage: 'database',
            });
            await pause(140);

            const fallback = await runPhpStreaming(
                ['artisan', 'migrate', '--force', '--no-interaction'],
                options,
                phpIniSettings,
            );

            result = {
                status: fallback.status,
                stdout: result.stdout,
                stderr: `${result.stderr}\n${fallback.stderr}`,
            };
        }
    }

    if (result.status !== 0) {
        reportStartupProgress({
            percent: 88,
            label: 'Mise à jour de la base impossible',
            detail: 'Consultez storage/logs/laravel.log',
            stage: 'database',
            error: true,
        });
    } else {
        reportStartupProgress({
            percent: 88,
            label: 'Base de données à jour',
            detail: '',
            stage: 'database',
        });
    }

    return { status: result.status, stderr: result.stderr };
}

function hasNightwatchInstalled(appPath: string) {
    const candidateRoots = [appPath, join(appPath, 'build', '__nativephp_app_bundle')];

    for (const root of candidateRoots) {
        if (existsSync(join(root, 'vendor', 'laravel', 'nightwatch'))) {
            return true;
        }

        const composerLock = join(root, 'composer.lock');

        if (!existsSync(composerLock)) {
            continue;
        }

        try {
            if (readFileSync(composerLock, 'utf8').includes('"name": "laravel/nightwatch"')) {
                return true;
            }
        } catch {
            // ignore and keep looking
        }
    }

    return false;
}

function getNightwatchToken(appPath: string) {
    if (process.env.NIGHTWATCH_TOKEN) {
        return process.env.NIGHTWATCH_TOKEN;
    }

    const candidateRoots = [appPath, join(appPath, 'build', '__nativephp_app_bundle')];

    for (const root of candidateRoots) {
        const envPath = join(root, '.env');

        if (!existsSync(envPath)) {
            continue;
        }

        try {
            const content = readFileSync(envPath, 'utf8');
            const match = content.match(/^NIGHTWATCH_TOKEN=(.+)$/m);

            if (match && match[1]) {
                return match[1].replace(/^['"]|['"]$/g, '');
            }
        } catch {
            // ignore and keep looking
        }
    }
}

async function getPhpPort() {
    // Try get-port first (fast path)
    const suggestedPort = await getPort({
        host: '127.0.0.1',
        port: portNumbers(8100, 9000),
    });

    // Validate that we can actually bind to this port
    if (await canBindToPort(suggestedPort)) {
        return suggestedPort;
    }

    // If get-port gave us a bad port, manually search starting from suggestedPort + 1
    console.warn(`Port ${suggestedPort} is not bindable, manually searching...`);

    for (let port = suggestedPort + 1; port < 9000; port++) {
        if (await canBindToPort(port)) {
            return port;
        }
    }

    throw new Error('Could not find an available port in range 8100-9000');
}

function canBindToPort(port: number): Promise<boolean> {
    return new Promise((resolve) => {
        const server = createServer();

        server.listen(port, '127.0.0.1', () => {
            server.close(() => resolve(true));
        });

        server.on('error', () => {
            resolve(false);
        });
    });
}

async function retrievePhpIniSettings() {
    const env: NodeJS.ProcessEnv = {
        ...process.env,
        ...getDefaultEnvironmentVariables(),
    };

    const appPath = getAppPath();

    const phpOptions = {
        cwd: appPath,
        env,
    };

    const command = ['artisan', 'native:php-ini'];

    if (runningSecureBuild()) {
        command.unshift(join(appPath, 'build', '__nativephp_app_bundle'));
    }

    logStartup('Retrieving php.ini settings');

    try {
        return await promisify(execFile)(state.php, command, {
            ...phpOptions,
            timeout: 60_000,
        });
    } catch (error) {
        logStartup('php.ini settings retrieval failed', {
            message: error instanceof Error ? error.message : String(error),
        });

        throw error;
    }
}

async function retrieveNativePHPConfig() {
    const env: NodeJS.ProcessEnv = {
        ...process.env,
        ...getDefaultEnvironmentVariables(),
    };
    const appPath = getAppPath();

    const phpOptions = {
        cwd: appPath,
        env,
    };

    const command = ['artisan', 'native:config'];

    if (runningSecureBuild()) {
        command.unshift(join(appPath, 'build', '__nativephp_app_bundle'));
    }

    logStartup('Retrieving app config');

    try {
        return await promisify(execFile)(state.php, command, {
            ...phpOptions,
            timeout: 60_000,
        });
    } catch (error) {
        logStartup('App config retrieval failed', {
            message: error instanceof Error ? error.message : String(error),
        });

        throw error;
    }
}

function callPhp(args, options, phpIniSettings = {}) {
    if (args[0] === 'artisan' && runningSecureBuild()) {
        args.unshift(join(getAppPath(), 'build', '__nativephp_app_bundle'));
    }

    const iniSettings = Object.assign(getDefaultPhpIniSettings(), phpIniSettings);

    Object.keys(iniSettings).forEach((key) => {
        args.unshift('-d', `${key}=${iniSettings[key]}`);
    });

    if (parseInt(process.env.SHELL_VERBOSITY) > 0) {
        console.log('Calling PHP', state.php, args);
    }

    return spawn(state.php, args, {
        cwd: options.cwd,
        env: {
            ...process.env,
            ...options.env,
        },
    });
}

function getArgumentEnv() {
    const envArgs = process.argv.filter((arg) => arg.startsWith('--env.'));

    const env: {
        TESTING?: number;
        APP_PATH?: string;
    } = {};
    envArgs.forEach((arg) => {
        const [key, value] = arg.slice(6).split('=');
        env[key] = value;
    });

    return env;
}

function getAppPath() {
    let appPath = state.appPath;

    if (process.env.NODE_ENV === 'development' || argumentEnv.TESTING == 1) {
        appPath = process.env.APP_PATH || argumentEnv.APP_PATH;
    }
    return appPath;
}

function ensureAppFoldersAreAvailable() {
    // if (!runningSecureBuild()) {
    console.log('Copying storage folder...');
    console.log('Storage path:', storagePath);

    if (!existsSync(storagePath) || process.env.NODE_ENV === 'development') {
        const appPath = getAppPath();
        console.log('App path:', appPath);
        copySync(join(appPath, 'storage'), storagePath);
    }
    // }

    mkdirSync(databasePath, { recursive: true });

    // Create a database file if it doesn't exist
    try {
        statSync(databaseFile);
    } catch {
        writeFileSync(databaseFile, '');
    }
}

function startScheduler(secret, apiPort, phpIniSettings = {}) {
    const env = getDefaultEnvironmentVariables(secret, apiPort);
    const appPath = getAppPath();

    const phpOptions = {
        cwd: appPath,
        env,
    };

    return callPhp(['artisan', 'schedule:run'], phpOptions, phpIniSettings);
}

function getPath(name: string) {
    try {
        // @ts-ignore
        return app.getPath(name);
    } catch {
        return '';
    }
}

// Define an interface for the environment variables
interface EnvironmentVariables {
    [key: string]: string | undefined;
    APP_ENV: string;
    APP_DEBUG: string;
    LARAVEL_STORAGE_PATH: string;
    NATIVEPHP_STORAGE_PATH: string;
    NATIVEPHP_DATABASE_PATH: string;
    NATIVEPHP_API_URL?: string;
    NATIVEPHP_RUNNING: string;
    NATIVEPHP_SECRET?: string;
    NATIVEPHP_EVENTS_SIGNED?: string;
    NATIVEPHP_USER_HOME_PATH: string;
    NATIVEPHP_APP_DATA_PATH: string;
    NATIVEPHP_USER_DATA_PATH: string;
    NATIVEPHP_DESKTOP_PATH: string;
    NATIVEPHP_DOCUMENTS_PATH: string;
    NATIVEPHP_DOWNLOADS_PATH: string;
    NATIVEPHP_MUSIC_PATH: string;
    NATIVEPHP_PICTURES_PATH: string;
    NATIVEPHP_VIDEOS_PATH: string;
    NATIVEPHP_RECENT_PATH: string;
    NATIVEPHP_EXTRAS_PATH: string;
    // Cache variables
    APP_SERVICES_CACHE?: string;
    APP_PACKAGES_CACHE?: string;
    APP_CONFIG_CACHE?: string;
    APP_ROUTES_CACHE?: string;
    APP_EVENTS_CACHE?: string;
    VIEW_COMPILED_PATH?: string;
    NIGHTWATCH_TOKEN?: string;
    NIGHTWATCH_INGEST_URI?: string;
}

function getDefaultEnvironmentVariables(secret?: string, apiPort?: number): EnvironmentVariables {
    // Base variables with string values (no null values)
    const variables: EnvironmentVariables = {
        APP_ENV: process.env.NODE_ENV === 'development' ? 'local' : 'production',
        APP_DEBUG: process.env.NODE_ENV === 'development' ? 'true' : 'false',
        LARAVEL_STORAGE_PATH: storagePath,
        NATIVEPHP_RUNNING: 'true',
        NATIVEPHP_STORAGE_PATH: storagePath,
        NATIVEPHP_DATABASE_PATH: databaseFile,
        NATIVEPHP_USER_HOME_PATH: getPath('home'),
        NATIVEPHP_APP_DATA_PATH: getPath('appData'),
        NATIVEPHP_USER_DATA_PATH: getPath('userData'),
        NATIVEPHP_DESKTOP_PATH: getPath('desktop'),
        NATIVEPHP_DOCUMENTS_PATH: getPath('documents'),
        NATIVEPHP_DOWNLOADS_PATH: getPath('downloads'),
        NATIVEPHP_MUSIC_PATH: getPath('music'),
        NATIVEPHP_PICTURES_PATH: getPath('pictures'),
        NATIVEPHP_VIDEOS_PATH: getPath('videos'),
        NATIVEPHP_RECENT_PATH: getPath('recent'),
        NATIVEPHP_EXTRAS_PATH: app.isPackaged
            ? join(process.resourcesPath, '..', 'extras')
            : join(process.env.APP_PATH, 'extras'),
    };

    // Only if the server has already started
    if (secret && apiPort) {
        variables.NATIVEPHP_API_URL = `http://127.0.0.1:${apiPort}/api/`;
        variables.NATIVEPHP_SECRET = secret;
    }

    // Tell PHP to enforce native-event signatures, but only once we have a key
    // to sign them with. Without a key we leave this off and the endpoint keeps
    // accepting events as before, rather than rejecting everything.
    if (configureSigning(getAppPath())) {
        variables.NATIVEPHP_EVENTS_SIGNED = '1';
    }

    // Always store Laravel caches in userData (writable) outside development.
    // Non-secure builds run from Program Files on Windows, which is not writable.
    if (process.env.NODE_ENV !== 'development') {
        variables.APP_SERVICES_CACHE = join(bootstrapCache, 'services.php'); // Should be present and writable
        variables.APP_PACKAGES_CACHE = join(bootstrapCache, 'packages.php'); // Should be present and writable
        variables.APP_CONFIG_CACHE = join(bootstrapCache, 'config.php');
        variables.APP_ROUTES_CACHE = join(bootstrapCache, 'routes-v7.php');
        variables.APP_EVENTS_CACHE = join(bootstrapCache, 'events.php');
        // variables.VIEW_COMPILED_PATH; // TODO: keep those in the phar file if we can.
    }

    return variables;
}

function getDefaultPhpIniSettings() {
    return {
        memory_limit: '512M',
        'curl.cainfo': state.caCert,
        'openssl.cafile': state.caCert,
    };
}

async function serveApp(secret, apiPort, phpIniSettings): Promise<ProcessResult> {
    const appPath = getAppPath();

    const installationInitiale = !existsSync(databaseFile) || statSync(databaseFile).size === 0;

    logStartup('serveApp started', {
        appPath,
        storagePath,
        databaseFile,
        installationInitiale,
        php: state.php,
    });

    reportStartupProgress({
        percent: 12,
        label: 'Démarrage de l’application…',
        detail: 'Initialisation de l’environnement',
        stage: 'prepare',
    });

    await pause(120);

    console.log('Starting PHP server...', `${state.php} artisan serve`, appPath, phpIniSettings);

    ensureAppFoldersAreAvailable();

    logStartup('App folders are ready');

    reportStartupProgress({
        percent: 16,
        label: 'Préparation de l’espace de travail…',
        detail: installationInitiale ? 'Création des dossiers de données' : 'Dossiers de données prêts',
        stage: 'prepare',
    });

    console.log('Making sure app folders are available');

    const env = getDefaultEnvironmentVariables(secret, apiPort);

    const nightwatchToken = getNightwatchToken(appPath);
    let phpNightWatchPort: number | undefined;
    if (nightwatchToken && hasNightwatchInstalled(appPath)) {
        phpNightWatchPort = await getPhpPort();
        env.NIGHTWATCH_TOKEN = nightwatchToken;
        env.NIGHTWATCH_INGEST_URI = `127.0.0.1:${phpNightWatchPort}`;
    } else if (nightwatchToken) {
        console.log('Skipping Nightwatch: package not installed.');
    }

    const phpOptions = {
        cwd: appPath,
        env,
    };

    const store = new Store({
        name: 'nativephp', // So it doesn't conflict with settings of the app
    });

    if (env.NIGHTWATCH_INGEST_URI && phpNightWatchPort) {
        console.log('Starting Nightwatch server...');
        callPhp(
            ['artisan', 'nightwatch:agent', `--listen-on=${env.NIGHTWATCH_INGEST_URI}`],
            phpOptions,
            phpIniSettings,
        );
        console.log('Nightwatch server started on port:', phpNightWatchPort);
    }

    // Cache the project. La configuration est toujours régénérée car le secret
    // de l'API Electron est renouvelé à chaque lancement ; seules les caches
    // vues/routes sont évitées quand la version est inchangée.
    if (process.env.NODE_ENV !== 'development') {
        const fullOptimize = shouldOptimizeForVersion(
            store.get('optimized_version'),
            app.getVersion(),
            process.env.NODE_ENV,
        );

        logStartup('Running artisan optimize', { fullOptimize });

        reportStartupProgress({
            percent: 22,
            label: 'Optimisation de l’application…',
            detail: fullOptimize ? 'Compilation des caches' : 'Actualisation de la configuration',
            stage: 'prepare',
        });

        await pause(220);

        const startedAt = Date.now();
        const optimizeSteps: Record<string, { percent: number; detail: string }> = {
            config: { percent: 27, detail: 'Configuration mise en cache' },
            events: { percent: 32, detail: 'Événements mis en cache' },
            routes: { percent: 38, detail: 'Routes mises en cache' },
            views: { percent: 43, detail: 'Vues compilées' },
        };

        const result = await runPhpStreaming(
            optimizeArguments(fullOptimize),
            phpOptions,
            phpIniSettings,
            (line) => {
                const match = line.match(/\b(config|events|routes|views)\b/i);

                if (!match) {
                    return;
                }

                const step = optimizeSteps[match[1].toLowerCase()];

                if (step) {
                    reportStartupProgress({
                        percent: step.percent,
                        label: 'Optimisation de l’application…',
                        detail: step.detail,
                        stage: 'prepare',
                    });
                }
            },
            120_000,
        );

        logStartup('artisan optimize finished', {
            durationMs: Date.now() - startedAt,
            status: result.status,
            stderr: String(result.stderr ?? '').slice(-2000),
        });

        if (result.status === 124) {
            console.error('Caching view and routes timed out, continuing without it.');
        } else if (result.status !== 0) {
            console.error('Failed to cache view and routes:', result.stderr.toString());
        } else {
            if (fullOptimize) {
                store.set('optimized_version', app.getVersion());
            }

            reportStartupProgress({
                percent: 46,
                label: 'Optimisation terminée',
                detail: 'Application prête à démarrer',
                stage: 'prepare',
            });
        }
    }

    // Migrate the database
    if (shouldMigrateDatabase(store)) {
        logStartup('Running migrations');

        if (parseInt(process.env.SHELL_VERBOSITY) > 0) {
            console.log('Database path:', databaseFile);
        }

        const startedAt = Date.now();
        const result = await runMigrationsWithProgress(phpOptions, phpIniSettings, installationInitiale);

        logStartup('Migrations finished', {
            durationMs: Date.now() - startedAt,
            status: result.status,
            stderr: String(result.stderr ?? '').slice(-2000),
        });

        if (result.status !== 0) {
            console.error('Failed to migrate database:', result.stderr);
        } else {
            store.set('migrated_version', app.getVersion());
        }
    } else {
        reportStartupProgress({
            percent: 88,
            label: 'Base de données à jour',
            detail: '',
            stage: 'database',
        });
    }

    if (process.env.NODE_ENV === 'development') {
        console.log('Skipping Database migration while in development.');
        console.log('You may migrate manually by running: php artisan native:migrate');
    }

    let serverPath: string;
    let cwd: string;

    if (runningSecureBuild()) {
        serverPath = join(appPath, 'build', '__nativephp_app_bundle');
    } else {
        console.log('* * * Running from source * * *');
        serverPath = join(
            appPath,
            'vendor',
            'laravel',
            'framework',
            'src',
            'Illuminate',
            'Foundation',
            'resources',
            'server.php',
        );
        cwd = join(appPath, 'public');
    }

    reportStartupProgress({
        percent: 90,
        label: 'Démarrage du moteur…',
        detail: 'Initialisation du serveur local',
        stage: 'start',
    });

    await pause(120);

    console.log('Starting PHP server...');
    const phpPort = await getPhpPort();
    const phpServer = callPhp(
        ['-S', `127.0.0.1:${phpPort}`, serverPath],
        {
            cwd: cwd,
            env,
        },
        phpIniSettings,
    );

    const portRegex = /Development Server \(.*:([0-9]+)\) started/gm;

    return new Promise((resolve, reject) => {
        let resolved = false;

        const resolveOnce = (port: number, source: string): void => {
            if (resolved) {
                return;
            }

            resolved = true;
            logStartup('PHP server is up', { port, source });

            reportStartupProgress({
                percent: 97,
                label: 'Chargement de l’interface…',
                detail: 'Derniers préparatifs',
                stage: 'start',
            });

            resolve({
                port,
                process: phpServer,
            });
        };

        // Show urls called
        phpServer.stdout.on('data', (data) => {
            // [Tue Jan 14 19:51:00 2025] 127.0.0.1:52779 [POST] URI: /_native/api/events
            if (parseInt(process.env.SHELL_VERBOSITY) > 0) {
                console.log(data.toString().trim());
            }
        });

        // Show PHP errors and indicate which port the server is running on
        phpServer.stderr.on('data', (data) => {
            const error = data.toString();
            const match = portRegex.exec(data.toString());

            if (match) {
                const port = parseInt(match[1]);
                console.log('PHP Server started on port: ', port);
                resolveOnce(port, 'stderr');
            } else if (error.includes('[NATIVE_EXCEPTION]:')) {
                const logFile = join(storagePath, 'logs');

                console.log();
                console.error('Error in PHP:');
                console.error('  ' + error.split('[NATIVE_EXCEPTION]:')[1].trim());
                console.log('Please check your log files:');
                console.log('  ' + logFile);
                console.log();
            }
        });

        // Fallback: rely on the port actually accepting connections instead of
        // only on PHP printing the "Development Server started" line. Without
        // this the splash screen can wait forever.
        waitForPort(phpPort, 90_000).then((isUp) => {
            if (isUp) {
                resolveOnce(phpPort, 'port-probe');

                return;
            }

            logStartup('PHP server did not accept connections within 90s', { port: phpPort });

            if (!resolved) {
                resolved = true;
                reject(new Error(`The PHP server did not start within 90 seconds (port ${phpPort}).`));
            }
        });

        // Log when any error occurs (not started, not killed, couldn't send message, etc)
        phpServer.on('error', (error) => {
            logStartup('PHP server failed to start', { error: String(error) });

            if (!resolved) {
                reject(error);
            }
        });

        // Log when the PHP server exits
        phpServer.on('close', (code) => {
            logStartup('PHP server exited', { code });
            console.log(`PHP server exited with code ${code}`);
        });
    });
}

export {
    getAppPath,
    getDefaultEnvironmentVariables,
    getDefaultPhpIniSettings,
    retrieveNativePHPConfig,
    retrievePhpIniSettings,
    runningSecureBuild,
    serveApp,
    startScheduler,
};
