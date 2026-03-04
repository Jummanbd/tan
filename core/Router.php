<?php

class Router {
    private $routes = [];
    private $middleware = [];
    private $prefix = '';
    
    public function __construct($prefix = '') {
        $this->prefix = $prefix;
    }
    
    public function get($path, $handler, $middleware = []) {
        return $this->addRoute('GET', $path, $handler, $middleware);
    }
    
    public function post($path, $handler, $middleware = []) {
        return $this->addRoute('POST', $path, $handler, $middleware);
    }
    
    public function put($path, $handler, $middleware = []) {
        return $this->addRoute('PUT', $path, $handler, $middleware);
    }
    
    public function delete($path, $handler, $middleware = []) {
        return $this->addRoute('DELETE', $path, $handler, $middleware);
    }
    
    public function options($path, $handler, $middleware = []) {
        return $this->addRoute('OPTIONS', $path, $handler, $middleware);
    }
    
    public function patch($path, $handler, $middleware = []) {
        return $this->addRoute('PATCH', $path, $handler, $middleware);
    }
    
public function any($path, $handler, $middleware = []) {
        return $this->addRoute('*', $path, $handler, $middleware);
    }
    
    public function resource($resource, $controller, $middleware = []) {
        $this->get("/$resource", "$controller@index", $middleware)->name("$resource.index");
        $this->get("/$resource/create", "$controller@create", $middleware)->name("$resource.create");
        $this->post("/$resource", "$controller@store", $middleware)->name("$resource.store");
        $this->get("/$resource/{id}", "$controller@show", $middleware)->name("$resource.show");
        $this->get("/$resource/{id}/edit", "$controller@edit", $middleware)->name("$resource.edit");
        $this->put("/$resource/{id}", "$controller@update", $middleware)->name("$resource.update");
        $this->patch("/$resource/{id}", "$controller@update", $middleware)->name("$resource.update");
        $this->delete("/$resource/{id}", "$controller@destroy", $middleware)->name("$resource.destroy");
        return $this;
    }
    
    public function group($prefix, $routes) {
        $groupRouter = new self($this->prefix . $prefix);
        
        foreach ($routes as $route) {
            if (is_array($route)) {
                $groupRouter->addRoute($route[0], $route[1], $route[2] ?? []);
            } elseif (is_callable($route)) {
                $groupRouter->any('', $route);
            }
        }
        
        return $groupRouter;
    }
    
    public function middleware($middleware) {
        $this->middleware[] = $middleware;
        return $this;
    }
    
    public function addRoute($method, $path, $handler, $middleware = []) {
        $fullPath = $this->prefix . $path;
        
        $routeKey = $method . ':' . $fullPath;
        
        if (isset($this->routes[$routeKey])) {
            throw new Exception("Route $routeKey already exists");
        }
        
        $this->routes[$routeKey] = [
            'method' => $method,
            'path' => $fullPath,
            'handler' => $handler,
            'middleware' => array_merge($this->middleware, $middleware),
            'name' => null
        ];
        
        return $this;
    }
    
    public function name($name) {
        $lastRouteKey = array_key_last($this->routes);
        if ($lastRouteKey !== null) {
            $this->routes[$lastRouteKey]['name'] = $name;
        }
        return $this;
    }
    
    public function dispatch(Request $request) {
        $method = $request->getMethod();
        $path = $request->getPath();
        
        $route = $this->findRoute($method, $path);
        
        if (!$route) {
            return $this->handle404();
        }
        
        foreach ($route['middleware'] as $middleware) {
            $result = $this->executeMiddleware($middleware, $request);
            
            if ($result === false) {
                return $result;
            }
            
            if ($result !== null && is_array($result)) {
                $request = $result;
            }
        }
        
        return $this->executeHandler($route['handler'], $request, $route['params']);
    }
    
    private function findRoute($method, $path) {
        $routeKey = $method . ':' . $path;
        
        if (isset($this->routes[$routeKey])) {
            $this->routes[$routeKey]['params'] = [];
            return $this->routes[$routeKey];
        }
        
        foreach ($this->routes as $key => $route) {
            if ($route['method'] === $method || $route['method'] === '*') {
                $matches = $this->matchPath($route['path'], $path);
                
                if ($matches !== false) {
                    $this->routes[$key]['params'] = $matches;
                    return $this->routes[$key];
                }
            }
        }
        
        return null;
    }
    
    private function matchPath($routePath, $requestPath) {
        $routePath = rtrim($routePath, '/');
        $requestPath = rtrim($requestPath, '/');
        
        if ($routePath === $requestPath) {
            return [];
        }
        
        $routeSegments = explode('/', trim($routePath, '/'));
        $requestSegments = explode('/', trim($requestPath, '/'));
        
        $params = [];
        $routeRegex = [];
        
        foreach ($routeSegments as $segment) {
            if (strpos($segment, '{') === 0 && substr($segment, -1) === '}') {
                $paramName = substr($segment, 1, -1);
                $routeRegex[] = '([^/]+)';
                $params[$paramName] = null;
            } else {
                $routeRegex[] = preg_quote($segment);
            }
        }
        
        $routePattern = '/^\/' . implode('\/', $routeRegex) . '(?:\/)?$/';
        
        if (preg_match($routePattern, '/' . $requestPath . '/', $matches)) {
            array_shift($matches);
            $paramKeys = array_keys($params);
            
            foreach ($paramKeys as $key => $i) {
                if (isset($matches[$i])) {
                    $params[$key] = $matches[$i];
                }
            }
            
            return $params;
        }
        
        return false;
    }
    
    private function executeHandler($handler, $request, $params = []) {
        if (is_string($handler)) {
            if (strpos($handler, '@') !== false) {
                list($controller, $method) = explode('@', $handler);
                
                $controllerClass = $controller . 'Controller';
                
                if (!class_exists($controllerClass)) {
                    $controllerFile = __DIR__ . '/../controllers/' . $controller . '.php';
                    if (file_exists($controllerFile)) {
                        require_once $controllerFile;
                    }
                }
                
                if (class_exists($controllerClass)) {
                    $controllerInstance = new $controllerClass();
                    
                    if (method_exists($controllerInstance, $method)) {
                        $reflectionMethod = new ReflectionMethod($controllerInstance, $method);
                        $methodParams = $reflectionMethod->getParameters();
                        
                        $args = [];
                        foreach ($methodParams as $i => $param) {
                            $paramName = $param->getName();
                            $args[] = $request->getParam($paramName, $params[$paramName] ?? null);
                        }
                        
                        return call_user_func_array([$controllerInstance, $method], $args);
                    }
                }
            }
            
            return $this->handle404();
        }
        
        if (is_callable($handler)) {
            return call_user_func($handler, $request, $params);
        }
        
        return $this->handle404();
    }
    
    private function executeMiddleware($middleware, $request) {
        if (is_string($middleware)) {
            // Handle middleware alias like 'auth', 'admin', 'delivery'
            $middlewareClass = $middleware . 'Middleware';
            
            if (!class_exists($middlewareClass)) {
                $middlewareFile = __DIR__ . '/../middleware/' . $middleware . '.php';
                if (file_exists($middlewareFile)) {
                    require_once $middlewareFile;
                }
            }
            
            if (class_exists($middlewareClass)) {
                $middlewareInstance = new $middlewareClass();
                $result = $middlewareInstance->handle($request);
                
                if ($result === false) {
                    // Middleware blocked the request
                    return false;
                }
                
                // Middleware passed, continue
                return null;
            }
            
            // Fallback to function-based middleware
            $function = $middleware;
            if (function_exists($function)) {
                return $function($request);
            }
        }
        
        if (is_callable($middleware)) {
            return $middleware($request);
        }
        
        return null;
    }
    
    private function handle404() {
        http_response_code(404);
        
        $app = App::getInstance();
        
        if ($app->isApiRequest()) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'error' => 'Route not found',
                'code' => 404
            ]);
        } else {
            header('Content-Type: text/html');
            include __DIR__ . '/../views/errors/404.php';
        }
        
        exit();
    }
    
    public function getRoutes() {
        return $this->routes;
    }
    
    public function url($name, $params = []) {
        if (is_string($name)) {
            return $this->urlFromRoute($name, $params);
        } elseif (is_array($name)) {
            $path = '/' . ltrim(implode('/', $name), '/');
            $query = !empty($params) ? '?' . http_build_query($params) : '';
            return $path . $query;
        }
        
        return '#';
    }
    
    private function urlFromRoute($routeName, $params = []) {
        foreach ($this->routes as $route) {
            if (is_string($route['handler']) && $route['handler'] === $routeName) {
                $path = $this->replaceParams($route['path'], $params);
                return $path;
            }
        }
        
        return '#';
    }
    
    private function replaceParams($path, $params) {
        foreach ($params as $key => $value) {
            $path = str_replace('{' . $key . '}', $value, $path);
        }
        return $path;
    }
    
    public function getCurrentRoute() {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
        
        return $this->findRoute($method, $path);
    }
    
    public function mergeRoutes($router, $prefix = '') {
        if ($router instanceof Router) {
            $routes = $router->getRoutes();
            foreach ($routes as $routeKey => $route) {
                $newKey = $route['method'] . ':' . $prefix . $route['path'];
                $this->routes[$newKey] = [
                    'method' => $route['method'],
                    'path' => $prefix . $route['path'],
                    'handler' => $route['handler'],
                    'middleware' => $route['middleware'],
                    'name' => $route['name']
                ];
            }
        }
        return $this;
    }
    
    public function cacheRoutes() {
        $cacheFile = __DIR__ . '/../storage/cache/routes.cache';
        $cacheData = serialize($this->routes);
        
        file_put_contents($cacheFile, $cacheData);
    }
    
    public function loadCachedRoutes() {
        $cacheFile = __DIR__ . '/../storage/cache/routes.cache';
        
        if (file_exists($cacheFile) && is_readable($cacheFile)) {
            $cacheData = file_get_contents($cacheFile);
            $this->routes = unserialize($cacheData);
            return true;
        }
        
        return false;
    }
}