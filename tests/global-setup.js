// tests/global-setup.js
const { spawn } = require('child_process');
const fs = require('fs');
const path = require('path');
const http = require('http');

let server;

  module.exports = async function() {
  // Check if server is already running
  return new Promise((resolve, reject) => {
    console.log('Checking if PHP development server is already running on http://localhost:8090...');
 
    // Function to check if server is responding
    function checkServer() {
      const request = http.get('http://localhost:8090', (res) => {
        console.log('PHP server is already running on http://localhost:8090');
        resolve(); // Server is already running, so resolve immediately
      });
 
      request.on('error', (err) => {
        console.log('PHP server not running, attempting to start it...');
 
        // Create logs directory if it doesn't exist
        const logsDir = path.join(__dirname, '..', 'logs');
        if (!fs.existsSync(logsDir)) {
          fs.mkdirSync(logsDir, { recursive: true });
        }
 
        // Try to start PHP server with full path
        server = spawn('D:\\\\freeagentskills\\php\\php.exe', ['-S', 'localhost:8090', '-t', 'public', 'public/router.php'], {
          cwd: path.join(__dirname, '..'),
          stdio: ['pipe', 'pipe', 'pipe']
        });
 
        // Log server output
        server.stdout.on('data', (data) => {
          console.log(`PHP Server: ${data}`);
        });
 
        server.stderr.on('data', (data) => {
          console.error(`PHP Server Error: ${data}`);
        });
 
        // Wait for server to start and check if it's responding
        setTimeout(() => {
          // Check if server is responding
          const checkReady = () => {
            const req = http.get('http://localhost:8090', (res) => {
              console.log('PHP server started and responding on http://localhost:8090');
              resolve();
            });
 
            req.on('error', (err) => {
              console.log('Server not ready yet, retrying...');
              setTimeout(checkReady, 1000); // Retry after 1 second
            });
          };
 
          checkReady();
        }, 2000); // Wait 2 seconds before first check
 
        // Handle server errors
        server.on('error', (err) => {
          console.error('Failed to start PHP server:', err);
          reject(err);
        });
 
        // Store server reference for potential cleanup
        global.phpServer = server;
      });
    }
 
    checkServer();
  });
};