<?php

namespace IPP\Student;

class ClassInstance
{
    private ClassDefinition $class;
    /**
     * @var array<mixed, mixed>
     */
    private array $attributes = [];
    /**
     * @var array<callable>
     */
    private array $blockInstructions = [];
    /**
     * @var array<Evaluator>
     */
    private array $toEvaluate = [];

    public function __construct(ClassDefinition $class)
    {
        $this->class = $class;
    }

    public function __toString()
    {
        $str = 'Instance of ' . $this->class->getName() . ' -> (';

        if (count($this->attributes) <= 1) {
            foreach ($this->attributes as $key => $value) {
                $str .= "$value, ";
            }
            $str = rtrim($str, ', ');
            $str .= ')';
        } else {
            $str .= "\n";
            $space = "  ";
            foreach ($this->attributes as $key => $value) {
                $str .= $space . "$key: $value\n";
            }
            $str = rtrim($str, "\n");
            $str .= ')';
        }

        return $str;
    }

    public function addEvaluator(Evaluator $evaluator): void
    {
        $this->toEvaluate[] = $evaluator;
    }

    private function isExecutable(): bool
    {
        if ($this->class->getName() === 'Block') {
            return true;
        }
        return false;
    }

    public function getClass(): ClassDefinition
    {
        return $this->class;
    }

    public function addInstruction(callable $instruction): void
    {
        if ($this->isExecutable() === false) {
            throw new \Exception('Cannot add instruction to non-executable class');
        }
        $this->blockInstructions[] = $instruction;
    }

    public function addAssignInstruction(string $assTo, mixed $value): void
    {
        if ($this->isExecutable() === false) {
            throw new \Exception('Cannot add instruction to non-executable class');
        }
        $this->blockInstructions[] = function ($args) use ($assTo, $value) {
            $args[0]->setAttribute($assTo, $value);
            return $value;
        };
    }

    /**
     * @param ClassInstance ...$args
     */
    public function executeInstructions(...$args): mixed
    {
        if ($this->isExecutable() === false) {
            throw new \Exception('Cannot execute instructions on non-executable class');
        }

        $selfSet = false;
        $i = 0;
        if (isset($this->attributes['self']) == false) {
            $this->attributes['self'] = $args[0];
            // $i++;
        }

        foreach ($args as $arg) {
            $this->attributes[$i] = $arg;
            $i++;
        }

        $ret = null;
        if (empty($this->toEvaluate) === false) {
            foreach ($this->toEvaluate as $evaluator) {
                $ret = $evaluator->run($this);
            }
        } else {
            foreach ($this->blockInstructions as $instruction) {
                // Execute the instruction as function
                $ret = $instruction($args);
            }
        }
        return $ret;
    }

    /**
     * @param ClassInstance ...$args
     */
    public function callMethod(string $name, ...$args): mixed
    {
        if ($this->class->getName() === 'Block') {
            $name = $this->checkValue($name);
        }

        return $this->class->callMethod($name, ...$args);
    }

    private function checkValue(string $name): string
    {
        if (str_contains($name, 'value:')) {
            $name = 'value';
        }
        return $name;
    }

    public function setAttribute(string $name, mixed $value): void
    {
        if (substr($name, -1) === ':') {
            $name = substr($name, 0, -1);
        }

        $this->attributes[$name] = $value;
    }

    public function getAttribute(string $name): mixed
    {
        return $this->attributes[$name] ?? null;
    }

    /**
     * @param array<mixed, mixed> $attributes
     */
    public function setAttributes(array $attributes): void
    {
        foreach ($attributes as $key => $value) {
            $this->setAttribute($key, $value);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getAttributes(): array
    {
        return $this->attributes;
    }
}
