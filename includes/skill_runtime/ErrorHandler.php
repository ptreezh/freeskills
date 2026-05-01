<?php
/**
 * SRW_ErrorHandler - Handles SRW-specific errors
 * Implements degradation strategy (chain break → mark invalid, preserve for analysis)
 */
class SRW_ErrorHandler
{
    private string $logPath;
    private bool $degradedMode = false;

    public function __construct(string $logPath = 'logs/skill-runtime.log')
    {
        $this->logPath = $logPath;
        $dir = dirname($logPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    /**
     * Handle corrupted record
     * @param string $callId
     * @param string $reason
     * @param array|null $record Record to mark (passed by reference)
     * @return void
     */
    public function handleCorruptedRecord(string $callId, string $reason, ?array &$record = null): void
    {
        $this->log("CORRUPTED", "call_id=$callId reason=$reason");

        if ($record !== null) {
            $record['chain_valid'] = false;
            $record['corruption_reason'] = $reason;
            $record['corruption_detected_at'] = gmdate('c');
        }

        // Enter degraded mode if too many corruptions
        // (configurable threshold, default: 10)
        $this->checkDegradedMode();
    }

    /**
     * Handle chain break
     * @param string $callId
     * @param string $expectedHash
     * @param string $actualHash
     * @param array|null $record
     * @return void
     */
    public function handleChainBreak(string $callId, string $expectedHash, string $actualHash, ?array &$record = null): void
    {
        $this->log("CHAIN_BREAK", "call_id=$callId expected=$expectedHash actual=$actualHash");

        if ($record !== null) {
            $record['chain_valid'] = false;
            $record['chain_break'] = [
                'expected_prev_hash' => $expectedHash,
                'actual_prev_hash' => $actualHash,
                'detected_at' => gmdate('c')
            ];
        }
    }

    /**
     * Log SRW event
     * @param string $level CORRUPTED|CHAIN_BREAK|ERROR|INFO
     * @param string $message
     * @return void
     */
    private function log(string $level, string $message): void
    {
        $line = sprintf("[%s] [%s] %s\n", gmdate('c'), $level, $message);
        file_put_contents($this->logPath, $line, FILE_APPEND);
    }

    /**
     * Check if should enter degraded mode
     * @return void
     */
    private function checkDegradedMode(): void
    {
        // Count recent corruptions (last 100 lines)
        if (!file_exists($this->logPath)) {
            return;
        }
        $lines = file($this->logPath);
        $recentCorruptions = 0;
        foreach (array_slice($lines, -100) as $line) {
            if (strpos($line, '[CORRUPTED]') !== false) {
                $recentCorruptions++;
            }
        }

        if ($recentCorruptions >= 10) {
            $this->degradedMode = true;
            $this->log('INFO', 'ENTERING DEGRADED MODE - too many corruptions');
        }
    }

    /**
     * Check if in degraded mode
     * @return bool
     */
    public function isDegraded(): bool
    {
        return $this->degradedMode;
    }
}
?>
