<?php

class Request {
    private $method;
    private $path;
    private $query;
    private $params;
    private $headers;
    private $body;
    private $files;
    private $ip;
    private $userAgent;
    private $isAjax;
    private $isJson;
    
    public function __construct() {
        $this->method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $this->path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
        $this->query = $this->parseQueryString();
        $this->params = $this->parseRequestBody();
        $this->headers = $this->getServerHeaders();
        $this->body = file_get_contents('php://input');
        $this->files = $_FILES;
        $this->ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $this->userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $this->isAjax = $this->isAjaxRequest();
        $this->isJson = $this->isJsonRequest();
    }
    
    public function getMethod() {
        return $this->method;
    }
    
    public function getPath() {
        return $this->path;
    }
    
    public function setPath($path) {
        $this->path = $path;
        return $this;
    }
    
    public function getQuery($key = null, $default = null) {
        if ($key === null) {
            return $this->query;
        }
        return $this->query[$key] ?? $default;
    }
    
    public function getParam($key = null, $default = null) {
        if ($key === null) {
            return array_merge($this->query, $this->params);
        }
        return $this->params[$key] ?? $this->query[$key] ?? $default;
    }
    
    public function getAllParams() {
        return array_merge($this->query, $this->params);
    }
    
    public function getHeader($key, $default = null) {
        return $this->headers[$key] ?? $default;
    }
    
    public function getHeaders() {
        return $this->headers;
    }
    
    public function getBody() {
        return $this->body;
    }
    
    public function getJson() {
        if ($this->isJson) {
            $data = json_decode($this->body, true);
            
            if (json_last_error() === JSON_ERROR_NONE) {
                return $data;
            }
        }
        return null;
    }
    
    public function getFile($key = null, $default = null) {
        if ($key === null) {
            return $this->files;
        }
        return $this->files[$key] ?? $default;
    }
    
    public function getIp() {
        return $this->ip;
    }
    
    public function getUserAgent() {
        return $this->userAgent;
    }
    
    public function isPost() {
        return $this->method === 'POST';
    }
    
    public function isGet() {
        return $this->method === 'GET';
    }
    
    public function isPut() {
        return $this->method === 'PUT';
    }
    
    public function isDelete() {
        return $this->method === 'DELETE';
    }
    
    public function isPatch() {
        return $this->method === 'PATCH';
    }
    
    public function isOptions() {
        return $this->method === 'OPTIONS';
    }
    
    public function isSecure() {
        return (
            isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ||
            isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https' ||
            isset($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on'
        );
    }
    
    public function getProtocol() {
        return $this->isSecure() ? 'https' : 'http';
    }
    
    public function getHost() {
        return $_SERVER['HTTP_HOST'] ?? 'localhost';
    }
    
    public function getBaseUrl() {
        $protocol = $this->getProtocol();
        $host = $this->getHost();
        
        return $protocol . '://' . $host;
    }
    
    public function getFullUrl() {
        return $this->getBaseUrl() . $this->path;
    }
    
    public function getSegment($index, $default = '') {
        $segments = $this->getSegments();
        return $segments[$index] ?? $default;
    }
    
    public function getSegments() {
        $path = trim($this->path, '/');
        if (empty($path)) {
            return [];
        }
        
        return explode('/', $path);
    }
    
    public function validate($rules) {
        $errors = [];
        
        foreach ($rules as $field => $fieldRules) {
            $value = $this->getParam($field);
            $fieldErrors = [];
            
            foreach ($fieldRules as $rule => $ruleValue) {
                switch ($rule) {
                    case 'required':
                        if ($value === null || $value === '') {
                            $fieldErrors[] = VALIDATION_REQUIRED;
                        }
                        break;
                        
                    case 'email':
                        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $fieldErrors[] = VALIDATION_EMAIL;
                        }
                        break;
                        
                    case 'numeric':
                        if (!is_numeric($value)) {
                            $fieldErrors[] = VALIDATION_NUMERIC;
                        }
                        break;
                        
                    case 'integer':
                        if (!is_numeric($value) || (int)$value != $value) {
                            $fieldErrors[] = VALIDATION_INTEGER;
                        }
                        break;
                        
                    case 'min':
                        if (strlen($value) < $ruleValue) {
                            $fieldErrors[] = "Must be at least $ruleValue characters long";
                        }
                        break;
                        
                    case 'max':
                        if (strlen($value) > $ruleValue) {
                            $fieldErrors[] = "Cannot exceed $ruleValue characters";
                        }
                        break;
                        
                    case 'positive':
                        if ($value <= 0) {
                            $fieldErrors[] = VALIDATION_POSITIVE;
                        }
                        break;
                        
                    case 'regex':
                        if (!preg_match($ruleValue, $value)) {
                            $fieldErrors[] = 'Invalid format';
                        }
                        break;
                }
            }
            
            if (!empty($fieldErrors)) {
                $errors[$field] = $fieldErrors;
            }
        }
        
        return $errors;
    }
    
    private function parseQueryString() {
        $query = [];
        
        if (isset($_SERVER['QUERY_STRING'])) {
            parse_str($_SERVER['QUERY_STRING'], $query);
        }
        
        return array_filter($query, 'strlen');
    }
    
    private function parseRequestBody() {
        $params = [];
        
        if ($this->method === 'POST') {
            $contentType = $this->getContentType();
            
            if (strpos($contentType, 'application/json') !== false) {
                $jsonData = $this->getJson();
                if ($jsonData !== null) {
                    $params = $jsonData;
                }
            } else {
                $params = $_POST;
            }
        }
        
        return $params;
    }
    
    private function getServerHeaders() {
        $headers = [];
        
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
        } else {
            foreach ($_SERVER as $name => $value) {
                if (strpos($name, 'HTTP_') === 0) {
                    $headerName = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))));
                    $headers[$headerName] = $value;
                } elseif (in_array($name, ['CONTENT_TYPE', 'CONTENT_LENGTH'])) {
                    $headerName = str_replace('_', '-', $name);
                    $headers[$headerName] = $value;
                }
            }
        }
        
        return $headers;
    }
    
    private function getContentType() {
        return $this->headers['Content-Type'] ?? '';
    }
    
    private function isAjaxRequest() {
        return (
            !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
        ) || (
            !empty($this->getHeader('HTTP_AJAX')) ||
            !empty($this->getHeader('X-Requested-With'))
        );
    }
    
    private function isJsonRequest() {
        $contentType = $this->getContentType();
        return strpos($contentType, 'application/json') !== false;
    }
    
    public function getReferrer() {
        return $this->getHeader('Referer') ?? $this->getHeader('HTTP_REFERER');
    }
    
    public function getOrigin() {
        return $this->getHeader('Origin') ?? $this->getHeader('HTTP_ORIGIN');
    }
    
    public function getBearerToken() {
        $authHeader = $this->getHeader('Authorization') ?? $this->getHeader('HTTP_AUTHORIZATION');
        
        if ($authHeader && strpos($authHeader, 'Bearer ') === 0) {
            return substr($authHeader, 7);
        }
        
        return null;
    }
    
    public function acceptsJson() {
        $accept = $this->getHeader('Accept') ?? '';
        return strpos($accept, 'application/json') !== false;
    }
    
    public function acceptsHtml() {
        $accept = $this->getHeader('Accept') ?? '';
        return strpos($accept, 'text/html') !== false;
    }
    
    public function toArray() {
        return [
            'method' => $this->method,
            'path' => $this->path,
            'query' => $this->query,
            'params' => $this->params,
            'headers' => $this->headers,
            'body' => $this->body,
            'files' => $this->files,
            'ip' => $this->ip,
            'user_agent' => $this->userAgent,
            'is_ajax' => $this->isAjax,
            'is_json' => $this->isJson
        ];
    }
}