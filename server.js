const express = require('express');
const cors = require('cors');
const dns = require('dns');
const fs = require('fs');
const path = require('path');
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

// 1. Direct MongoDB Atlas REST API Endpoints on Node.js Server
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

// 2. Full Reverse Proxy for Admin Panel and Storefront through this Node.js Server
// Rewrites all /admin, /assets, /s_website, and other requests to the Apache PHP server
const apacheProxy = createProxyMiddleware({
    target: APACHE_TARGET,
    changeOrigin: true,
    ws: true,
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
            // Rewrite 302 location headers from port 8080 to port 5000 so the browser stays on the Node.js server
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

// Mount proxy for everything not handled by the direct JSON API
app.use((req, res, next) => {
    if (req.path.startsWith('/api/health') ||
        req.path.startsWith('/api/settings') ||
        req.path.startsWith('/api/products') ||
        req.path.startsWith('/api/categories')) {
        return next();
    }
    apacheProxy(req, res, next);
});

// Start Server
async function start() {
    await connectToMongo();
    app.listen(PORT, () => {
        console.log(`📡 Thread & Tale Full-Stack Node.js Gateway running on http://localhost:${PORT}`);
        console.log(`👉 Open Admin Panel: http://localhost:${PORT}/admin/dashboard.php`);
        console.log(`👉 Open Products:    http://localhost:${PORT}/admin/products.php`);
        console.log(`👉 Open Categories:  http://localhost:${PORT}/admin/categories.php\n`);
    });
}

start();
