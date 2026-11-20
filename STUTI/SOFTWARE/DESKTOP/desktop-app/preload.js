const { contextBridge, ipcRenderer } = require('electron');

// Expose strictly whitelisted, sanitized APIs to renderer with zero raw node exposure
contextBridge.exposeInMainWorld('threadTaleDesktop', {
    platform: process.platform,
    version: '1.0.0',
    isDesktop: true,
    ping: () => 'pong',
    getConnectionMode: () => ipcRenderer.invoke('get-connection-mode'),
    switchMode: (mode) => ipcRenderer.send('switch-connection-mode', mode),
    checkHealth: () => ipcRenderer.invoke('check-server-health')
});

