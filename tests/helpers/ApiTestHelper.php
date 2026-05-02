<?php
declare(strict_types=1);

namespace Tests\Helpers;

/**
 * API 测试辅助类
 * 
 * 提供 API 集成测试的通用辅助方法
 */
class ApiTestHelper
{
    protected string $baseUrl = 'http://localhost:8090/api';
    protected array $cookies = [];
    protected array $headers = [];
    
    /**
     * 设置基础 URL
     */
    public function setBaseUrl(string $url): void
    {
        $this->baseUrl = $url;
    }
    
    /**
     * 设置认证 Cookie
     */
    public function setAuthCookie(string $name, string $value): void
    {
        $this->cookies[$name] = $value;
    }
    
    /**
     * 设置请求头
     */
    public function setHeader(string $name, string $value): void
    {
        $this->headers[$name] = $value;
    }
    
    /**
     * 发送 GET 请求
     */
    public function get(string $endpoint, array $params = []): ApiResponse
    {
        if (!empty($params)) {
            $endpoint .= '?' . http_build_query($params);
        }
        
        return $this->request('GET', $endpoint);
    }
    
    /**
     * 发送 POST 请求
     */
    public function post(string $endpoint, array $data = []): ApiResponse
    {
        return $this->request('POST', $endpoint, $data);
    }
    
    /**
     * 发送 PUT 请求
     */
    public function put(string $endpoint, array $data = []): ApiResponse
    {
        return $this->request('PUT', $endpoint, $data);
    }
    
    /**
     * 发送 DELETE 请求
     */
    public function delete(string $endpoint, array $data = []): ApiResponse
    {
        return $this->request('DELETE', $endpoint, $data);
    }
    
    /**
     * 发送 HTTP 请求
     */
    protected function request(string $method, string $endpoint, array $data = []): ApiResponse
    {
        $url = $this->baseUrl . '/' . ltrim($endpoint, '/');
        
        $ch = curl_init($url);
        
        // 设置基本选项
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        
        // 设置请求头
        $headers = array_merge([
            'Content-Type: application/json',
            'Accept: application/json',
        ], $this->headers);
        
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        
        // 设置 Cookie
        if (!empty($this->cookies)) {
            $cookieStrings = [];
            foreach ($this->cookies as $name => $value) {
                $cookieStrings[] = "$name=$value";
            }
            curl_setopt($ch, CURLOPT_COOKIE, implode('; ', $cookieStrings));
        }
        
        // 设置请求体
        if (!empty($data)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        // 执行请求
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        // 处理响应
        $body = json_decode($response, true);
        
        return new ApiResponse($httpCode, $body, $error);
    }
    
    /**
     * 清除认证信息
     */
    public function clearAuth(): void
    {
        $this->cookies = [];
    }
    
    /**
     * 重置所有设置
     */
    public function reset(): void
    {
        $this->cookies = [];
        $this->headers = [];
    }
}

/**
 * API 响应对象
 */
class ApiResponse
{
    public int $status;
    public ?array $body;
    public ?string $error;
    
    public function __construct(int $status, ?array $body, ?string $error)
    {
        $this->status = $status;
        $this->body = $body;
        $this->error = $error;
    }
    
    /**
     * 检查是否成功
     */
    public function isSuccess(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }
    
    /**
     * 检查是否失败
     */
    public function isFailure(): bool
    {
        return !$this->isSuccess();
    }
    
    /**
     * 检查状态码
     */
    public function hasStatus(int $expectedStatus): bool
    {
        return $this->status === $expectedStatus;
    }
    
    /**
     * 获取响应数据中的特定字段
     */
    public function getData(string $key, $default = null)
    {
        return $this->body[$key] ?? $default;
    }
    
    /**
     * 检查是否包含特定字段
     */
    public function hasData(string $key): bool
    {
        return isset($this->body[$key]);
    }
}
