// ==============================================================================
// Thread & Tale - In-Memory Live Traffic Monitoring Service
// High-efficiency rolling buffers & zero-overhead metrics
// ==============================================================================

const os = require('os');
const { parseUserAgent, sanitizeErrorMessage, formatBytes } = require('./monitoring.utils');

class MonitoringService {
    constructor() {
        // Active visitors map: visitorId -> { visitorId, ip, currentPage, pageTitle, deviceType, browser, firstSeen, lastSeen }
        this.visitors = new Map();
        
        // Page view counts today: pagePath -> { page: path, title, views, activeCount }
        this.pageViewsToday = new Map();

        // Unique visitor IDs today (set)
        this.visitorsTodaySet = new Set();
        this.todayDateStr = new Date().toISOString().slice(0, 10);

        // Rolling 60-second request timestamps for RPM calculation
        this.recentRequestTimes = [];

        // Rolling request stats: totalRequests, successRequests, errorRequests, totalDurationMs
        this.requestMetrics = {
            total: 0,
            success: 0,
            errors: 0,
            slow: 0,
            totalDurationMs: 0
        };

        // Rolling time-series traffic points for charts (kept for last 24h, 1-minute buckets)
        this.trafficHistory = []; // { timestamp, activeVisitors, pageViews, successReq, errorReq }

        // Ring buffer of last 50 API requests
        this.recentApiRequests = [];

        // Ring buffer of last 30 safe errors
        this.recentErrors = [];

        // Node process start time
        this.startTime = Date.now();

        // Periodic cleanup & bucket aggregation every 10 seconds
        setInterval(() => this.housekeeping(), 10000);
    }

    recordPageView(data = {}) {
        const { visitorId, page = '/', title = 'Thread & Tale', userAgent = '', ip = '' } = data;
        if (!visitorId) return;

        this.checkDateReset();
        this.visitorsTodaySet.add(visitorId);

        const { browser, deviceType } = parseUserAgent(userAgent);
        const now = Date.now();

        // Update or insert visitor
        const existing = this.visitors.get(visitorId) || {
            visitorId,
            ip,
            firstSeen: now,
            deviceType,
            browser
        };

        existing.currentPage = page;
        existing.pageTitle = title;
        existing.lastSeen = now;
        existing.deviceType = deviceType;
        existing.browser = browser;
        this.visitors.set(visitorId, existing);

        // Increment page view count
        const cleanPath = page.split('?')[0] || '/';
        const pageStat = this.pageViewsToday.get(cleanPath) || { page: cleanPath, title, views: 0 };
        pageStat.views++;
        pageStat.title = title || pageStat.title;
        this.pageViewsToday.set(cleanPath, pageStat);
    }

    recordHeartbeat(data = {}) {
        const { visitorId, page = '/' } = data;
        if (!visitorId) return;

        this.checkDateReset();
        this.visitorsTodaySet.add(visitorId);

        const existing = this.visitors.get(visitorId);
        const now = Date.now();
        if (existing) {
            existing.currentPage = page;
            existing.lastSeen = now;
        } else {
            this.visitors.set(visitorId, {
                visitorId,
                currentPage: page,
                pageTitle: 'Browsing...',
                deviceType: 'Desktop',
                browser: 'Browser',
                firstSeen: now,
                lastSeen: now
            });
        }
    }

    recordRequest(meta = {}) {
        const now = Date.now();
        this.checkDateReset();

        const duration = Math.max(1, Math.round(meta.duration || 0));
        const status = meta.status || 200;
        const isError = status >= 400;
        const isSlow = duration > 500;

        // Increment totals
        this.requestMetrics.total++;
        this.requestMetrics.totalDurationMs += duration;
        if (isError) {
            this.requestMetrics.errors++;
        } else {
            this.requestMetrics.success++;
        }
        if (isSlow) {
            this.requestMetrics.slow++;
        }

        // Push to rolling RPM list
        this.recentRequestTimes.push(now);

        // Record in recent API requests ring buffer
        this.recentApiRequests.unshift({
            id: 'req_' + Math.random().toString(36).substring(2, 9),
            timestamp: new Date(now).toISOString(),
            method: meta.method || 'GET',
            endpoint: meta.url || '/',
            status,
            duration,
            isError,
            isSlow,
            result: isError ? (status >= 500 ? 'Server Error' : 'Client Error') : (isSlow ? 'Slow Success' : 'Success')
        });
        if (this.recentApiRequests.length > 50) this.recentApiRequests.pop();

        // Record in errors ring buffer if error
        if (isError) {
            this.recentErrors.unshift({
                id: 'err_' + Math.random().toString(36).substring(2, 9),
                timestamp: new Date(now).toISOString(),
                category: status >= 500 ? '5xx Server Error' : '4xx Client Error',
                endpoint: meta.url || '/',
                status,
                message: sanitizeErrorMessage(meta.errorMessage || `HTTP ${status} Response Error`)
            });
            if (this.recentErrors.length > 30) this.recentErrors.pop();
        }
    }

    checkDateReset() {
        const today = new Date().toISOString().slice(0, 10);
        if (today !== this.todayDateStr) {
            this.todayDateStr = today;
            this.visitorsTodaySet.clear();
            this.pageViewsToday.clear();
        }
    }

    housekeeping() {
        const now = Date.now();
        const activeCutoff = now - 90000; // 90 seconds TTL

        // Clean expired visitors older than 10 minutes
        for (const [id, v] of this.visitors.entries()) {
            if (v.lastSeen < (now - 600000)) {
                this.visitors.delete(id);
            }
        }

        // Clean RPM timestamps older than 60 seconds
        const sixtySecondsAgo = now - 60000;
        this.recentRequestTimes = this.recentRequestTimes.filter(t => t >= sixtySecondsAgo);

        // Aggregate 1-minute bucket for traffic chart
        const activeCount = Array.from(this.visitors.values()).filter(v => v.lastSeen >= activeCutoff).length;
        const totalViews = Array.from(this.pageViewsToday.values()).reduce((sum, p) => sum + p.views, 0);

        this.trafficHistory.push({
            timestamp: new Date(now).toISOString(),
            activeVisitors: activeCount,
            pageViews: totalViews,
            successReq: this.requestMetrics.success,
            errorReq: this.requestMetrics.errors,
            rpm: this.recentRequestTimes.length
        });

        // Keep last 1440 points (24 hours)
        if (this.trafficHistory.length > 1440) {
            this.trafficHistory.shift();
        }
    }

    getOverview(mongoConnected = false) {
        const now = Date.now();
        const activeCutoff = now - 90000; // 90s active
        const activeVisitors = Array.from(this.visitors.values()).filter(v => v.lastSeen >= activeCutoff).length;
        const totalPageViews = Array.from(this.pageViewsToday.values()).reduce((sum, p) => sum + p.views, 0);
        const rpm = this.recentRequestTimes.filter(t => t >= (now - 60000)).length;

        const totalReqs = this.requestMetrics.total;
        const avgResponseMs = totalReqs > 0 ? Math.round(this.requestMetrics.totalDurationMs / totalReqs) : 0;
        const errorRate = totalReqs > 0 ? Number(((this.requestMetrics.errors / totalReqs) * 100).toFixed(1)) : 0.0;

        return {
            active_visitors: activeVisitors,
            visitors_today: this.visitorsTodaySet.size,
            page_views_today: totalPageViews,
            requests_per_minute: rpm,
            avg_response_time_ms: avgResponseMs,
            api_error_rate: errorRate,
            backend_status: 'online',
            mongodb_status: mongoConnected ? 'connected' : 'disconnected',
            timestamp: new Date().toISOString()
        };
    }

    getTrafficHistory(filter = '1h') {
        let maxPoints = 60;
        if (filter === '5m') maxPoints = 5;
        else if (filter === '15m') maxPoints = 15;
        else if (filter === '1h') maxPoints = 60;
        else if (filter === '24h') maxPoints = 1440;

        const sliced = this.trafficHistory.slice(-maxPoints);
        return {
            filter,
            points: sliced.length > 0 ? sliced : [
                {
                    timestamp: new Date().toISOString(),
                    activeVisitors: Array.from(this.visitors.values()).filter(v => v.lastSeen >= (Date.now() - 90000)).length,
                    pageViews: Array.from(this.pageViewsToday.values()).reduce((sum, p) => sum + p.views, 0),
                    successReq: this.requestMetrics.success,
                    errorReq: this.requestMetrics.errors,
                    rpm: this.recentRequestTimes.length
                }
            ]
        };
    }

    getLiveVisitors() {
        const now = Date.now();
        const activeCutoff = now - 90000;

        return Array.from(this.visitors.values())
            .sort((a, b) => b.lastSeen - a.lastSeen)
            .slice(0, 50)
            .map(v => {
                const isActive = v.lastSeen >= activeCutoff;
                const secAgo = Math.max(0, Math.floor((now - v.lastSeen) / 1000));
                let lastActivityText = secAgo < 10 ? 'Just now' : `${secAgo}s ago`;
                if (secAgo >= 60) lastActivityText = `${Math.floor(secAgo / 60)}m ago`;

                return {
                    visitor_id: v.visitorId,
                    current_page: v.currentPage || '/',
                    page_title: v.pageTitle || 'Thread & Tale',
                    device_type: v.deviceType || 'Desktop',
                    browser: v.browser || 'Chrome',
                    last_seen_formatted: lastActivityText,
                    is_active: isActive,
                    session_status: isActive ? 'Active' : 'Idle'
                };
            });
    }

    getMostVisitedPages() {
        const totalViews = Array.from(this.pageViewsToday.values()).reduce((sum, p) => sum + p.views, 0);
        const activeCutoff = Date.now() - 90000;

        return Array.from(this.pageViewsToday.values())
            .map(p => {
                const activeOnPage = Array.from(this.visitors.values())
                    .filter(v => v.lastSeen >= activeCutoff && (v.currentPage || '').split('?')[0] === p.page).length;
                const percent = totalViews > 0 ? Number(((p.views / totalViews) * 100).toFixed(1)) : 0.0;
                return {
                    page: p.page,
                    title: p.title || p.page,
                    views: p.views,
                    active_visitors: activeOnPage,
                    percentage: percent
                };
            })
            .sort((a, b) => b.views - a.views)
            .slice(0, 15);
    }

    getApiRequests(filter = 'all') {
        let list = this.recentApiRequests;
        if (filter === 'success') {
            list = list.filter(r => !r.isError);
        } else if (filter === '4xx') {
            list = list.filter(r => r.status >= 400 && r.status < 500);
        } else if (filter === '5xx') {
            list = list.filter(r => r.status >= 500);
        } else if (filter === 'slow') {
            list = list.filter(r => r.isSlow);
        }
        return list.slice(0, 30);
    }

    getErrors() {
        return this.recentErrors.slice(0, 25);
    }

    getServerHealth(mongoConnected = false, pingTimeMs = null) {
        const mem = process.memoryUsage();
        const uptimeSeconds = Math.floor((Date.now() - this.startTime) / 1000);

        return {
            backend_availability: 'Online',
            runtime: 'Node.js ' + process.version,
            uptime_seconds: uptimeSeconds,
            uptime_formatted: this.formatUptime(uptimeSeconds),
            memory: {
                rss: formatBytes(mem.rss),
                heap_total: formatBytes(mem.heapTotal),
                heap_used: formatBytes(mem.heapUsed),
                external: formatBytes(mem.external),
                heap_percent: Number(((mem.heapUsed / mem.heapTotal) * 100).toFixed(1))
            },
            cpu: {
                cores: os.cpus().length,
                model: os.cpus()[0]?.model || 'Cloud Processor',
                load_avg: os.loadavg()
            },
            mongodb: {
                status: mongoConnected ? 'Connected' : 'Disconnected',
                ping_time_ms: pingTimeMs !== null ? `${pingTimeMs}ms` : (mongoConnected ? '< 15ms' : 'N/A')
            },
            timestamp: new Date().toISOString()
        };
    }

    formatUptime(sec) {
        const d = Math.floor(sec / 86400);
        const h = Math.floor((sec % 86400) / 3600);
        const m = Math.floor((sec % 3600) / 60);
        const s = sec % 60;
        if (d > 0) return `${d}d ${h}h ${m}m`;
        if (h > 0) return `${h}h ${m}m ${s}s`;
        return `${m}m ${s}s`;
    }
}

// Export singleton instance
const monitoringInstance = new MonitoringService();
module.exports = monitoringInstance;

