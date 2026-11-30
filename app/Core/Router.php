<?php
namespace App\Core;

class Router
{
    private array $routes = [];
    private ?\PDO $pdo;

    public function __construct(?\PDO $pdo = null)
    {
        $this->pdo = $pdo;
    }

    public function get(string $path, array $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, array $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    private function add(string $method, string $path, array $handler): void
    {
        $pattern = preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $path);
        $this->routes[$method][] = ['#^' . $pattern . '$#', $handler];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = rtrim(parse_url($uri, PHP_URL_PATH), '/') ?: '/';

        foreach ($this->routes[$method] ?? [] as [$regex, [$class, $action]]) {
            if (preg_match($regex, $path, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                $controller = $this->pdo === null
                    ? new $class()
                    : $this->instanciarComPdo($class);
                $controller->$action(...array_values($params));
                return;
            }
        }
        http_response_code(404);
        echo 'Página não encontrada';
    }

    private function instanciarComPdo(string $class): object
    {
        $construtor = (new \ReflectionClass($class))->getConstructor();
        if ($construtor === null) {
            return new $class();
        }
        $primeiroParametro = $construtor->getParameters()[0] ?? null;
        if ($primeiroParametro !== null && (string) $primeiroParametro->getType() === \PDO::class) {
            return new $class($this->pdo);
        }
        return new $class();
    }
}