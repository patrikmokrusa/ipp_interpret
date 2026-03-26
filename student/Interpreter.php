<?php

namespace IPP\Student;

use IPP\Core\AbstractInterpreter;

class Interpreter extends AbstractInterpreter
{
    public function execute(): int
    {
        $opts = new Initializer(
            $this->input,
            $this->stdout,
            $this->stderr
        );

        $root = $this->source->getDOMDocument();
        $gen = new Generator($opts, $root);
        if ($opts->getClass('Main') === null) {
            exit(52);
        }
        if ($opts->getClass('Main')->getMethod('run') === null) {
            exit(52);
        }

        $main = new ClassInstance($opts->getClass('Main'));
        $main->callMethod('run', $main);

        $this->stderr->writeString("____________________________________________________________\n");
        $this->stderr->writeString("\nMain dump\n\n$main\n");
        $this->stderr->writeString("\nSUCCESS!\n");
        return 0;
    }
}
