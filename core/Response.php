<?php

class Response {
    private $statusCode;
    private $headers;
    private $body;
    private $cookies;
    
    public function __construct() {
        $this->statusCode = 200;
        $this->headers = [];
        $this->body = '';
        $this->cookies = [];
    }
    
    public function setStatusCode($statusCode) {
        $this->statusCode = (int)$statusCode;
        return $this;
    }
    
    public function setHeader($name, $value) {
        $this->headers[$name] = $value;
        return $this;
    }
    
    public function setHeaders($headers) {
        foreach ($headers as $name => $value) {
            $this->headers[$name] = $value;
        }
        return $this;
    }
    
    public function addHeader($name, $value) {
        if (isset($this->headers[$name])) {
            $this->headers[$name] .= ', ' . $value;
        } else {
            $this->headers[$name] = $value;
        }
        return $this;
    }
    
    public function setContentType($contentType) {
        return $this->setHeader('Content-Type', $contentType);
    }
    
    public function setBody($body) {
        $this->body = $body;
        return $this;
    }
    
    public function setJson($data, $options = 0) {
        $this->setHeader('Content-Type', 'application/json');
        $this->body = json_encode($data, $options);
        return $this;
    }
    
    public function setCookie($name, $value, $expires = 0, $path = '/', $domain = '', $secure = false, $httpOnly = false) {
        $this->cookies[$name] = [
            'name' => $name,
            'value' => $value,
            'expires' => $expires,
            'path' => $path,
            'domain' => $domain,
            'secure' => $secure,
            'http_only' => $httpOnly
        ];
        return $this;
    }
    
    public function setStatusCodeMessage($statusCode) {
        $messages = [
            200 => 'OK',
            201 => 'Created',
            202 => 'Accepted',
            204 => 'No Content',
            300 => 'Multiple Choices',
            301 => 'Moved Permanently',
            302 => 'Found',
            303 => 'See Other',
            304 => 'Not Modified',
            305 => 'Use Proxy',
            400 => 'Bad Request',
            401 => 'Unauthorized',
            403 => 'Forbidden',
            404 => 'Not Found',
            405 => 'Method Not Allowed',
            409 => 'Conflict',
            410 => 'Gone',
            422 => 'Unprocessable Entity',
            429 => 'Too Many Requests',
            500 => 'Internal Server Error',
            501 => 'Not Implemented',
            502 => 'Bad Gateway',
            503 => 'Service Unavailable',
            504 => 'Gateway Timeout',
            505 => 'HTTP Version Not Supported'
        ];
        
        $this->setHeader('Status', $messages[$statusCode] ?? 'Unknown');
        return $this;
    }
    
    public function send() {
        $this->sendStatusCode();
        $this->sendHeaders();
        $this->sendCookies();
        $this->sendBody();
        exit();
    }
    
    public function json($data, $statusCode = 200, $options = JSON_PRETTY_PRINT) {
        $this->setStatusCode($statusCode);
        $this->setStatusCodeMessage($statusCode);
        $this->setJson($data, $options);
        $this->send();
    }
    
    public function jsonSuccess($data = [], $message = 'Success') {
        return $this->json([
            'success' => true,
            'message' => $message,
            'data' => $data
        ]);
    }
    
    public function jsonError($error, $code = null, $data = []) {
        $response = [
            'success' => false,
            'error' => $error,
            'data' => $data
        ];
        
        if ($code !== null) {
            $response['code'] = $code;
        }
        
        return $this->json($response);
    }
    
    public function jsonValidation($errors) {
        return $this->jsonError('Validation failed', 422, $errors);
    }
    
    public function jsonNotFound($message = 'Not Found') {
        return $this->jsonError($message, 404);
    }
    
    public function jsonUnauthorized($message = 'Unauthorized') {
        return $this->jsonError($message, 401);
    }
    
    public function jsonForbidden($message = 'Forbidden') {
        return $this->jsonError($message, 403);
    }
    
    public function jsonBadRequest($message = 'Bad Request') {
        return $this->jsonError($message, 400);
    }
    
    public function jsonMethodNotAllowed($message = 'Method Not Allowed') {
        return $this->jsonError($message, 405);
    }
    
    public function jsonServerError($message = 'Internal Server Error') {
        return $this->jsonError($message, 500);
    }
    
    public function redirect($url, $statusCode = 302) {
        $this->setStatusCode($statusCode);
        $this->setHeader('Location', $url);
        $this->send();
    }
    
    public function back() {
        $referrer = $_SERVER['HTTP_REFERER'] ?? '/';
        return $this->redirect($referrer);
    }
    
    public function file($filePath, $filename = null, $contentType = null, $download = false) {
        if (!file_exists($filePath)) {
            return $this->jsonError('File not found', 404);
        }
        
        if ($filename === null) {
            $filename = basename($filePath);
        }
        
        if ($contentType === null) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $contentType = $finfo->file($filePath);
            finfo_close($finfo);
        }
        
        $this->setStatusCode(200);
        $this->setHeader('Content-Type', $contentType);
        $this->setHeader('Content-Length', filesize($filePath));
        
        if ($download) {
            $this->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"');
        } else {
            $this->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"');
        }
        
        readfile($filePath);
        $this->send();
    }
    
    public function image($imagePath, $filename = null) {
        if (!file_exists($imagePath)) {
            return $this->jsonError('Image not found', 404);
        }
        
        $imageInfo = getimagesize($imagePath);
        if ($imageInfo === false) {
            return $this->jsonError('Invalid image', 404);
        }
        
        list($width, $height, $type, $attr) = $imageInfo;
        
        $mimeTypes = [
            IMAGETYPE_GIF => 'image/gif',
            IMAGETYPE_JPEG => 'image/jpeg',
            IMAGETYPE_PNG => 'image/png',
            IMAGETYPE_WEBP => 'image/webp',
            IMAGETYPE_BMP => 'image/bmp'
        ];
        
        $contentType = $mimeTypes[$type] ?? 'application/octet-stream';
        
        if ($filename === null) {
            $filename = basename($imagePath);
        }
        
        $this->setStatusCode(200);
        $this->setHeader('Content-Type', $contentType);
        $this->setHeader('Content-Length', filesize($imagePath));
        $this->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"');
        
        readfile($imagePath);
        $this->send();
    }
    
    public function html($content, $statusCode = 200) {
        $this->setStatusCode($statusCode);
        $this->setStatusCodeMessage($statusCode);
        $this->setHeader('Content-Type', 'text/html; charset=UTF-8');
        $this->setBody($content);
        $this->send();
    }
    
    public function text($content, $statusCode = 200) {
        $this->setStatusCode($statusCode);
        $this->setStatusCodeMessage($statusCode);
        $this->setHeader('Content-Type', 'text/plain; charset=UTF-8');
        $this->setBody($content);
        $this->send();
    }
    
    public function xml($content, $statusCode = 200) {
        $this->setStatusCode($statusCode);
        $this->setStatusCodeMessage($statusCode);
        $this->setHeader('Content-Type', 'application/xml; charset=UTF-8');
        $this->setBody($content);
        $this->send();
    }
    
    public function stream($callback) {
        $this->setStatusCode(200);
        $this->setHeader('Content-Type', 'text/event-stream');
        $this->setHeader('Cache-Control', 'no-cache');
        $this->setHeader('Connection', 'keep-alive');
        
        $this->send();
        
        call_user_func($callback);
        
        exit();
    }
    
    public function cache($seconds = 3600, $mustRevalidate = false) {
        $cacheControl = "public, max-age=$seconds";
        
        if ($mustRevalidate) {
            $cacheControl .= ", must-revalidate";
        }
        
        $this->setHeader('Cache-Control', $cacheControl);
        $this->setHeader('Expires', gmdate('D, d M Y H:i:s', time() + $seconds) . ' GMT');
        return $this;
    }
    
    public function noCache() {
        $this->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $this->setHeader('Pragma', 'no-cache');
        $this->setHeader('Expires', 'Wed, 11 Jan 1984 05:00:00 GMT');
        return $this;
    }
    
    private function sendStatusCode() {
        http_response_code($this->statusCode);
    }
    
    private function sendHeaders() {
        foreach ($this->headers as $name => $value) {
            header("$name: $value");
        }
    }
    
    private function sendCookies() {
        foreach ($this->cookies as $cookie) {
            $cookieString = sprintf(
                "%s=%s; expires=%s; path=%s; domain=%s; %s %s",
                urlencode($cookie['name']),
                urlencode($cookie['value']),
                gmdate('D, d-M-Y H:i:s', $cookie['expires']),
                $cookie['path'],
                $cookie['domain'],
                $cookie['secure'] ? 'Secure' : '',
                $cookie['http_only'] ? 'HttpOnly' : ''
            );
            
            setcookie($cookie['name'], $cookie['value'], $cookie['expires'], $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['http_only']);
        }
    }
    
    private function sendBody() {
        echo $this->body;
    }
    
    public function getStatusCode() {
        return $this->statusCode;
    }
    
    public function getHeaders() {
        return $this->headers;
    }
    
    public function getBody() {
        return $this->body;
    }
    
    public function getCookies() {
        return $this->cookies;
    }
    
    public function toArray() {
        return [
            'status_code' => $this->statusCode,
            'headers' => $this->headers,
            'body' => $this->body,
            'cookies' => $this->cookies
        ];
    }
}