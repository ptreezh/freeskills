<style>
.upload-page {
    max-width: 1200px;
    margin: 0 auto;
    padding: 40px 20px;
}

.upload-hero {
    text-align: center;
    margin-bottom: 50px;
    padding: 40px 20px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 20px;
    color: white;
    box-shadow: 0 10px 40px rgba(102, 126, 234, 0.3);
}

.upload-hero h1 {
    font-size: 2.5em;
    margin: 0 0 15px 0;
    font-weight: 700;
}

.upload-hero p {
    font-size: 1.1em;
    margin: 0;
    opacity: 0.95;
}

.upload-grid {
    display: grid;
    grid-template-columns: 1fr 350px;
    gap: 30px;
    margin-bottom: 40px;
}

.upload-main {
    background: white;
    border-radius: 16px;
    padding: 40px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
}

.form-section {
    margin-bottom: 35px;
}

.form-section-title {
    font-size: 1.3em;
    font-weight: 600;
    margin: 0 0 20px 0;
    color: #2d3748;
    display: flex;
    align-items: center;
    gap: 10px;
}

.form-section-title .step-number {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.9em;
}

.form-group {
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    font-weight: 600;
    margin-bottom: 8px;
    color: #2d3748;
    font-size: 0.95em;
}

.form-group label .required {
    color: #e53e3e;
    margin-left: 4px;
}

.form-control {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid #e2e8f0;
    border-radius: 8px;
    font-size: 1em;
    transition: all 0.3s ease;
    font-family: inherit;
}

.form-control:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

textarea.form-control {
    resize: vertical;
    min-height: 120px;
}

.file-upload-area {
    border: 3px dashed #cbd5e0;
    border-radius: 12px;
    padding: 50px 30px;
    text-align: center;
    transition: all 0.3s ease;
    background: #f7fafc;
    cursor: pointer;
    position: relative;
}

.file-upload-area:hover,
.file-upload-area.drag-over {
    border-color: #667eea;
    background: #edf2f7;
}

.file-upload-area .upload-icon {
    font-size: 4em;
    margin-bottom: 15px;
    opacity: 0.5;
}

.file-upload-area .upload-text {
    font-size: 1.1em;
    font-weight: 600;
    color: #2d3748;
    margin-bottom: 8px;
}

.file-upload-area .upload-hint {
    font-size: 0.9em;
    color: #718096;
}

.file-upload-area.has-file {
    border-color: #48bb78;
    background: #f0fff4;
}

.file-input {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    cursor: pointer;
}

.file-info {
    display: none;
    background: white;
    padding: 20px;
    border-radius: 8px;
    margin-top: 15px;
    border: 2px solid #48bb78;
}

.file-info.active {
    display: block;
}

.file-info .file-name {
    font-weight: 600;
    color: #2d3748;
    margin-bottom: 5px;
}

.file-info .file-size {
    font-size: 0.9em;
    color: #718096;
}

.file-info .remove-file {
    margin-top: 10px;
    padding: 8px 16px;
    background: #fc8181;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 0.9em;
    transition: background 0.3s ease;
}

.file-info .remove-file:hover {
    background: #f56565;
}

.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
    padding-top: 30px;
    border-top: 2px solid #e2e8f0;
}

.btn {
    padding: 14px 28px;
    border: none;
    border-radius: 8px;
    font-size: 1em;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
}

.btn-primary:disabled {
    background: #cbd5e0;
    cursor: not-allowed;
    transform: none;
}

.btn-secondary {
    background: #e2e8f0;
    color: #4a5568;
}

.btn-secondary:hover {
    background: #cbd5e0;
}

.upload-sidebar {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.sidebar-card {
    background: white;
    border-radius: 16px;
    padding: 25px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
}

.sidebar-card h3 {
    font-size: 1.2em;
    font-weight: 600;
    margin: 0 0 20px 0;
    color: #2d3748;
    display: flex;
    align-items: center;
    gap: 10px;
}

.checklist {
    list-style: none;
    padding: 0;
    margin: 0;
}

.checklist li {
    padding: 12px 0;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    align-items: flex-start;
    gap: 12px;
}

.checklist li:last-child {
    border-bottom: none;
}

.checklist li .check-icon {
    color: #48bb78;
    flex-shrink: 0;
    margin-top: 2px;
}

.checklist li strong {
    display: block;
    color: #2d3748;
    margin-bottom: 4px;
}

.checklist li p {
    font-size: 0.9em;
    color: #718096;
    margin: 0;
    line-height: 1.5;
}

.code-example {
    background: #2d3748;
    color: #e2e8f0;
    padding: 20px;
    border-radius: 8px;
    font-family: 'Courier New', monospace;
    font-size: 0.85em;
    overflow-x: auto;
    line-height: 1.6;
}

.progress-container {
    display: none;
    margin: 30px 0;
}

.progress-container.active {
    display: block;
}

.progress-bar-wrapper {
    background: #e2e8f0;
    border-radius: 10px;
    height: 12px;
    overflow: hidden;
    margin-bottom: 12px;
}

.progress-bar {
    height: 100%;
    background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
    border-radius: 10px;
    transition: width 0.3s ease;
    position: relative;
    overflow: hidden;
}

.progress-bar::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    bottom: 0;
    right: 0;
    background: linear-gradient(
        90deg,
        transparent,
        rgba(255, 255, 255, 0.3),
        transparent
    );
    animation: shimmer 1.5s infinite;
}

@keyframes shimmer {
    0% {
        transform: translateX(-100%);
    }
    100% {
        transform: translateX(100%);
    }
}

.progress-text {
    text-align: center;
    font-size: 0.95em;
    color: #718096;
}

.result-container {
    display: none;
    margin: 30px 0;
    padding: 25px;
    border-radius: 12px;
}

.result-container.active {
    display: block;
}

.result-container.success {
    background: #f0fff4;
    border: 2px solid #48bb78;
}

.result-container.error {
    background: #fff5f5;
    border: 2px solid #fc8181;
}

.result-container h3 {
    margin: 0 0 15px 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.result-container.success h3 {
    color: #22543d;
}

.result-container.error h3 {
    color: #742a2a;
}

.result-container p {
    margin: 10px 0;
    color: #2d3748;
}

.result-container ul {
    margin: 15px 0;
    padding-left: 25px;
}

.result-container li {
    color: #2d3748;
    margin: 8px 0;
}

@media (max-width: 968px) {
    .upload-grid {
        grid-template-columns: 1fr;
    }

    .upload-sidebar {
        order: 2;
    }
}
</style>

<div class="upload-page">
    <!-- Hero Section -->
    <div class="upload-hero">
        <h1>🚀 上传您的 AI 技能</h1>
        <p>分享您的创意，帮助全球开发者社区成长</p>
    </div>

    <div class="upload-grid">
        <!-- Main Form -->
        <div class="upload-main">
            <form id="uploadForm" onsubmit="handleUpload(event)" enctype="multipart/form-data">

                <!-- Section 1: Basic Information -->
                <div class="form-section">
                    <h2 class="form-section-title">
                        <span class="step-number">1</span>
                        基本信息
                    </h2>

                    <div class="form-group">
                        <label for="skillName">
                            技能名称
                            <span class="required">*</span>
                        </label>
                        <input type="text"
                               id="skillName"
                               name="name"
                               class="form-control"
                               placeholder="例如：智能数据分析助手"
                               required
                               maxlength="100">
                    </div>

                    <div class="form-group">
                        <label for="skillDescription">
                            技能描述
                            <span class="required">*</span>
                        </label>
                        <textarea id="skillDescription"
                                  name="description"
                                  class="form-control"
                                  rows="5"
                                  placeholder="详细描述您的技能功能、使用场景和特点..."
                                  required
                                  maxlength="1000"></textarea>
                        <small style="color: #718096; font-size: 0.9em;">最多 1000 字符</small>
                    </div>

                    <div class="form-group">
                        <label for="skillVersion">
                            版本号
                        </label>
                        <input type="text"
                               id="skillVersion"
                               name="version"
                               class="form-control"
                               placeholder="1.0.0"
                               pattern="^\d+\.\d+\.\d+$"
                               title="版本格式: x.y.z (例如: 1.0.0)">
                        <small style="color: #718096; font-size: 0.9em;">格式: 主版本.次版本.修订版 (例如: 1.0.0)</small>
                    </div>
                </div>

                <!-- Section 2: Classification -->
                <div class="form-section">
                    <h2 class="form-section-title">
                        <span class="step-number">2</span>
                        分类标签
                    </h2>

                    <div class="form-group">
                        <label for="skillCategories">
                            分类
                        </label>
                        <input type="text"
                               id="skillCategories"
                               name="categories"
                               class="form-control"
                               placeholder="AI, 数据科学, 自动化">
                        <small style="color: #718096; font-size: 0.9em;">用逗号分隔多个分类</small>
                    </div>

                    <div class="form-group">
                        <label for="skillTags">
                            标签
                        </label>
                        <input type="text"
                               id="skillTags"
                               name="tags"
                               class="form-control"
                               placeholder="machine-learning, python, automation">
                        <small style="color: #718096; font-size: 0.9em;">用逗号分隔多个标签，便于用户搜索发现</small>
                    </div>
                </div>

                <!-- Section 3: File Upload -->
                <div class="form-section">
                    <h2 class="form-section-title">
                        <span class="step-number">3</span>
                        上传文件
                    </h2>

                    <div class="file-upload-area" id="dropZone">
                        <input type="file"
                               id="skillFile"
                               name="file"
                               class="file-input"
                               accept=".zip"
                               required>
                        <div class="upload-icon">📁</div>
                        <div class="upload-text">拖拽文件到这里或点击上传</div>
                        <div class="upload-hint">支持 .zip 格式，最大 50MB</div>
                    </div>

                    <div class="file-info" id="fileInfo">
                        <div class="file-name" id="fileName"></div>
                        <div class="file-size" id="fileSize"></div>
                        <button type="button" class="remove-file" onclick="removeFile()">移除文件</button>
                    </div>
                </div>

                <!-- Progress -->
                <div class="progress-container" id="progressContainer">
                    <div class="progress-bar-wrapper">
                        <div class="progress-bar" id="progressBar"></div>
                    </div>
                    <div class="progress-text" id="progressText">正在上传... 0%</div>
                </div>

                <!-- Result -->
                <div class="result-container" id="resultContainer"></div>

                <!-- Actions -->
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <span>📤</span>
                        <span>开始上传</span>
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="resetForm()">
                        <span>🔄</span>
                        <span>重置表单</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Sidebar -->
        <aside class="upload-sidebar">
            <!-- Guidelines Card -->
            <div class="sidebar-card">
                <h3>📋 上传要求</h3>
                <ul class="checklist">
                    <li>
                        <span class="check-icon">✓</span>
                        <div>
                            <strong>文件格式</strong>
                            <p>仅支持 .zip 压缩包格式</p>
                        </div>
                    </li>
                    <li>
                        <span class="check-icon">✓</span>
                        <div>
                            <strong>文件大小</strong>
                            <p>最大 50MB</p>
                        </div>
                    </li>
                    <li>
                        <span class="check-icon">✓</span>
                        <div>
                            <strong>必需文件</strong>
                            <p>README.md 文档<br>config.json 配置文件<br>主程序文件</p>
                        </div>
                    </li>
                    <li>
                        <span class="check-icon">✓</span>
                        <div>
                            <strong>安全扫描</strong>
                            <p>所有上传将自动进行安全扫描</p>
                        </div>
                    </li>
                    <li>
                        <span class="check-icon">✓</span>
                        <div>
                            <strong>代码规范</strong>
                            <p>需符合 agentskills.io 标准</p>
                        </div>
                    </li>
                </ul>
            </div>

            <!-- Config Example Card -->
            <div class="sidebar-card">
                <h3>💻 config.json 示例</h3>
                <div class="code-example">{
  "name": "My Skill",
  "version": "1.0.0",
  "description": "技能描述",
  "author": "作者名",
  "license": "MIT",
  "dependencies": [],
  "entry_point": "main.py"
}</div>
            </div>
        </aside>
    </div>
</div>

<script>
// File upload handling
const dropZone = document.getElementById('dropZone');
const fileInput = document.getElementById('skillFile');
const fileInfo = document.getElementById('fileInfo');
const fileName = document.getElementById('fileName');
const fileSize = document.getElementById('fileSize');

// Drag and drop handlers
dropZone.addEventListener('dragover', (e) => {
    e.preventDefault();
    dropZone.classList.add('drag-over');
});

dropZone.addEventListener('dragleave', (e) => {
    e.preventDefault();
    dropZone.classList.remove('drag-over');
});

dropZone.addEventListener('drop', (e) => {
    e.preventDefault();
    dropZone.classList.remove('drag-over');

    const files = e.dataTransfer.files;
    if (files.length > 0) {
        handleFileSelect(files[0]);
    }
});

// File input change handler
fileInput.addEventListener('change', (e) => {
    if (e.target.files.length > 0) {
        handleFileSelect(e.target.files[0]);
    }
});

// Handle file selection
function handleFileSelect(file) {
    // Validate file type
    if (!file.name.endsWith('.zip')) {
        showError('请上传 .zip 格式的文件');
        return;
    }

    // Validate file size (50MB = 50 * 1024 * 1024 bytes)
    const maxSize = 50 * 1024 * 1024;
    if (file.size > maxSize) {
        showError('文件大小不能超过 50MB');
        return;
    }

    // Display file info
    fileName.textContent = file.name;
    fileSize.textContent = formatFileSize(file.size);

    dropZone.classList.add('has-file');
    fileInfo.classList.add('active');

    hideError();
}

// Format file size
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
}

// Remove file
function removeFile() {
    fileInput.value = '';
    dropZone.classList.remove('has-file');
    fileInfo.classList.remove('active');
}

// Show error
function showError(message) {
    const resultContainer = document.getElementById('resultContainer');
    resultContainer.className = 'result-container error active';
    resultContainer.innerHTML = `
        <h3>⚠️ 错误</h3>
        <p>${message}</p>
    `;
}

// Hide error
function hideError() {
    const resultContainer = document.getElementById('resultContainer');
    resultContainer.classList.remove('active');
}

// Reset form
function resetForm() {
    document.getElementById('uploadForm').reset();
    removeFile();
    hideError();

    const progressContainer = document.getElementById('progressContainer');
    progressContainer.classList.remove('active');

    const resultContainer = document.getElementById('resultContainer');
    resultContainer.classList.remove('active');
}

// Handle upload
function handleUpload(event) {
    event.preventDefault();

    const form = event.target;
    const formData = new FormData(form);
    const progressContainer = document.getElementById('progressContainer');
    const progressBar = document.getElementById('progressBar');
    const progressText = document.getElementById('progressText');
    const resultContainer = document.getElementById('resultContainer');
    const submitBtn = document.getElementById('submitBtn');

    // Validate file is selected
    if (!fileInput.files || fileInput.files.length === 0) {
        showError('请选择要上传的文件');
        return;
    }

    // Disable submit button
    submitBtn.disabled = true;

    // Show progress
    progressContainer.classList.add('active');
    resultContainer.classList.remove('active');

    // Create XMLHttpRequest for progress tracking
    const xhr = new XMLHttpRequest();

    // Track upload progress
    xhr.upload.addEventListener('progress', (e) => {
        if (e.lengthComputable) {
            const percentComplete = Math.round((e.loaded / e.total) * 100);
            progressBar.style.width = percentComplete + '%';
            progressText.textContent = `正在上传... ${percentComplete}%`;
        }
    });

    // Handle completion
    xhr.addEventListener('load', () => {
        submitBtn.disabled = false;

        if (xhr.status === 200) {
            try {
                const data = JSON.parse(xhr.responseText);

                progressBar.style.width = '100%';
                progressText.textContent = '上传完成！';

                setTimeout(() => {
                    progressContainer.classList.remove('active');

                    if (data.success) {
                        resultContainer.className = 'result-container success active';
                        resultContainer.innerHTML = `
                            <h3>✅ 上传成功</h3>
                            <p><strong>技能ID:</strong> ${data.skill_id}</p>
                            <p>您的技能已成功上传，正在等待审核。</p>
                            <p>您可以在 <a href="/browse.php">浏览技能</a> 页面查看所有技能。</p>
                        `;
                    } else {
                        resultContainer.className = 'result-container error active';
                        resultContainer.innerHTML = `
                            <h3>❌ 上传失败</h3>
                            <p>${data.message}</p>
                            ${data.issues ? '<ul>' + data.issues.map(i => `<li>${i}</li>`).join('') + '</ul>' : ''}
                        `;
                    }
                }, 500);
            } catch (e) {
                showError('服务器响应格式错误');
            }
        } else {
            showError('上传失败，请稍后重试');
        }
    });

    // Handle error
    xhr.addEventListener('error', () => {
        submitBtn.disabled = false;
        progressContainer.classList.remove('active');
        showError('网络错误，请检查您的网络连接');
    });

    // Send request
    xhr.open('POST', '<?php echo url('api/upload.php'); ?>');
    xhr.send(formData);
}
</script>
