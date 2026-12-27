<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\File;
use Livewire\Component;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

class LivewireReservedNamesTest extends TestCase
{
    public static function components(): array
    {
        $root = dirname(__DIR__, 2).'/app/Livewire';
        $cases = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)) as $file) {
            $class = 'App\\Livewire\\'.str_replace(['/', '\\'], '\\', substr($file->getPathname(), strlen($root) + 1, -4));
            if (class_exists($class) && is_subclass_of($class, Component::class) && ! (new ReflectionClass($class))->isAbstract()) {
                $cases[$class] = [$class];
            }
        }

        return $cases;
    }

    #[DataProvider('components')]
    public function test_methods_do_not_use_livewire_reserved_names(string $class): void
    {
        $script = File::get(base_path('vendor/livewire/livewire/dist/livewire.js'));
        $this->assertSame(1, preg_match('/var aliases = \{(.*?)\};/s', $script, $block));
        preg_match_all('/"(\w+)": "\$/', $block[1], $names);
        $this->assertContains('upload', $names[1]);

        $methods = array_filter(
            (new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC),
            fn (ReflectionMethod $method) => str_starts_with((string) $method->getFileName(), app_path())
        );

        $this->assertSame([], array_values(array_intersect(array_map(fn ($method) => $method->getName(), $methods), $names[1])));
    }
}
