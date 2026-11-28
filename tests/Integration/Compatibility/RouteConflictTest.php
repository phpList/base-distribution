<?php

declare(strict_types=1);

namespace PhpList\BaseDistribution\Tests\Integration\Compatibility;

use ReflectionClass;
use ReflectionMethod;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Routing\Attribute\Route as RouteAttribute;
use Symfony\Component\Routing\RouterInterface;

/**
 * Modules can provide the same routes. Symfony silently ignores a route with an already used path (the first one
 * wins) and silently replaces a route with an already used name (the last one wins), so conflicts between installed
 * modules would go unnoticed. This test makes them visible.
 */
class RouteConflictTest extends KernelTestCase
{
    protected function setUp(): void
    {
        self::bootKernel();
    }

    public function testNoTwoRoutesHandleTheSamePathAndMethod(): void
    {
        /** @var RouterInterface $router */
        $router = self::getContainer()->get('router');

        $byPath = [];
        foreach ($router->getRouteCollection() as $name => $route) {
            $normalizedPath = preg_replace('/\{[^}]+\}/', '{}', $route->getPath());
            $byPath[$normalizedPath][$name] = $route->getMethods();
        }

        $conflicts = [];
        foreach ($byPath as $path => $routes) {
            $names = array_keys($routes);
            foreach ($names as $i => $first) {
                foreach (array_slice($names, $i + 1) as $second) {
                    if (self::methodsOverlap($routes[$first], $routes[$second])) {
                        $conflicts[] = sprintf('%s: "%s" and "%s"', $path, $first, $second);
                    }
                }
            }
        }

        self::assertSame(
            [],
            $conflicts,
            "Conflicting routes (the first one shadows the others):\n" . implode("\n", $conflicts)
        );
    }

    public function testNoRouteHasBeenReplacedByARouteWithTheSameName(): void
    {
        /** @var RouterInterface $router */
        $router = self::getContainer()->get('router');

        $loadedPerController = [];
        foreach ($router->getRouteCollection() as $route) {
            $controller = $route->getDefault('_controller');
            if (is_string($controller)) {
                $loadedPerController[$controller] = ($loadedPerController[$controller] ?? 0) + 1;
            }
        }

        $missing = [];
        foreach (array_keys($loadedPerController) as $controller) {
            $parts = explode('::', $controller);
            if (!class_exists($parts[0])) {
                continue;
            }
            $declared = self::countDeclaredRoutes(new ReflectionClass($parts[0]));
            $loaded = 0;
            foreach ($loadedPerController as $other => $count) {
                if (str_starts_with($other, $parts[0] . '::')) {
                    $loaded += $count;
                }
            }
            if ($loaded < $declared) {
                $missing[$parts[0]] = sprintf(
                    '%s declares %d routes, but only %d are loaded',
                    $parts[0],
                    $declared,
                    $loaded
                );
            }
        }

        self::assertSame(
            [],
            array_values($missing),
            "Routes were replaced by another route with the same name:\n" . implode("\n", $missing)
        );
    }

    /**
     * @param string[] $first
     * @param string[] $second
     */
    private static function methodsOverlap(array $first, array $second): bool
    {
        return $first === [] || $second === [] || array_intersect($first, $second) !== [];
    }

    private static function countDeclaredRoutes(ReflectionClass $class): int
    {
        $count = 0;
        foreach ($class->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->getDeclaringClass()->getName() === $class->getName()) {
                $count += count($method->getAttributes(RouteAttribute::class));
            }
        }

        return $count;
    }
}
