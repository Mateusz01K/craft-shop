<?php

declare(strict_types=1);

namespace CraftShop\App;

/**
 * Views are plain PHP files in views/. Each view gets only the variables its controller
 * passed (plus a few shared ones, e.g. $theme and $cartCount).
 * The list of rendered views and their variables is shown in the developer bar.
 */
final class View
{
    /** @var list<array{view: string, vars: list<string>}> */
    private array $rendered = [];

    /** @param array<string, mixed> $shared */
    public function __construct(private readonly string $dir, private array $shared = [])
    {
    }

    public function share(string $name, mixed $value): void
    {
        $this->shared[$name] = $value;
    }

    /** @param array<string, mixed> $vars */
    public function render(string $name, array $vars = [], ?string $layout = null): string
    {
        $content = $this->partial($name, $vars);
        if ($layout === null) {
            return $content;
        }
        return $this->partial('layouts/' . $layout, ['content' => $content] + $vars);
    }

    /** @param array<string, mixed> $vars */
    public function partial(string $name, array $vars = []): string
    {
        $file = $this->dir . '/' . $name . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException('View not found: ' . $name);
        }
        $this->rendered[] = ['view' => $name, 'vars' => array_keys($vars)];

        $vars += $this->shared;
        $render = function (string $__file, array $__vars): string {
            extract($__vars, EXTR_SKIP);
            ob_start();
            try {
                include $__file;
                return (string) ob_get_clean();
            } catch (\Throwable $e) {
                ob_end_clean();
                throw $e;
            }
        };
        return $render($file, $vars);
    }

    /** @return list<array{view: string, vars: list<string>}> */
    public function rendered(): array
    {
        return $this->rendered;
    }
}
