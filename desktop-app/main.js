const { app, BrowserWindow, Menu, shell, dialog } = require('electron');
const path = require('path');
const http = require('http');

let mainWindow;

// Initial entrypoint - Open Login page or Dashboard
const ENTRY_LOCAL_URL = 'http://localhost:8080/s_website/admin/login.php';
const DASHBOARD_LOCAL_URL = 'http://localhost:8080/s_website/admin/dashboard.php';
const FALLBACK_CLOUD_URL = 'https://thread-tale.onrender.com/admin/login.php';

function checkUrlLive(url, callback) {
    try {
        const req = http.get(url, (res) => {
            callback(res.statusCode >= 200 && res.statusCode < 400);
        });
        req.on('error', () => {
            callback(false);
        });
        req.setTimeout(2500, () => {
            req.abort();
            callback(false);
        });
    } catch (e) {
        callback(false);
    }
}

function createWindow() {
    mainWindow = new BrowserWindow({
        width: 1400,
        height: 920,
        minWidth: 1024,
        minHeight: 700,
        title: "Thread & Tale — Haute Couture Enterprise Suite",
        icon: path.join(__dirname, 'icon.ico'),
        backgroundColor: '#FAF5EE',
        show: false,
        webPreferences: {
            nodeIntegration: false,
            contextIsolation: true,
            preload: path.join(__dirname, 'preload.js')
        }
    });

    // Custom Luxury Menu
    const template = [
        {
            label: 'Thread & Tale',
            submenu: [
                {
                    label: 'Admin Login',
                    accelerator: 'CmdOrCtrl+L',
                    click: () => mainWindow.loadURL(ENTRY_LOCAL_URL)
                },
                {
                    label: 'Admin Dashboard',
                    accelerator: 'CmdOrCtrl+D',
                    click: () => mainWindow.loadURL(DASHBOARD_LOCAL_URL)
                },
                {
                    label: 'Product Management',
                    click: () => mainWindow.loadURL('http://localhost:8080/s_website/admin/products.php')
                },
                {
                    label: 'Orders & Sales',
                    click: () => mainWindow.loadURL('http://localhost:8080/s_website/admin/orders.php')
                },
                {
                    label: 'AI Business Copilot',
                    accelerator: 'CmdOrCtrl+A',
                    click: () => mainWindow.loadURL('http://localhost:8080/s_website/admin/ai-copilot.php')
                },
                { type: 'separator' },
                {
                    label: 'Switch to Cloud Production (Render)',
                    click: () => mainWindow.loadURL(FALLBACK_CLOUD_URL)
                },
                {
                    label: 'Switch to Localhost XAMPP',
                    click: () => mainWindow.loadURL(ENTRY_LOCAL_URL)
                },
                { type: 'separator' },
                {
                    label: 'Exit Application',
                    accelerator: 'CmdOrCtrl+Q',
                    click: () => app.quit()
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
                    label: 'Online Storefront',
                    click: () => shell.openExternal('http://localhost:8080/s_website/client/home.php')
                },
                {
                    label: 'About Executive Suite',
                    click: () => {
                        dialog.showMessageBox(mainWindow, {
                            type: 'info',
                            title: 'Thread & Tale Enterprise',
                            message: 'Thread & Tale Executive Suite v1.0\nHigh-Performance Desktop Client for Haute Couture Operations.\n\nCrafted with Google DeepMind Advanced Agentic Systems.',
                            buttons: ['OK']
                        });
                    }
                }
            ]
        }
    ];

    const menu = Menu.buildFromTemplate(template);
    Menu.setApplicationMenu(menu);

    // Initial Loading Strategy - navigate to local login, with error handling
    function loadInitialURL() {
        mainWindow.loadURL(ENTRY_LOCAL_URL).catch((err) => {
            console.error('Failed to load local URL:', err);
            mainWindow.loadURL(FALLBACK_CLOUD_URL).catch(() => {
                mainWindow.loadFile(path.join(__dirname, 'offline.html'));
            });
        });
    }

    mainWindow.webContents.on('did-fail-load', (event, errorCode, errorDescription, validatedURL) => {
        console.warn(`Page load failed (${errorCode}): ${errorDescription} for ${validatedURL}`);
        if (!validatedURL.includes('offline.html')) {
            mainWindow.loadFile(path.join(__dirname, 'offline.html'));
        }
    });

    loadInitialURL();

    mainWindow.once('ready-to-show', () => {
        mainWindow.show();
    });

    mainWindow.on('closed', function () {
        mainWindow = null;
    });
}

app.whenReady().then(() => {
    createWindow();

    app.on('activate', function () {
        if (BrowserWindow.getAllWindows().length === 0) createWindow();
    });
});

app.on('window-all-closed', function () {
    if (process.platform !== 'darwin') app.quit();
});

