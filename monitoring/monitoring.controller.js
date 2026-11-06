// ==============================================================================
// Thread & Tale - Monitoring Controller
// ==============================================================================

const monitoringService = require('./monitoring.service');

// Reference to MongoDB connection status passed from server.js
let getMongoStatusFn = () => false;
let getMongoPingFn = async () => null;

function setMongoStatusCheckers(statusFn, pingFn) {
    if (typeof statusFn === 'function') getMongoStatusFn = statusFn;
    if (typeof pingFn === 'function') getMongoPingFn = pingFn;
}

const controller = {
    setMongoStatusCheckers,

    // Public Ingestion: Page View Tracking
    async handlePageView(req, res) {
        try {
            const { visitor_id, page, title } = req.body || {};
            const userAgent = req.headers['user-agent'] || '';
            const ip = req.headers['x-forwarded-for'] || req.socket?.remoteAddress || '';

            monitoringService.recordPageView({
                visitorId: visitor_id,
                page,
                title,
                userAgent,
                ip
            });

            res.json({ success: true, timestamp: Date.now() });
        } catch (err) {
            res.status(500).json({ success: false, error: err.message });
        }
    },

    // Public Ingestion: Heartbeat
    async handleHeartbeat(req, res) {
        try {
            const { visitor_id, page } = req.body || {};
            monitoringService.recordHeartbeat({ visitorId: visitor_id, page });
            res.json({ success: true, timestamp: Date.now() });
        } catch (err) {
            res.status(500).json({ success: false, error: err.message });
        }
    },

    // Admin: Overview Metrics Cards
    async getOverview(req, res) {
        try {
            const mongoConnected = getMongoStatusFn();
            const data = monitoringService.getOverview(mongoConnected);
            res.json({ success: true, data });
        } catch (err) {
            res.status(500).json({ success: false, error: err.message });
        }
    },

    // Admin: Traffic History Chart
    async getTraffic(req, res) {
        try {
            const filter = req.query.filter || '1h';
            const data = monitoringService.getTrafficHistory(filter);
            res.json({ success: true, data });
        } catch (err) {
            res.status(500).json({ success: false, error: err.message });
        }
    },

    // Admin: Active Visitors Table
    async getVisitors(req, res) {
        try {
            const visitors = monitoringService.getLiveVisitors();
            res.json({ success: true, data: visitors });
        } catch (err) {
            res.status(500).json({ success: false, error: err.message });
        }
    },

    // Admin: Most Visited Pages
    async getPages(req, res) {
        try {
            const pages = monitoringService.getMostVisitedPages();
            res.json({ success: true, data: pages });
        } catch (err) {
            res.status(500).json({ success: false, error: err.message });
        }
    },

    // Admin: API Performance Requests
    async getApiRequests(req, res) {
        try {
            const filter = req.query.filter || 'all';
            const requests = monitoringService.getApiRequests(filter);
            res.json({ success: true, data: requests });
        } catch (err) {
            res.status(500).json({ success: false, error: err.message });
        }
    },

    // Admin: Server Health
    async getServerHealth(req, res) {
        try {
            const mongoConnected = getMongoStatusFn();
            const pingMs = await getMongoPingFn();
            const health = monitoringService.getServerHealth(mongoConnected, pingMs);
            res.json({ success: true, data: health });
        } catch (err) {
            res.status(500).json({ success: false, error: err.message });
        }
    },

    // Admin: Recent Errors
    async getErrors(req, res) {
        try {
            const errors = monitoringService.getErrors();
            res.json({ success: true, data: errors });
        } catch (err) {
            res.status(500).json({ success: false, error: err.message });
        }
    }
};

module.exports = controller;

