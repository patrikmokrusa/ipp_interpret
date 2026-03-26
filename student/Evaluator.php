<?php

namespace IPP\Student;

class Evaluator
{
    private Initializer $opts;
    private \DOMElement $assign;
    private ClassInstance $block;

    /**
     * @var array<string, string>
     */
    private array $pars;
    private bool $insideFunction = false;

    /**
     * @param Initializer $opts
     * @param \DOMElement $assign
     * @param ClassInstance $block
     * @param array<string, string> $pars
     */
    public function __construct(Initializer $opts, \DOMElement $assign, ClassInstance $block, array $pars)
    {
        $this->opts = $opts;
        $this->assign = $assign;
        $this->block = $block;
        $this->pars = $pars;
    }

    public function run(ClassInstance $block): mixed
    {
        $this->block = $block;
        return $this->evalAssign($this->assign, $this->block, $this->pars);
    }

    public function toggleInsideFunction(): void
    {
        $this->insideFunction = !$this->insideFunction;
    }


    /**
     * @param \DOMElement $assign
     * @param ClassInstance $block
     * @param array<string, string> $pars
     */
    private function evalAssign(\DOMElement $assign, ClassInstance $block, array $pars): mixed
    {
        if ($this->insideFunction) {
            $eval = new Evaluator($this->opts, $assign, $block, $pars);
            $block->addEvaluator($eval);
            return $eval;
        }

        $varName = null;
        $name = $assign->getElementsByTagName('var')->item(0)->getAttribute('name');
        $value = null;

        foreach ($assign->childNodes as $node) {
            if ($node instanceof \DOMElement) {
                if ($node->tagName === 'var') {
                    $varName = $node->getAttribute('name');
                }
                if ($node->tagName === 'expr') {
                    $value = $this->evalExpression($node, $block, $pars);
                }
                if ($node->tagName === 'send') {
                    $value = $this->evalSend($node, $block, $pars);
                }
            }
        }

        if ($value === null) {
            exit(52);
        }

        $block->addAssignInstruction($name, $value);

        $block->setAttribute($varName, $value);

        $this->opts->eprint("\nAssigning $value to attribute $name \n");

        return $value;
    }


    /**
     * @param \DOMElement $expr
     * @param ClassInstance $block
     * @param array<string, string> $pars
     */
    private function evalExpression(\DOMElement $expr, ClassInstance $block, array $pars): mixed
    {
        $value = null;

        foreach ($expr->childNodes as $node) {
            if ($node instanceof \DOMElement) {
                if ($node->tagName === 'literal') {
                    $value = $this->createLiteral($node);
                } elseif ($node->tagName === 'var') {
                    $name = $node->getAttribute('name');

                    $value = $block->getAttribute($pars[$name] ?? $name);
                    if ($value === null) {
                        //try get class
                        $value = $this->opts->getClass($name);
                    }
                    if ($value === null && $name == "super") {
                        $value = $block->getAttribute("self");
                    }
                } elseif ($node->tagName === 'send') {
                    $value = $this->evalSend($node, $block, $pars);
                } elseif ($node->tagName === 'block') {
                    $value = $this->evalBlock($node, $block/*, $pars*/);
                } else {
                    $value = $this->evalExpression($node, $block, $pars);
                }
            }
        }

        return $value;
    }

    private function evalBlock(\DOMElement $block, ClassInstance $upperBlock): ClassInstance
    {
        $blockInstance = new ClassInstance($this->opts->getClass('Block'));
        $passSelf = $upperBlock->getAttribute('self');
        $blockInstance->setAttribute('self', $passSelf);

        $pars = [];

        $this->toggleInsideFunction();

        foreach ($block->childNodes as $node) {
            if ($node instanceof \DOMElement) {
                if ($node->tagName === 'parameter') {
                    $pars[$node->getAttribute('name')] = $node->getAttribute('order');
                }
                if ($node->tagName === 'assign') {
                    $this->evalAssign($node, $blockInstance, $pars);
                }
            }
        }

        $this->toggleInsideFunction();

        return $blockInstance;
    }

    /**
     * @param \DOMElement $send
     * @param ClassInstance $block
     * @param array<string, string> $pars
     */
    private function evalSend(\DOMElement $send, ClassInstance $block, array $pars): mixed
    {
        $value = null;
        $selector = $send->getAttribute('selector');
        $args = [];
        $this->opts->eprint("calling method $selector... \n");

        foreach ($send->childNodes as $node) {
            if ($node instanceof \DOMElement) {
                if ($node->tagName === 'arg') {
                    $args[] = $this->evalExpression($node, $block, $pars);
                } else {
                    $value = $this->evalExpression($node, $block, $pars);
                }
            }
        }
        if ($value === null) {
            exit(52);
        }
        $ret = $value->callMethod($selector, $value, ...$args);
        $this->opts->eprint("ret from method $selector $ret\n");

        return $ret;
    }

    private function createLiteral(\DOMElement $literal): ClassInstance
    {
        $value = $literal->getAttribute('value');
        $class = $literal->getAttribute('class');

        if (isset($this->opts->getSingletons()[$class])) {
            $value = $this->opts->getSingletons()[$class];
            return $value;
        }

        if ($class === 'class') {
            $instance = new ClassInstance($this->opts->getClass($value));
            return $instance;
        }

        $instance = new ClassInstance($this->opts->getClass($class));
        if ($instance->getClass()->getName() === 'Integer') {
            $value = (int)$value;
        }
        $instance->setAttribute('0', $value);

        return $instance;
    }
}
