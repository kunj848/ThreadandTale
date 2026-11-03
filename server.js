const express = require('express');
const cors = require('cors');
const dns = require('dns');
const fs = require('fs');
const path = require('path');
const http = require('http');
const { WebSocketServer, WebSocket } = require('ws');
const { createProxyMiddleware } = require('http-proxy-middleware');

// Public DNS servers for MongoDB Atlas SRV resolution
try {
    dns.setServers(['8.8.8.8', '1.1.1.1']);
} catch (e) {
    console.warn('DNS server setting notice:', e.message);
}

const { MongoClient } = require('mongodb');

// Configuration from .env
const envPath = path.join(__dirname, '.env');
let uri = 'mongodb+srv://admin:ThreadTale%402026@threadandteals.j3zoqcj.mongodb.net/?retryWrites=true&w=majority';
let dbName = 'threadandteals';

if (fs.existsSync(envPath)) {
    const lines = fs.readFileSync(envPath, 'utf8').split('\n');
    for (const line of lines) {
        const trimmed = line.trim();
        if (trimmed.startsWith('MONGODB_URI=')) {
            uri = trimmed.replace('MONGODB_URI=', '').replace(/^["']|["']$/g, '');
        }
        if (trimmed.startsWith('MONGODB_DATABASE=')) {
            dbName = trimmed.replace('MONGODB_DATABASE=', '').replace(/^["']|["']$/g, '');
        }
    }
}

const app = express();
app.use(cors());
app.use(express.json({ limit: '10mb' }));
app.use(express.urlencoded({ extended: true, limit: '10mb' }));

const PORT = process.env.PORT || 5000;
const APACHE_TARGET = 'http://localhost:8080';

let client = null;
let db = null;

async function connectToMongo() {
    try {
        console.log('Connecting to MongoDB Atlas Cluster...');
        client = new MongoClient(uri, {
            serverSelectionTimeoutMS: 8000,
            connectTimeoutMS: 12000
        });
        await client.connect();
        db = client.db(dbName);
        const pingRes = await db.command({ ping: 1 });
        const cols = await db.listCollections().toArray();
        const colNames = cols.map(c => c.name);

        console.log('\n======================================================================');
        console.log('🎉 mongodb atlas database connected succesfully on Node.js Server');
        console.log('======================================================================');
        console.log('🌐 Node.js Admin Panel Host : http://localhost:' + PORT + '/admin/');
        console.log('📦 Cluster Database         : ' + dbName);
        console.log('⚡ Atlas Ping Response      : ' + JSON.stringify(pingRes));
        console.log('📁 Active Collections       : ' + colNames.join(', '));
        console.log('======================================================================\n');
        return true;
    } catch (err) {
        console.error('❌ MongoDB Atlas Connection Failed:', err.message);
        return false;
    }
}


// Real-time Order Broadcast Webhook (Called by Checkout API)
app.post('/api/admin/broadcast-order', (req, res) => {
    try {
        const orderData = req.body;
        console.log('⚡ [Order Broadcast]:', orderData.order_number, 'by', orderData.customer_name);
        broadcastWebSocket(orderData);
        res.json({ success: true, message: 'Order broadcasted to all admin panels' });
    } catch (e) {
        res.status(500).json({ success: false, message: e.message });
    }
});

// -------------------------------------------------------------
// Direct MongoDB Atlas REST API Endpoints on Node.js Server
// -------------------------------------------------------------
app.get('/api/health', async (req, res) => {
    try {
        if (!db) {
            return res.status(500).json({ success: false, message: 'Database not connected' });
        }
        const ping = await db.command({ ping: 1 });
        const cols = await db.listCollections().toArray();
        res.json({
            success: true,
            status: 'mongodb atlas database connected succesfully',
            database: dbName,
            collections: cols.map(c => c.name),
            ping
        });
    } catch (e) {
        res.status(500).json({ success: false, error: e.message });
    }
});

app.get('/api/settings', async (req, res) => {
    try {
        const settings = await db.collection('settings').find({}).toArray();
        res.json({ success: true, count: settings.length, data: settings });
    } catch (e) {
        res.status(500).json({ success: false, error: e.message });
    }
});

app.get('/api/products', async (req, res) => {
    try {
        const products = await db.collection('products').find({}).toArray();
        res.json({ success: true, count: products.length, data: products });
    } catch (e) {
        res.status(500).json({ success: false, error: e.message });
    }
});

app.get('/api/categories', async (req, res) => {
    try {
        const categories = await db.collection('categories').find({}).toArray();
        res.json({ success: true, count: categories.length, data: categories });
    } catch (e) {
        res.status(500).json({ success: false, error: e.message });
    }
});

// Update category endpoint directly on Node API
app.post('/api/categories/update', async (req, res) => {
    try {
        const { id, name, slug, description, is_active } = req.body;
        if (!id || !name) {
            return res.status(400).json({ success: false, message: 'ID and Name are required.' });
        }
        await db.collection('categories').updateOne(
            { $or: [{ _id: id }, { id: parseInt(id) || 0 }] },
            { 
                $set: { 
                    name, 
                    slug, 
                    description, 
                    isActive: is_active === '1' || is_active === 1 || is_active === true,
                    updatedAt: new Date()
                } 
            },
            { upsert: false }
        );

        // Broadcast category update via WebSocket
        broadcastWebSocket({
            type: 'CATEGORY_UPDATED',
            id,
            name,
            timestamp: new Date().toISOString()
        });

        res.json({ success: true, message: `Category '${name}' updated successfully in Database!` });
    } catch (e) {
        res.status(500).json({ success: false, message: e.message });
    }
});

// Broadcast helper for WebSocket
function broadcastWebSocket(payload) {
    if (!wss) return;
    const msg = JSON.stringify(payload);
    wss.clients.forEach(client => {
        if (client.readyState === WebSocket.OPEN) {
            client.send(msg);
        }
    });
}

// -------------------------------------------------------------
// Reverse Proxy for Admin Panel and Storefront (Apache PHP Backend)
// -------------------------------------------------------------
const apacheProxy = createProxyMiddleware({
    target: APACHE_TARGET,
    changeOrigin: true,
    ws: false, // handled directly by our WebSocketServer below
    autoRewrite: true,
    hostRewrite: `localhost:${PORT}`,
    pathRewrite: (pathname, req) => {
        if (pathname.startsWith('/s_website/')) {
            return pathname;
        }
        return '/s_website' + (pathname.startsWith('/') ? pathname : '/' + pathname);
    },
    on: {
        proxyRes: (proxyRes, req, res) => {
            if (proxyRes.headers['location']) {
                proxyRes.headers['location'] = proxyRes.headers['location']
                    .replace('localhost:8080/s_website', `localhost:${PORT}`)
                    .replace('localhost:8080', `localhost:${PORT}`);
            }
        },
        error: (err, req, res) => {
            console.error('Proxy Error:', err.message);
            res.status(502).send('Node.js Gateway Error: Could not connect to backend web server.');
        }
    }
});

app.use((req, res, next) => {
    if (req.path.startsWith('/api/health') ||
        req.path.startsWith('/api/settings') ||
        req.path.startsWith('/api/products') ||
        req.path.startsWith('/api/categories')) {
        return next();
    }
    apacheProxy(req, res, next);
});

// Create HTTP server wrapping Express
const server = http.createServer(app);

// Initialize Native WebSocket Server attached to HTTP server
const wss = new WebSocketServer({ noServer: true });

server.on('upgrade', (request, socket, head) => {
    const { pathname } = new URL(request.url, `http://${request.headers.host}`);
    if (pathname === '/ws') {
        wss.handleUpgrade(request, socket, head, (ws) => {
            wss.emit('connection', ws, request);
        });
    } else {
        socket.destroy();
    }
});

wss.on('connection', (ws, req) => {
    // Only log if connection is sustained, to avoid log flooding
    ws.isAlive = true;
    ws.on('pong', () => { ws.isAlive = true; });

    ws.send(JSON.stringify({
        type: 'WS_CONNECTED',
        message: 'Thread & Tale Real-Time Atelier WebSocket Gateway Active',
        timestamp: new Date().toISOString()
    }));

    ws.on('message', (message) => {
        try {
            const data = JSON.parse(message.toString());
            // Broadcast event across all admin and client instances
            wss.clients.forEach(client => {
                if (client !== ws && client.readyState === WebSocket.OPEN) {
                    client.send(JSON.stringify(data));
                }
            });
        } catch (e) {
            console.warn('WS message parse error:', e.message);
        }
    });

    ws.on('close', () => {
        // Closed quietly without terminal clutter
    });
});

// Periodic ping to keep active sockets healthy
const pingInterval = setInterval(() => {
    wss.clients.forEach((ws) => {
        if (!ws.isAlive) return ws.terminate();
        ws.isAlive = false;
        ws.ping();
    });
}, 30000);

wss.on('close', () => clearInterval(pingInterval));

// Start Server and Output Complete Status Report in Terminal
async function start() {
    server.listen(PORT, () => {
        console.log('\n======================================================================');
        console.log('✨ THREAD & TALE ATELIER — FULL-STACK HYBRID SERVER ACTIVE');
        console.log('======================================================================');
        console.log(`📡 Node.js HTTP & Proxy Gateway : http://localhost:${PORT}`);
        console.log(`⚡ Native Real-Time WebSocket    : ws://localhost:${PORT}/ws`);
        console.log('----------------------------------------------------------------------');
        console.log('🔗 ACTIVE REST APIs RUNNING ON SERVER:');
        console.log(`   [GET]  http://localhost:${PORT}/api/health`);
        console.log(`   [GET]  http://localhost:${PORT}/api/settings`);
        console.log(`   [GET]  http://localhost:${PORT}/api/products`);
        console.log(`   [GET]  http://localhost:${PORT}/api/categories`);
        console.log(`   [POST] http://localhost:${PORT}/api/categories/update`);
        console.log(`   [POST] http://localhost:${PORT}/api/v1/categories/update.php (Proxied)`);
        console.log(`   [POST] http://localhost:${PORT}/api/v1/ai/detect_product_name.php (Proxied)`);
        console.log(`   [POST] http://localhost:${PORT}/client/api/auth.php (Proxied)`);
        console.log('----------------------------------------------------------------------');
        console.log('💎 ADMIN PANEL DASHBOARDS:');
        console.log(`   👉 Admin Dashboard  : http://localhost:${PORT}/admin/dashboard.php`);
        console.log(`   👉 Categories Mgmt  : http://localhost:${PORT}/admin/categories.php`);
        console.log(`   👉 Add Product      : http://localhost:${PORT}/admin/product-add.php`);
        console.log('======================================================================\n');
    });

    // Connect to MongoDB Atlas asynchronously without blocking HTTP/WebSocket initialization
    connectToMongo();
}

start();
