import NativePHP, { startupProgressFromEventArguments } from '#plugin';
import { app } from 'electron';
import path from 'path';
import { createSplash, sendSplashProgress } from './splash.js';
// Inherit User's PATH in Process & ChildProcess
import fixPath from 'fix-path';
fixPath();

const buildPath = path.resolve(import.meta.dirname, import.meta.env.MAIN_VITE_NATIVEPHP_BUILD_PATH);
const defaultIcon = path.join(buildPath, 'icon.png');
const certificate = path.join(buildPath, 'cacert.pem');

const executable = process.platform === 'win32' ? 'php.exe' : 'php';
const phpBinary = path.join(buildPath, 'php', executable);
const appPath = path.join(buildPath, 'app');

let splashWindow;
let splashProgress = null;
let splashClosing = false;

function updateSplashProgress(payload) {
    if (!payload) return;

    splashProgress = payload;
    sendSplashProgress(splashWindow, payload);
}

function closeSplashAfterReady() {
    if (!splashWindow || splashClosing) return;

    splashClosing = true;
    updateSplashProgress({
        percent: 100,
        label: 'Application prête',
        detail: 'Ouverture de l’interface…',
    });

    setTimeout(() => {
        if (splashWindow) {
            splashWindow.close();
            splashWindow = null;
        }
    }, 750);
}

app.whenReady().then(() => {
    try {
        splashWindow = createSplash(appPath, import.meta.dirname);

        if (splashWindow) {
            splashWindow.webContents.on('did-finish-load', () => {
                if (splashProgress) {
                    sendSplashProgress(splashWindow, splashProgress);
                }
            });
        }
    } catch (error) {
        console.error('Error creating splash screen:', error);
    }

    // Le plugin NativePHP (process principal) publie ici la progression réelle
    // du démarrage : dossiers, optimisation, migrations, serveur PHP.
    app.on('em360-startup-progress', (...args) => {
        updateSplashProgress(startupProgressFromEventArguments(args));
    });

    NativePHP.bootstrap(app, defaultIcon, phpBinary, certificate, appPath);
});

app.on('browser-window-created', (event, window) => {
    if (splashWindow && window !== splashWindow) {
        window.webContents.on('did-navigate', (evt, url) => {
            if (url.startsWith('http://127.0.0.1') || url.startsWith('http://localhost')) {
                closeSplashAfterReady();
            }
        });
    }
});
