<?php
/**
 * OpenCodeAdapter - Intercepts Skill tool calls in OpenCode
 * Reads from opencode.json config, hooks into Skill invocation
 */
class OpenCodeAdapter
{
    private HashChain $hashChain;
    private CallStorage $storage;
    private array $config;
    private string $platform = 'opencode';

    public function __construct(HashChain $hashChain, CallStorage $storage, array $config = [])
    {
        $this->hashChain = $hashChain;
        $this->storage = $storage;
        $this->config = $config;
    }

    /**
     * Initialize from opencode.json
     * @param string $configPath Path to opencode.json
     * @return self
     */
    public static function fromConfigFile(string $configPath): self
    {
        $config = json_decode(file_get_contents($configPath), true);
        $srwConfig = $config['skill-runtime'] ?? [];

        $hashChain = new HashChain();
        $hashChain->initialize('opencode');

        $storagePath = $srwConfig['record_path'] ?? '.planning/skill-runtime/calls/';
        $storage = new CallStorage($storagePath);

        return new self($hashChain, $storage, $srwConfig);
    }

    /**
     * Intercept a skill call
     * @param string $skillName
     * @param array $input
     * @param mixed $output
     * @return array Call record
     */
    public function interceptCall(string $skillName, array $input, $output): array
    {
        $callId = $this->generateUuid();
        $timestamp = gmdate('c');

        $hashes = $this->hashChain->generateHashes($callId, $input, $output, $timestamp);

        $record = [
            'schema_version' => '1.0',
            'call_id' => $callId,
            'timestamp' => $timestamp,
            'platform' => $this->platform,
            'caller' => [
                'agent_id' => $this->config['agent_id'] ?? 'main',
                'skill_chain' => $this->config['skill_chain'] ?? []
            ],
            'skill' => [
                'name' => $skillName,
                'path' => $this->config['skill_path'] ?? '',
                'version_hash' => $this->config['version_hash'] ?? ''
            ],
            'input' => [
                'hash' => $hashes['input_hash'],
                'compressed' => base64_encode(gzencode(json_encode($input)))
            ],
            'output' => [
                'hash' => $hashes['output_hash'],
                'signature' => $hashes['signature']
            ],
            'prev_hash' => $hashes['prev_hash'],
            'chain_valid' => true,
            'extensions' => []
        ];

        $this->storage->save($callId, $record);
        return $record;
    }

    /**
     * Generate UUID v4 (delegates to SRW_Utils)
     * @return string
     */
    private function generateUuid(): string
    {
        return SRW_Utils::generateUuid();
    }
}
?>
