// tests/global-teardown.js
const fs = require('fs');
const path = require('path');

module.exports = async function() {
  console.log('Stopping PHP development server...');
  
  if (global.phpServer) {
    // Try to gracefully close the server
    global.phpServer.kill('SIGTERM');
    
    // Wait a bit for graceful shutdown
    await new Promise(resolve => setTimeout(resolve, 1000));
    
    // Force kill if still running
    if (!global.phpServer.killed) {
      global.phpServer.kill('SIGKILL');
    }
  }
  
  console.log('PHP server stopped.');
};