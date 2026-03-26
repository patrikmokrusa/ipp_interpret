<?php

namespace IPP\Student;

use DOMDocument;

class Generator
{
    private Initializer $opts;
    private ?ClassInstance $blockCapitan = null;

    public function __construct(Initializer $opts, DOMDocument $xml)
    {
        $this->opts = $opts;
        $this->generateCode($xml);
    }

    private function generateCode(DOMDocument $xml): void
    {
        $program = $xml->documentElement;
        $classes = $program->getElementsByTagName('class');

        foreach ($classes as $class) {
            $this->generateClass($class);
        }
    }

    private function generateClass(\DOMElement $class): void
    {
        $name = $class->getAttribute('name');
        $parent = $class->getAttribute('parent');

        $classDef = new ClassDefinition($name, $this->opts->getClass($parent));

        foreach ($class->childNodes as $node) {
            if ($node instanceof \DOMElement) {
                if ($node->tagName === 'method') {
                    $this->generateMethod($node, $classDef);
                }
            }
        }

        $this->opts->addClass($name, $classDef);
    }

    private function generateMethod(\DOMElement $method, ClassDefinition $class): void
    {
        $name = $method->getAttribute('selector');
        $methodBlock = $method->getElementsByTagName('block')->item(0);
        $block = $this->getBlock($methodBlock);
        $class->setMethod($name, $block);
    }

    private function getBlock(\DOMElement $block): ClassInstance
    {
        $blockInstance = new ClassInstance($this->opts->getClass('Block'));

        if ($this->blockCapitan === null) {
            $this->blockCapitan = $blockInstance;
        }

        $pars = [];

        foreach ($block->childNodes as $node) {
            if ($node instanceof \DOMElement) {
                if ($node->tagName === 'parameter') {
                    $pars[$node->getAttribute('name')] = $node->getAttribute('order');
                }
                if ($node->tagName === 'assign') {
                    $this->generateAssign($node, $blockInstance, $pars);
                }
            }
        }

        if ($this->blockCapitan === $blockInstance) {
            $this->blockCapitan = null;
        }

        return $blockInstance;
    }

    /**
     * @param array<string, string> $pars
     */
    private function generateAssign(\DOMElement $assign, ClassInstance $block, array $pars): void
    {
        //Eval logic
        $eval = new Evaluator($this->opts, $assign, $block, $pars);
        $block->addEvaluator($eval);
    }
}
