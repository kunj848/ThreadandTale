const { app, BrowserWindow, Menu, shell, ipcMain, dialog } = require('electron');
const path = require('path');
const http = require('http');
const https = require('https');

let mainWindow;

// Enterprise Environment Endpoints (Localhost dev vs Globally Hosted Production)
const LOCAL_BASE_URL = 'http://localhost:8080/s_website/admin/login.php';
const LOCAL_DASHBOARD_URL = 'http://localhost:8080/s_website/admin/dashboard.php';
const CLOUD_BASE_URL = 'https://thread-and-tale-web.onrender.com/admin/login.php';
const CLOUD_DASHBOARD_URL = 'https://thread-and-tale-web.onrender.com/admin/dashboard.php';

let activeTargetUrl = LOCAL_BASE_URL;

function checkEndpointHealth(targetUrl, callback) {
    try {
        const client = targetUrl.startsWith('https') ? https : http;
        const req = client.get(targetUrl, (res) => {
            callback(res.statusCode >= 200 && res.statusCode < 500);
        });
        req.on('error', () => callback(false));
        req.setTimeout(3500, () => {
            req.abort();
            callback(false);
        });
    } catch (e) {
        callback(false);
    }
}

function createWindow() {
    mainWindow = new BrowserWindow({
        width: 1440,
        height: 940,
        minWidth: 1080,
        minHeight: 720,
        title: "Thread & Tale — Haute Couture Enterprise Suite",
        icon: path.join(__dirname, 'icon.ico'),
        backgroundColor: '#0E0A07',
        show: false,
        webPreferences: {
            nodeIntegration: false,
            contextIsolation: true,
            sandbox: true,
            preload: path.join(__dirname, 'preload.js'),
            devTools: true
        }
    });

    // Content Security & Navigation Lockdown
    mainWindow.webContents.setWindowOpenHandler(({ url }) => {
        // Open safe external links (e.g. imagekit, documentation) in OS browser
        if (url.startsWith('https:') && !url.includes('onrender.com') && !url.includes('localhost')) {
            shell.openExternal(url);
        }
        return { action: 'deny' };
    });

    mainWindow.webContents.on('will-navigate', (event, navigationUrl) => {
        const parsedUrl = new URL(navigationUrl);
        const allowedHosts = ['localhost', '127.0.0.1', 'thread-and-tale-web.onrender.com', 'thread-tale.onrender.com'];
        if (!allowedHosts.includes(parsedUrl.hostname) && !navigationUrl.includes('offline.html')) {
            event.preventDefault();
            shell.openExternal(navigationUrl);
        }
    });

    // Handle initial connection with automatic fallback
    checkEndpointHealth(LOCAL_BASE_URL, (isLocalAvailable) => {
        if (isLocalAvailable) {
            activeTargetUrl = LOCAL_BASE_URL;
            mainWindow.loadURL(LOCAL_BASE_URL);
        } else {
            checkEndpointHealth(CLOUD_BASE_URL, (isCloudAvailable) => {
                if (isCloudAvailable) {
                    activeTargetUrl = CLOUD_BASE_URL;
                    mainWindow.loadURL(CLOUD_BASE_URL);
                } else {
                    mainWindow.loadFile(path.join(__dirname, 'offline.html'));
                }
            });
        }
    });

    mainWindow.once('ready-to-show', () => {
        mainWindow.show();
    });

    mainWindow.webContents.on('did-fail-load', () => {
        mainWindow.loadFile(path.join(__dirname, 'offline.html'));
    });

    buildLuxuryAppMenu();
}

function buildLuxuryAppMenu() {
    const template = [
        {
            label: 'Thread & Tale',
            submenu: [
                {
                    label: 'Admin Sign In',
                    accelerator: 'CmdOrCtrl+L',
                    click: () => mainWindow.loadURL(activeTargetUrl.includes('onrender') ? CLOUD_BASE_URL : LOCAL_BASE_URL)
                },
                {
                    label: 'Executive Dashboard',
                    accelerator: 'CmdOrCtrl+D',
                    click: () => mainWindow.loadURL(activeTargetUrl.includes('onrender') ? CLOUD_DASHBOARD_URL : LOCAL_DASHBOARD_URL)
                },
                { type: 'separator' },
                {
                    label: '🌐 Switch to Global Cloud (Render)',
                    click: () => {
                        activeTargetUrl = CLOUD_BASE_URL;
                        mainWindow.loadURL(CLOUD_BASE_URL);
                    }
                },
                {
                    label: '💻 Switch to Local Development (XAMPP)',
                    click: () => {
                        activeTargetUrl = LOCAL_BASE_URL;
                        mainWindow.loadURL(LOCAL_BASE_URL);
                    }
                },
                { type: 'separator' },
                {
                    label: 'Exit Suite',
                    accelerator: 'CmdOrCtrl+Q',
                    click: () => app.quit()
                }
            ]
        },
        {
            label: 'Navigation',
            submenu: [
                {
                    label: 'Products Catalog',
                    click: () => {
                        const base = activeTargetUrl.includes('onrender') ? 'https://thread-and-tale-web.onrender.com/admin/' : 'http://localhost:8080/s_website/admin/';
                        mainWindow.loadURL(base + 'products.php');
                    }
                },
                {
                    label: 'Inventory & Stock',
                    click: () => {
                        const base = activeTargetUrl.includes('onrender') ? 'https://thread-and-tale-web.onrender.com/admin/' : 'http://localhost:8080/s_website/admin/';
                        mainWindow.loadURL(base + 'inventory.php');
                    }
                },
                {
                    label: 'Client Orders',
                    click: () => {
                        const base = activeTargetUrl.includes('onrender') ? 'https://thread-and-tale-web.onrender.com/admin/' : 'http://localhost:8080/s_website/admin/';
                        mainWindow.loadURL(base + 'orders.php');
                    }
                },
                {
                    label: 'Customer Accounts',
                    click: () => {
                        const base = activeTargetUrl.includes('onrender') ? 'https://thread-and-tale-web.onrender.com/admin/' : 'http://localhost:8080/s_website/admin/';
                        mainWindow.loadURL(base + 'customers.php');
                    }
                },
                {
                    label: 'AI Intelligence Copilot',
                    click: () => {
                        const base = activeTargetUrl.includes('onrender') ? 'https://thread-and-tale-web.onrender.com/admin/' : 'http://localhost:8080/s_website/admin/';
                        mainWindow.loadURL(base + 'ai-copilot.php');
                    }
                }
            ]
        },
        {
            label: 'View',
            submenu: [
                { role: 'reload', accelerator: 'CmdOrCtrl+R' },
                { role: 'forceReload', accelerator: 'CmdOrCtrl+Shift+R' },
                { role: 'toggleDevTools', accelerator: 'F12' },
                { type: 'separator' },
                { role: 'resetZoom' },
                { role: 'zoomIn' },
                { role: 'zoomOut' },
                { type: 'separator' },
                { role: 'togglefullscreen' }
            ]
        },
        {
            label: 'Help',
            submenu: [
                {
                    label: 'About Thread & Tale Executive Desktop',
                    click: () => {
                        dialog.showMessageBox(mainWindow, {
                            type: 'info',
                            title: 'About Thread & Tale Desktop',
                            message: 'Thread & Tale Haute Couture — Enterprise Administrator Desktop Suite',
                            detail: 'Version: 1.0.0 (Windows x64 Release)\nConnected to MongoDB Atlas Cloud & Render Production.\nStrict Context Isolation & Secure IPC Active.'
                        });
                    }
                }
            ]
        }
    ];

    const menu = Menu.buildFromTemplate(template);
    Menu.setApplicationMenu(menu);
}

// IPC Handlers
ipcMain.handle('get-connection-mode', () => {
    return activeTargetUrl.includes('onrender') ? 'cloud' : 'local';
});

ipcMain.on('switch-connection-mode', (event, mode) => {
    if (mode === 'cloud') {
        activeTargetUrl = CLOUD_BASE_URL;
        mainWindow.loadURL(CLOUD_BASE_URL);
    } else {
        activeTargetUrl = LOCAL_BASE_URL;
        mainWindow.loadURL(LOCAL_BASE_URL);
    }
});

app.whenReady().then(createWindow);

app.on('window-all-closed', () => {
    if (process.platform !== 'darwin') {
        app.quit();
    }
});

app.on('activate', () => {
    if (BrowserWindow.getAllWindows().length === 0) {
        createWindow();
    }
});

