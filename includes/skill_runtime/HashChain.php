<?php
/**
 * HashChain - Core hash chain logic for SRW
 * Handles SHA-256 hashing, chain linking, signature generation
 */
class HashChain
{
    private string $genesisPrefix = 'genesis-';
    private ?string $lastCallId = null;
    private ?string $lastHash = null;

    /**
     * Initialize hash chain (genesis block)
     * @param string $platform Platform name (opencode, claude-code, etc.)
     * @return string Genesis hash
     */
    public function initialize(string $platform): string
    {
        $this->lastHash = hash('sha256', $this->genesisPrefix . $platform . '-' . date('Y-m-d'));
        $this->lastCallId = null;
        return $this->lastHash;
    }

    /**
     * Generate call record hash chain values
     * @param string $callId UUID v4
     * @param array $input Input parameters
     * @param mixed $output Output data
     * @param string $timestamp ISO8601 timestamp
     * @return array{prev_hash: string, input_hash: string, output_hash: string, signature: string}
     */
    public function generateHashes(string $callId, array $input, $output, string $timestamp): array
    {
        $inputHash = hash('sha256', json_encode($input, JSON_UNESCAPED_UNICODE));
        $outputHash = hash('sha256', json_encode($output, JSON_UNESCAPED_UNICODE));
        $prevHash = $this->lastHash ?? hash('sha256', $this->genesisPrefix . 'opencode-' . date('Y-m-d'));

        $signature = hash('sha256', $callId . $prevHash . $inputHash . json_encode($output) . $timestamp);

        $this->lastCallId = $callId;
        $this->lastHash = hash('sha256', $callId . $prevHash . $inputHash . $outputHash . $timestamp);

        return [
            'prev_hash' => $prevHash,
            'input_hash' => $inputHash,
            'output_hash' => $outputHash,
            'signature' => $signature
        ];
    }

    /**
     * Verify a call record's integrity
     * @param array $record The call record to verify
     * @param string|null $expectedPrevHash Expected previous hash
     * @return bool True if valid
     */
    public function verifyRecord(array $record, ?string $expectedPrevHash): bool
    {
        // Verify prev_hash matches expected
        if ($expectedPrevHash !== null && ($record['prev_hash'] ?? '') !== $expectedPrevHash) {
            return false;
        }

        // Verify signature
        $expectedSig = hash('sha256',
            ($record['call_id'] ?? '') .
            ($record['prev_hash'] ?? '') .
            ($record['input']['hash'] ?? '') .
            json_encode($record['output'] ?? '') .
            ($record['timestamp'] ?? '')
        );

        return hash_equals($expectedSig, $record['output']['signature'] ?? '');
    }
}
?>
