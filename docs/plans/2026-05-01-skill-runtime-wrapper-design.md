# Skill Runtime Wrapper (SRW) - 技能调用信用链核验系统

**版本：** 1.0  
**日期：** 2026-05-01  
**状态：** 设计完成，待实现  

## 核心理念

> 让技能像底层二极管、三极管电路一样，最终实现技能的集成电路与复合集成，确保每个技能的调用是可信的、有责任的、可追溯的。

**设计隐喻：**
- **技能 = 电路元件**（二极管、三极管、IC）
- **技能调用链 = 电路信号流**
- **SRW = 探针/示波器**（不修改电路，但测量信号、记录波形、验证完整性）
- **调用树 = 电路原理图**（有向无环图，显示信号流向）

---

## 1. 架构概览

### 1.1 Skill Runtime Wrapper (SRW)

SRW 是一个透明的拦截层，位于 Agent 和 Skill 之间。所有技能调用（`Skill` tool 或 `task` tool）都经过 SRW，自动注入：

1. **调用上下文记录** — 每次技能调用生成唯一 `call_id`，记录时间戳、调用者（agent/skill）、参数、上游调用链
2. **输出签名** — 技能输出时自动附加 `signature` 块（包含 call_id、输入哈希、输出哈希、时间戳）
3. **调用树构建** — 维护父子关系（skill A → skill B → skill C），形成有向无环图
4. **存储机制** — 调用记录存入 `.planning/skill-runtime/calls/{call_id}.json`

### 1.2 透明性原则

- **不修改现有68个技能文件**（保持兼容）
- **通过平台配置注入 SRW 逻辑**（如 opencode 的 `opencode.json`）
- **技能无感知**：它们不知道自己被记录了

### 1.3 类比

像电路中的"探针"——不修改电路本身，但在关键节点测量信号、记录波形、验证完整性。

---

## 2. 调用记录与签名机制

### 2.1 哈希链设计

每个调用记录包含上一个记录的哈希，形成链式结构（类似区块链简化版）：

```json
{
  "call_id": "uuid-v4",
  "prev_hash": "前一个调用的哈希",  
  "input_hash": "输入参数的哈希",
  "output_hash": "输出的哈希",
  "timestamp": "ISO8601",
  "signature": "SHA256(call_id + prev_hash + input_hash + output_hash + timestamp)"
}
```

**可信保证：**
- 任何篡改都会破坏链完整性
- 轻量、可验证、无需外部依赖
- 每个 `.planning/skill-runtime/calls/{call_id}.json` 包含完整上下文

### 2.2 创世调用

- 哈希链根：`prev_hash: "genesis-<platform>-<date>"`
- 每个新调用引用上一个调用的哈希
- 验证：从创世遍历到目标，任何篡改都会破坏链

---

## 3. 回放与反思机制

### 3.1 回放引擎（skill-replayer）

- 读取 `.planning/skill-runtime/calls/{call_id}.json`
- 验证哈希链完整性（从创世调用到目标调用）
- 重新执行技能，比对实际输出与记录输出的哈希值
- 输出差异报告：`✓ 匹配` 或 `✗ 不匹配 (原因)`

### 3.2 反思触发器（skill-reflector）

技能可声明 `@reflect` 标记：
- 执行后自动触发 `skill-reflector` 子Agent
- 读取调用树中该技能的所有历史调用
- 分析：输出一致性、参数变化、性能趋势
- 生成 `.planning/skill-runtime/reflections/{skill_name}.md`

### 3.3 可信保证

- 回放必须验证整条哈希链（若链断裂 → 标记为"不可信"）
- 反思报告附带"证据指纹"（引用的 call_id + 哈希）

**类比：** 像电路的"示波器"——可以回放任何节点的信号波形，对比历史波形找异常。

---

## 4. 跨平台通用性架构

### 4.1 平台适配器层

为每个 agent 平台写轻量适配器（OpenCode adapter、Claude Code adapter、Cursor adapter、Windsurf adapter）：

- 适配器很薄：只需理解该平台的 `Skill` tool 调用格式，转换为统一 JSON 格式
- 新增平台只需加适配器（约 200-300 行代码）
- OpenCode 适配器已可基于现有 `opencode.json` 配置实现

**支持的平台：**
- ✅ OpenCode（已验证）
- ✅ Claude Code
- ✅ Cursor
- ✅ Windsurf
- 🔄 Codex、Gemini、Copilot（待实现）

### 4.2 统一调用记录格式

所有平台适配器输出相同格式：

```json
{
  "schema_version": "1.0",
  "call_id": "uuid-v4",
  "timestamp": "2026-05-01T08:30:00Z",
  "platform": "opencode|claude-code|cursor|windsurf",
  "caller": {
    "agent_id": "main|subagent-xxx",
    "skill_chain": ["gsd-map-codebase", "gsd-codebase-mapper"]
  },
  "skill": {
    "name": "gsd-codebase-mapper",
    "path": "/path/to/SKILL.md",
    "version_hash": "sha256 of SKILL.md content"
  },
  "input": {
    "hash": "sha256 of input JSON",
    "compressed": "base64 gzip of input"
  },
  "output": {
    "hash": "sha256 of output",
    "signature": "SHA256(call_id + prev_hash + input_hash + output + timestamp)"
  },
  "prev_hash": "hash of previous call in chain",
  "chain_valid": true,
  "extensions": {
    "custom_field_1": "未来添加的数据",
    "_comment": "扩展字段放在 extensions 对象内，不污染核心结构"
  },
  "validation_rules": ["hash-chain", "future-rule-2027"]
}
```

---

## 5. 可扩展性与健壮性

### 5.1 版本化 Schema

- `schema_version: "1.0"` 字段已内置，解析时按版本分支处理逻辑
- 未来升级：写迁移脚本 `.planning/skill-runtime/migrations/v1_to_v2.js`
- 旧记录保持可读，新记录用新格式，解析器自动识别

### 5.2 健壮性机制

- **降级策略**：哈希链断裂 → 标记 `chain_valid: false`，仍保留记录供分析
- **数据损坏恢复**：每小时快照到 `.planning/skill-runtime/snapshots/`
- **存储管理**：超过 10000 条记录自动归档（压缩 + 索引），支持按需查询

### 5.3 插件验证器

未来可添加 `extensions.validators` 数组，动态加载新验证规则（如"输出长度检查"、"敏感词过滤"），不修改核心代码。

---

## 6. 实现计划

### Phase 1：核心 Runtime（2周）

```
skill-runtime/
├── src/
│   ├── core/
│   │   ├── hash-chain.js      # 哈希链生成与验证
│   │   ├── call-recorder.js   # 调用记录与存储
│   │   └── signature.js       # 输出签名与验证
│   ├── adapters/
│   │   ├── opencode.js      # OpenCode 适配器（读 opencode.json）
│   │   ├── claude-code.js   # Claude Code 适配器
│   │   ├── cursor.js        # Cursor 适配器
│   │   └── base-adapter.js  # 适配器抽象类
│   └── utils/
│       ├── storage.js        # .planning/skill-runtime/ 读写
│       └── validator.js       # 记录完整性检查
├── schemas/
│   └── call-record-v1.json # JSON Schema 定义
└── package.json
```

### Phase 2：回放与反思（1周）

- `skill-replayer.js` — 读取调用记录，重新执行技能，比对哈希
- `skill-reflector.js` — 分析调用树，生成反思报告
- 集成到 GSD：`/gsd-verify-skill` 新命令

### Phase 3：集成与扩展（1周）

- 修改 opencode 配置注入 SRW（透明拦截）
- 添加更多平台适配器（Cursor、Windsurf）
- 可视化调试工具：`skill-tree-viz` 生成调用树图表

---

## 7. 验证策略

### 7.1 单元测试

- 每个哈希链操作、签名验证
- 适配器格式转换正确性
- 存储读写可靠性

### 7.2 集成测试

- 模拟完整技能调用 → 记录 → 回放 → 比对流程
- 跨平台适配器兼容性测试
- 哈希链断裂恢复测试

### 7.3 压力测试

- 10000+ 调用记录的哈希链性能
- 并发调用场景（多个子Agent同时调用技能）
- 存储归档与快照恢复测试

---

## 8. 成功标准

- [ ] **可追溯性** — 知道哪个技能调用了哪个子技能，形成调用树
- [ ] **输出可信度** — 每个技能输出带"数字签名"，下游技能可验证上游输出的完整性
- [ ] **回放与反思** — 记录完整调用上下文（输入/输出/状态），支持重新执行和结果比对
- [ ] **层次编排** — 技能可像电路一样"堆叠"，复合技能由底层基础技能组成
- [ ] **跨平台支持** — 至少支持 OpenCode、Claude Code、Cursor、Windsurf
- [ ] **密码学保证** — 哈希链 + SHA256 签名，防止篡改
- [ ] **透明性** — 不修改现有68个技能文件，对技能调用透明

---

## 9. 附录：与现有系统集成

### 9.1 与 GSD 集成

- 在 `gsd-execute-phase` 中自动记录每个计划的执行
- 在 `gsd-verify-work` 中增加回放验证步骤
- 新增 `/gsd-verify-skill` 命令：验证技能调用链的完整性

### 9.2 与 GBrain 集成

- 技能调用记录可同步到 GBrain（作为知识图谱的边）
- 调用树 → 知识图谱：技能节点 + 调用关系边
- 反思报告 → 自动生成 GBrain 页面

### 9.3 与 oh-my-opencode 集成

- 在 `opencode.json` 中配置 SRW 插件：
  ```json
  {
    "plugins": ["skill-runtime-wrapper"],
    "skill-runtime": {
      "enabled": true,
      "record_path": ".planning/skill-runtime/calls/",
      "hash_chain": true,
      "replay": true
    }
  }
  ```

---

**设计完成日期：** 2026-05-01  
**下一步：** 设置实现环境 → 创建 isolated workspace → 编写详细实现计划
