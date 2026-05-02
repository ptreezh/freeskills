<?php
/**
 * Error Page Template
 * Displays user-friendly error messages with recovery suggestions
 *
 * Variables:
 * @var array $error Formatted error from ErrorHandler
 * @var bool $isAdmin Whether user is admin (shows technical details)
 */

$severityClass = match($error['severity'] ?? 'ERROR') {
    'INFO' => 'info',
    'WARNING' => 'warning',
    'ERROR' => 'error',
    'CRITICAL' => 'error',
    default => 'error'
};

$severityIcon = match($error['severity'] ?? 'ERROR') {
    'INFO' => 'ℹ️',
    'WARNING' => '⚠️',
    'ERROR' => '❌',
    'CRITICAL' => '🔥',
    default => '❌'
};
?>

<div class="error-page">
    <div class="error-container">
        <!-- Error Alert Box -->
        <div class="error-alert <?php echo htmlspecialchars($severityClass); ?>">
            <div class="error-icon"><?php echo $severityIcon; ?></div>
            <div class="error-content">
                <h2 class="error-title"><?php echo htmlspecialchars($error['title'] ?? t('error.generic.title')); ?></h2>
                <p class="error-message"><?php echo htmlspecialchars($error['message'] ?? t('error.generic.message')); ?></p>

                <?php if (!empty($error['code'])): ?>
                <p class="error-code">
                    <small><?php echo t('error.code'); ?>: <code><?php echo htmlspecialchars($error['code']); ?></code></small>
                </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Suggestion Box -->
        <?php if (!empty($error['suggestion']) && $error['suggestion'] !== "error.{$error['code']}.suggestion"): ?>
        <div class="error-suggestion">
            <h3><?php echo t('error.what_to_do'); ?></h3>
            <p><?php echo htmlspecialchars($error['suggestion']); ?></p>
        </div>
        <?php endif; ?>

        <!-- Action Buttons -->
        <div class="error-actions">
            <?php if ($error['can_retry'] ?? false): ?>
            <a href="<?php echo htmlspecialchars($_SERVER['REQUEST_URI'] ?? '/'); ?>" class="btn btn-primary">
                <?php echo t('error.retry'); ?>
            </a>
            <?php endif; ?>

            <a href="<?php echo url('index.php'); ?>" class="btn btn-secondary">
                <?php echo t('error.go_home'); ?>
            </a>

            <a href="javascript:history.back()" class="btn btn-secondary">
                <?php echo t('error.go_back'); ?>
            </a>
        </div>

        <!-- Technical Details (Admin Only) -->
        <?php if ($isAdmin ?? false && !empty($error['technical_details'])): ?>
        <details class="error-technical">
            <summary><?php echo t('error.technical_details'); ?></summary>
            <div class="technical-content">
                <table>
                    <?php if (!empty($error['technical_details']['file'])): ?>
                    <tr>
                        <th><?php echo t('error.file'); ?></th>
                        <td><code><?php echo htmlspecialchars($error['technical_details']['file']); ?></code></td>
                    </tr>
                    <?php endif; ?>

                    <?php if (!empty($error['technical_details']['line'])): ?>
                    <tr>
                        <th><?php echo t('error.line'); ?></th>
                        <td><code><?php echo htmlspecialchars($error['technical_details']['line']); ?></code></td>
                    </tr>
                    <?php endif; ?>

                    <?php if (!empty($error['technical_details']['trace'])): ?>
                    <tr>
                        <th><?php echo t('error.stack_trace'); ?></th>
                        <td><pre class="stack-trace"><?php echo htmlspecialchars($error['technical_details']['trace']); ?></pre></td>
                    </tr>
                    <?php endif; ?>

                    <?php if (!empty($error['type'])): ?>
                    <tr>
                        <th><?php echo t('error.type'); ?></th>
                        <td><code><?php echo htmlspecialchars($error['type']); ?></code></td>
                    </tr>
                    <?php endif; ?>

                    <?php if (!empty($error['context'])): ?>
                    <tr>
                        <th><?php echo t('error.context'); ?></th>
                        <td><pre class="context-data"><?php echo htmlspecialchars(json_encode($error['context'], JSON_PRETTY_PRINT)); ?></pre></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
        </details>
        <?php endif; ?>

        <!-- Help Section -->
        <div class="error-help">
            <p><?php echo t('error.need_help'); ?></p>
            <ul>
                <li><?php echo t('error.check_status'); ?>: <a href="https://status.github.com/" target="_blank">GitHub Status</a></li>
                <li><?php echo t('error.contact_support'); ?>: <a href="mailto:support@freeagentskills.com">support@freeagentskills.com</a></li>
            </ul>
        </div>
    </div>
</div>

<style>
.error-page {
    max-width: 800px;
    margin: 40px auto;
    padding: 20px;
}

.error-container {
    background: white;
    border-radius: 10px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    overflow: hidden;
}

.error-alert {
    display: flex;
    align-items: flex-start;
    gap: 20px;
    padding: 30px;
    border-left: 5px solid;
}

.error-alert.info {
    background-color: #d1ecf1;
    color: #0c5460;
    border-left-color: #17a2b8;
}

.error-alert.warning {
    background-color: #fff3cd;
    color: #856404;
    border-left-color: #ffc107;
}

.error-alert.error {
    background-color: #f8d7da;
    color: #721c24;
    border-left-color: #dc3545;
}

.error-icon {
    font-size: 48px;
    line-height: 1;
    flex-shrink: 0;
}

.error-content {
    flex: 1;
}

.error-title {
    margin: 0 0 10px 0;
    font-size: 24px;
    font-weight: 600;
}

.error-message {
    margin: 0 0 10px 0;
    font-size: 16px;
    line-height: 1.5;
}

.error-code {
    margin: 10px 0 0 0;
    opacity: 0.8;
}

.error-code code {
    background: rgba(0, 0, 0, 0.1);
    padding: 2px 6px;
    border-radius: 3px;
    font-size: 14px;
}

.error-suggestion {
    padding: 20px 30px;
    background-color: #f8f9fa;
    border-top: 1px solid #dee2e6;
    border-bottom: 1px solid #dee2e6;
}

.error-suggestion h3 {
    margin: 0 0 10px 0;
    font-size: 18px;
    color: #495057;
}

.error-suggestion p {
    margin: 0;
    color: #6c757d;
}

.error-actions {
    padding: 20px 30px;
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    background-color: #ffffff;
}

.btn {
    display: inline-block;
    padding: 10px 20px;
    border-radius: 5px;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.2s;
    border: 2px solid transparent;
    cursor: pointer;
}

.btn-primary {
    background-color: #007bff;
    color: white;
    border-color: #007bff;
}

.btn-primary:hover {
    background-color: #0056b3;
    border-color: #0056b3;
}

.btn-secondary {
    background-color: white;
    color: #007bff;
    border-color: #007bff;
}

.btn-secondary:hover {
    background-color: #007bff;
    color: white;
}

.error-technical {
    padding: 0 30px;
    margin: 20px 0;
}

.error-technical summary {
    cursor: pointer;
    padding: 10px;
    background: #f8f9fa;
    border-radius: 5px;
    font-weight: 500;
    user-select: none;
}

.error-technical summary:hover {
    background: #e9ecef;
}

.technical-content {
    margin-top: 10px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 5px;
    overflow-x: auto;
}

.technical-content table {
    width: 100%;
    border-collapse: collapse;
}

.technical-content th,
.technical-content td {
    padding: 8px;
    text-align: left;
    border-bottom: 1px solid #dee2e6;
}

.technical-content th {
    width: 150px;
    font-weight: 600;
    color: #495057;
}

.technical-content code {
    background: white;
    padding: 2px 6px;
    border-radius: 3px;
    font-size: 13px;
}

.stack-trace,
.context-data {
    background: white;
    padding: 10px;
    border-radius: 3px;
    font-size: 12px;
    line-height: 1.4;
    overflow-x: auto;
    margin: 0;
}

.error-help {
    padding: 20px 30px;
    background-color: #f8f9fa;
    border-top: 1px solid #dee2e6;
}

.error-help p {
    margin: 0 0 10px 0;
    color: #6c757d;
}

.error-help ul {
    margin: 0;
    padding-left: 20px;
    color: #6c757d;
}

.error-help li {
    margin-bottom: 5px;
}

.error-help a {
    color: #007bff;
    text-decoration: none;
}

.error-help a:hover {
    text-decoration: underline;
}

@media (max-width: 768px) {
    .error-page {
        margin: 20px;
        padding: 10px;
    }

    .error-alert {
        flex-direction: column;
        gap: 15px;
        padding: 20px;
    }

    .error-icon {
        font-size: 36px;
    }

    .error-actions {
        flex-direction: column;
    }

    .btn {
        width: 100%;
        text-align: center;
    }
}
</style>
