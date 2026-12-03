// ==============================================================================
// Thread & Tale - Monitoring Express Router
// ==============================================================================

const express = require('express');
const router = express.Router();
const controller = require('./monitoring.controller');

// 1. Public Visitor Tracking Endpoints
router.post('/monitoring/page-view', controller.handlePageView);
router.post('/monitoring/heartbeat', controller.handleHeartbeat);

// 2. Admin Live Monitoring Query Endpoints
router.get('/admin/monitoring/overview', controller.getOverview);
router.get('/admin/monitoring/traffic', controller.getTraffic);
router.get('/admin/monitoring/visitors', controller.getVisitors);
router.get('/admin/monitoring/pages', controller.getPages);
router.get('/admin/monitoring/api-requests', controller.getApiRequests);
router.get('/admin/monitoring/server-health', controller.getServerHealth);
router.get('/admin/monitoring/errors', controller.getErrors);

module.exports = router;

