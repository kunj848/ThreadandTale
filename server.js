const express = require('express');
const cors = require('cors');
const dns = require('dns');
const fs = require('fs');
const path = require('path');
const http = require('http');
const jwt = require('jsonwebtoken');
const bcrypt = require('bcryptjs');
const { WebSocketServer, WebSocket } = require('ws');
const { createProxyMiddleware, fixRequestBody } = require('http-proxy-middleware');

// Public DNS servers for MongoDB Atlas SRV resolution
try {
    dns.setServers(['8.8.8.8', '1.1.1.1']);
} catch (e) {
    console.warn('DNS server setting notice:', e.message);
}

const { MongoClient, ObjectId } = require('mongodb');

// Configuration from .env
const envPath = path.join(__dirname, '.env');
let uri = 'mongodb+srv://admin:ThreadTale%402026@threadandteals.j3zoqcj.mongodb.net/?retryWrites=true&w=majority';
let dbName = 'threadandteals';
let jwtSecret = 'thread_and_tale_luxury_atelier_jwt_secret_token_key_2026_secure';
let jwtExpiresIn = '24h';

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
        if (trimmed.startsWith('JWT_SECRET=')) {
            jwtSecret = trimmed.replace('JWT_SECRET=', '').replace(/^["']|["']$/g, '');
        }
        if (trimmed.startsWith('JWT_EXPIRES_IN=')) {
            jwtExpiresIn = trimmed.replace('JWT_EXPIRES_IN=', '').replace(/^["']|["']$/g, '');
        }
    }
}

const app = express();
app.use(cors());
app.use(express.json({ limit: '10mb' }));
app.use(express.urlencoded({ extended: true, limit: '10mb' }));

// -------------------------------------------------------------
// JWT Middleware for Node.js REST Endpoints
// -------------------------------------------------------------
function authenticateJwt(req, res, next) {
    const authHeader = req.headers['authorization'];
    const token = authHeader && authHeader.split(' ')[1]; // Bearer <token>

    if (!token) {
        return res.status(401).json({
            success: false,
            error: 'UNAUTHORIZED',
            message: 'Access denied. Missing Bearer JWT token.'
        });
    }

    try {
        const verified = jwt.verify(token, jwtSecret);
        req.user = verified;
        next();
    } catch (err) {
        return res.status(403).json({
            success: false,
            error: 'INVALID_TOKEN',
            message: 'Invalid or expired JWT token: ' + err.message
        });
    }
}

const PORT = process.env.PORT || 5000;
const APACHE_TARGET = 'http://localhost:8080';

let client = null;
let db = null;

let activePort = PORT;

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
        console.log('🌐 Node.js Admin Panel Host : http://localhost:' + activePort + '/admin/');
        console.log('🛍️ Node.js Client Storefront: http://localhost:' + activePort + '/client/');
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

// 1. JWT Authentication Sign-In Endpoint (Pure Node.js + MongoDB)
app.post('/api/node/auth/login', async (req, res) => {
    try {
        const { email, password } = req.body;
        if (!email || !password) {
            return res.status(400).json({ success: false, message: 'Email and password are required.' });
        }

        const normalizedEmail = email.toLowerCase().trim();
        const adminCol = db ? db.collection('admins') : null;
        let admin = adminCol ? await adminCol.findOne({ email: normalizedEmail }) : null;

        // Fallback default admin if first time launching
        let isMatch = false;
        if (admin && admin.password_hash) {
            isMatch = await bcrypt.compare(password, admin.password_hash);
        } else if (normalizedEmail === 'admin@threadandtale.com' && (password === 'Admin@123' || password === 'Admin@123456')) {
            isMatch = true;
        }

        if (!isMatch) {
            return res.status(401).json({ success: false, message: 'Invalid admin email or password.' });
        }

        // Generate JWT Token
        const tokenPayload = {
            id: admin ? (admin._id || admin.id) : 1,
            email: normalizedEmail,
            role: 'admin',
            name: admin ? admin.name : 'MS. STUTI PATHAK'
        };

        const token = jwt.sign(tokenPayload, jwtSecret, { expiresIn: jwtExpiresIn });

        res.json({
            success: true,
            message: 'Node.js JWT authentication successful.',
            token,
            token_type: 'Bearer',
            expires_in: jwtExpiresIn,
            user: tokenPayload
        });
    } catch (e) {
        res.status(500).json({ success: false, error: e.message });
    }
});

// 2. Protected JWT User Profile Endpoint
app.get('/api/node/auth/me', authenticateJwt, async (req, res) => {
    res.json({
        success: true,
        authenticated: true,
        user: req.user,
        server: 'Node.js Express Atelier Gateway'
    });
});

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
// Auto-Spawn Embedded PHP Server if Apache isn't already running
// -------------------------------------------------------------
const { spawn } = require('child_process');
let phpServerProcess = null;

function ensurePhpServerRunning() {
    const testReq = http.get(APACHE_TARGET + '/s_website/admin/login.php', (res) => {
        // Apache is already running!
    });
    testReq.on('error', () => {
        console.log('⚡ Starting internal high-speed PHP server on 127.0.0.1:8080...');
        try {
            phpServerProcess = spawn('php', ['-S', '127.0.0.1:8080', '-t', path.resolve(__dirname, '..')], {
                stdio: 'ignore',
                windowsHide: true
            });
            phpServerProcess.on('error', (e) => {
                console.warn('Notice on internal PHP server:', e.message);
            });
        } catch (e) {
            console.warn('Could not launch internal PHP server:', e.message);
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
    onProxyReq: fixRequestBody,
    pathRewrite: (pathname, req) => {
        if (pathname.startsWith('/s_website/')) {
            return pathname;
        }
        return '/s_website' + (pathname.startsWith('/') ? pathname : '/' + pathname);
    },
    on: {
        proxyReq: fixRequestBody,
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

// Start Server with Auto-Port Fallback and Status Output
async function start(portToUse = PORT) {
    activePort = portToUse;
    server.removeAllListeners('error');
    server.on('error', (err) => {
        if (err.code === 'EADDRINUSE') {
            console.warn(`\n⚠️ Port ${portToUse} is already occupied. Retrying on next port...`);
            const nextPort = Number(portToUse) + 1;
            start(nextPort);
        } else {
            console.error('Server error:', err);
        }
    });

    server.listen(portToUse, () => {
        console.log('\n======================================================================');
        console.log('✨ THREAD & TALE ATELIER — FULL-STACK HYBRID SERVER ACTIVE');
        console.log('======================================================================');
        console.log(`📡 Node.js HTTP & Proxy Gateway : http://localhost:${portToUse}`);
        console.log(`⚡ Native Real-Time WebSocket    : ws://localhost:${portToUse}/ws`);
        console.log('----------------------------------------------------------------------');
        console.log('🔗 ACTIVE REST APIs RUNNING ON SERVER:');
        console.log(`   [GET]  http://localhost:${portToUse}/api/health`);
        console.log(`   [GET]  http://localhost:${portToUse}/api/settings`);
        console.log(`   [GET]  http://localhost:${portToUse}/api/products`);
        console.log(`   [GET]  http://localhost:${portToUse}/api/categories`);
        console.log(`   [POST] http://localhost:${portToUse}/api/categories/update`);
        console.log(`   [POST] http://localhost:${portToUse}/api/v1/categories/update.php (Proxied)`);
        console.log(`   [POST] http://localhost:${portToUse}/api/v1/ai/detect_product_name.php (Proxied)`);
        console.log(`   [POST] http://localhost:${portToUse}/client/api/auth.php (Proxied)`);
        console.log('----------------------------------------------------------------------');
        console.log('🛍️ CLIENT STOREFRONT & CUSTOMER PORTAL:');
        console.log(`   👉 Storefront Home  : http://localhost:${portToUse}/client/`);
        console.log(`   👉 Product Catalog  : http://localhost:${portToUse}/client/catalog.php`);
        console.log(`   👉 Customer Account : http://localhost:${portToUse}/client/account.php`);
        console.log(`   👉 Cart & Checkout  : http://localhost:${portToUse}/client/checkout.php`);
        console.log('----------------------------------------------------------------------');
        console.log('💎 ADMIN PANEL DASHBOARDS:');
        console.log(`   👉 Admin Dashboard  : http://localhost:${portToUse}/admin/dashboard.php`);
        console.log(`   👉 Categories Mgmt  : http://localhost:${portToUse}/admin/categories.php`);
        console.log(`   👉 Add Product      : http://localhost:${portToUse}/admin/product-add.php`);
        console.log('======================================================================\n');
    });

    // Connect to MongoDB Atlas asynchronously without blocking HTTP/WebSocket initialization
    connectToMongo();
    
    // Ensure PHP backend is active for proxy
    ensurePhpServerRunning();
}

start();
module.exports = app;
