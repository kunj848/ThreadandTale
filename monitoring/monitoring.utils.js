// ==============================================================================
// Thread & Tale - Monitoring Utilities
// ==============================================================================

function parseUserAgent(ua = '') {
    const s = ua.toLowerCase();
    let browser = 'Unknown';
    let deviceType = 'Desktop';

    if (/mobile|android|touch|iphone|ipad|ipod/.test(s)) {
        deviceType = /tablet|ipad/.test(s) ? 'Tablet' : 'Mobile';
    }

    if (/chrome|crios/.test(s) && !/edge|edg|opr|opera/.test(s)) {
        browser = 'Chrome';
    } else if (/safari/.test(s) && !/chrome|crios/.test(s)) {
        browser = 'Safari';
    } else if (/firefox|fxios/.test(s)) {
        browser = 'Firefox';
    } else if (/edg/.test(s)) {
        browser = 'Edge';
    } else if (/opera|opr/.test(s)) {
        browser = 'Opera';
    }

    return { browser, deviceType };
}

function sanitizeErrorMessage(msg = '') {
    if (typeof msg !== 'string') msg = String(msg);
    // Strip database credentials, passwords, tokens, stack traces
    return msg
        .replace(/mongodb(\+srv)?:\/\/[^\s]+/gi, 'mongodb://[credentials-hidden]')
        .replace(/password['"]?\s*[:=]\s*['"]?[^,\s'"]+/gi, 'password=[redacted]')
        .replace(/token['"]?\s*[:=]\s*['"]?[^,\s'"]+/gi, 'token=[redacted]')
        .replace(/at\s+[\w\.\/\\_-]+:\d+:\d+/gi, '')
        .substring(0, 200)
        .trim();
}

function formatBytes(bytes) {
    if (bytes === 0) return '0 B';
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

module.exports = {
    parseUserAgent,
    sanitizeErrorMessage,
    formatBytes
};

