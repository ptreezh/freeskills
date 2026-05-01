import path from 'path';
import fs from 'fs';

export const SkillRuntimeWrapper = async ({ worktree, client, directory }) => {
  // Load SRW configuration from opencode.json
  let srwConfig = {
    enabled: true,
    record_path: '.planning/skill-runtime/calls/',
    hash_chain: true,
    genesis_hash: 'genesis-opencode-2026-05-01'
  };

  try {
    const config = await client.config.get();
    if (config['skill-runtime']) {
      srwConfig = { ...srwConfig, ...config['skill-runtime'] };
    }
  } catch (err) {
    console.warn('SRW: Could not read config, using defaults:', err.message);
  }

  if (!srwConfig.enabled) {
    return {
      "tool.execute.before": async () => {},
      "tool.execute.after": async () => {}
    };
  }

  const callsDir = path.resolve(worktree, srwConfig.record_path);
  fs.mkdirSync(callsDir, { recursive: true });

  // Helper: SHA-256 hash
  function sha256(data) {
    const hasher = new Bun.CryptoHasher("sha-256");
    hasher.update(typeof data === 'string' ? data : JSON.stringify(data));
    return hasher.digest("hex");
  }

  // Helper: Generate UUID v4
  function generateUuid() {
    return Bun.randomUUID();
  }

  // Helper: Get previous hash
  async function getPreviousHash() {
    let prevHash = srwConfig.genesis_hash;
    const latestPath = path.join(worktree, '.planning/skill-runtime/latest_call_id.txt');
    
    if (fs.existsSync(latestPath)) {
      try {
        const latestId = fs.readFileSync(latestPath, 'utf8').trim();
        const prevRecordPath = path.join(callsDir, `${latestId}.json`);
        
        if (fs.existsSync(prevRecordPath)) {
          const prevRecord = JSON.parse(fs.readFileSync(prevRecordPath, 'utf8'));
          prevHash = sha256(JSON.stringify(prevRecord));
        }
      } catch (err) {
        console.warn('SRW: Error reading previous hash:', err.message);
      }
    }
    
    return prevHash;
  }

  return {
    "tool.execute.before": async (input, output) => {
      if (input.tool !== "skill") return;
      // Tag with correlation ID for after hook
      output.args._srw_call_id = generateUuid();
      output.args._srw_timestamp = new Date().toISOString();
    },

    "tool.execute.after": async (input, output) => {
      if (input.tool !== "skill") return;
      
      const callId = input.args._srw_call_id || generateUuid();
      const timestamp = input.args._srw_timestamp || new Date().toISOString();
      const skillName = input.args.name;
      
      // Get previous hash
      const prevHash = await getPreviousHash();
      
      // Compute hashes
      const inputHash = sha256(JSON.stringify(input.args));
      const outputContent = output.output || "";
      const outputHash = sha256(outputContent);
      
      // Compute signature
      const signature = sha256(callId + prevHash + inputHash + outputContent + timestamp);
      
      // Build call record
      const record = {
        schema_version: "1.0",
        call_id: callId,
        timestamp: timestamp,
        platform: "opencode",
        caller: {
          agent_id: "main",
          skill_chain: []
        },
        skill: {
          name: skillName,
          path: "",
          version_hash: ""
        },
        input: {
          hash: inputHash,
          compressed: ""
        },
        output: {
          hash: outputHash,
          signature: signature
        },
        prev_hash: prevHash,
        chain_valid: true,
        extensions: {},
        validation_rules: ["hash-chain"]
      };
      
      // Save call record
      const recordPath = path.join(callsDir, `${callId}.json`);
      fs.writeFileSync(recordPath, JSON.stringify(record, null, 2));
      
      // Update latest pointer (atomic write)
      const latestPath = path.join(worktree, '.planning/skill-runtime/latest_call_id.txt');
      const latestTmp = `${latestPath}.tmp`;
      fs.writeFileSync(latestTmp, callId);
      fs.renameSync(latestTmp, latestPath);
      
      // Clean up temp fields
      delete output.args._srw_call_id;
      delete output.args._srw_timestamp;
    }
  };
};
