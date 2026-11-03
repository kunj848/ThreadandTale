const https = require('https');

const options = {
  hostname: 'api.github.com',
  path: '/repos/kunj848/Thread-and-Tale/actions/runs',
  headers: {
    'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'
  }
};

https.get(options, (res) => {
  let rawData = '';
  res.on('data', chunk => rawData += chunk);
  res.on('end', () => {
    try {
      const data = JSON.parse(rawData);
      if (data.workflow_runs && data.workflow_runs.length > 0) {
        console.log('=== GITHUB ACTIONS CI/CD PIPELINE STATUS ===');
        data.workflow_runs.slice(0, 3).forEach(run => {
          console.log('ID: ' + run.id);
          console.log('Name: ' + run.name);
          console.log('Event: ' + run.event);
          console.log('Status: ' + run.status);
          console.log('Conclusion: ' + (run.conclusion || 'in_progress / queued'));
          console.log('Commit: ' + run.head_commit.message.split('\n')[0]);
          console.log('URL: ' + run.html_url);
          console.log('--------------------------------------------');
        });
      } else {
        console.log('Status Response:', data.message || 'No runs found.');
      }
    } catch (e) {
      console.error('Error parsing response:', e);
    }
  });
}).on('error', (err) => {
  console.error('Network Error:', err.message);
});

