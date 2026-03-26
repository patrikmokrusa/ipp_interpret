<?php

namespace IPP\Student;

class ClassDefinition
{
    private string $name;
    private ?ClassDefinition $parent;
    /**
     * @var array<ClassInstance>
     */
    private array $methods = [];

    public function __construct(string $name, ?ClassDefinition $parent)
    {
        $this->name = $name;
        $this->parent = $parent;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setMethod(string $name, ClassInstance $method): void
    {
        $this->methods[$name] = $method;
    }

    public function getMethod(string $name): ?ClassInstance
    {
        if (isset($this->methods[$name])) {
            return $this->methods[$name];
        }
        return null;
    }

    /**
     * @param ClassInstance ...$args
     */
    public function callMethod(string $name, ...$args): mixed
    {
        $class = $this;
        while (true) {
            if (isset($class->methods[$name])) {
                return $this->invokeMethod($class, $name, ...$args);
            }
            if ($class->parent === null) {
                break;
            }
            $class = $class->parent;
        }

        // if not found try to get attribute value
        if ($this->isAttributeAssign($name)) {
            $name = substr($name, 0, -1);
            $args[0]->setAttribute($name, $args[1]);
            return $args[0];
        }
        $obj = $args[0];
        $atr = $obj->getAttribute($name);
        if ($atr !== null) {
            return $atr;
        }

        exit(51);
    }

    private function isAttributeAssign(string $name): bool
    {
        $count = substr_count($name, ':');
        $lastChar = substr($name, -1);
        if ($count === 1 && $lastChar === ':') {
            return true;
        }
        return false;
    }

    /**
     * @param ClassDefinition $obj
     * @param string $name
     * @param ClassInstance ...$args
     * @return mixed
     */
    private function invokeMethod(ClassDefinition $obj, string $name, ...$args): mixed
    {
        $method = clone $obj->methods[$name];
        return ($method->executeInstructions(...$args));
    }

    public function understandsMethod(string $name): bool
    {
        $cls = $this;
        while (isset($cls->methods[$name]) === false) {
            if ($cls->parent === null) {
                return false;
            }
            $cls = $cls->parent;
        }
        return true;
    }
}
