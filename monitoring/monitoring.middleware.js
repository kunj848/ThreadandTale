// ==============================================================================
// Thread & Tale - Request Monitoring Middleware
// High-efficiency, non-blocking request tracking
// ==============================================================================

const monitoringService = require('./monitoring.service');

function monitoringMiddleware(req, res, next) {
    // Avoid tracking socket upgrades or favicon
    if (req.path === '/favicon.ico' || req.path === '/ws') {
        return next();
    }

    const startHr = process.hrtime();
    const startTime = Date.now();

    // Hook on response finish
    res.on('finish', () => {
        try {
            const diff = process.hrtime(startHr);
            const durationMs = (diff[0] * 1e3) + (diff[1] * 1e-6);

            // Record request
            monitoringService.recordRequest({
                method: req.method,
                url: req.originalUrl || req.url,
                status: res.statusCode,
                duration: durationMs,
                errorMessage: res.locals?.errorMessage || ''
            });
        } catch (err) {
            // Silently ignore to protect primary app execution
        }
    });

    next();
}

module.exports = monitoringMiddleware;

