<?php

namespace IPP\Student;

use IPP\Core\Interface\InputReader;
use IPP\Core\Interface\OutputWriter;

class Initializer
{
    /**
     * @var array<string, ClassDefinition>
     */
    private array $classDefinitions = [];
    /**
     * @var array<string, ClassInstance>
     */
    private array $singletons = [];
    private InputReader $input;
    private OutputWriter $stdout;
    private OutputWriter $stderr;

    public function __construct(InputReader $input, OutputWriter $stdout, OutputWriter $stderr)
    {
        $this->input = $input;
        $this->stdout = $stdout;
        $this->stderr = $stderr;
        $this->getBuiltInClasses();
    }

    /**
     * @return array<string, ClassInstance>
     */
    public function getSingletons(): array
    {
        return $this->singletons;
    }

    public function getClass(?string $name): ?ClassDefinition
    {
        if ($name === null) {
            return null;
        }
        if (isset($this->classDefinitions[$name]) === false) {
            return null;
        }

        return $this->classDefinitions[$name];
    }

    public function addClass(string $name, ClassDefinition $class): void
    {
        if (isset($this->classDefinitions[$name]) === false) {
            $this->classDefinitions[$name] = $class;
        }
    }

    private function getBuiltInClasses(): void
    {
        $this->classDefinitions['Object'] = new ClassDefinition('Object', null);
        $this->classDefinitions['Block'] = new ClassDefinition('Block', $this->classDefinitions['Object']);
        $this->classDefinitions['String'] = new ClassDefinition('String', $this->classDefinitions['Object']);
        $this->classDefinitions['Integer'] = new ClassDefinition('Integer', $this->classDefinitions['Object']);
        $this->classDefinitions['False'] = new ClassDefinition('False', $this->classDefinitions['Object']);
        $this->classDefinitions['True'] = new ClassDefinition('True', $this->classDefinitions['Object']);
        $this->classDefinitions['Nil'] = new ClassDefinition('Nil', $this->classDefinitions['Object']);

        $this->singletons['Nil'] = new ClassInstance($this->classDefinitions['Nil']);
        $this->singletons['False'] = new ClassInstance($this->classDefinitions['False']);
        $this->singletons['True'] = new ClassInstance($this->classDefinitions['True']);

        $this->objectClass();
        $this->blockClass();
        $this->stringClass();
        $this->integerClass();
        $this->falseClass();
        $this->trueClass();
        $this->nilClass();
    }

    private function addObjectClassMethods(ClassDefinition $class, string $instructionName, callable $function): void
    {
        $block = new ClassInstance($this->classDefinitions['Block']);
        $block->addInstruction($function);
        $class->setMethod($instructionName, $block);
    }


    private function objectClass(): ClassDefinition
    {
        $class = $this->classDefinitions['Object'];

        $this->addObjectClassMethods($class, 'new', function ($args) {
            $class = $args[0]->getClass();
            if (isset($this->singletons[$class->getName()]) === true) {
                return $this->singletons[$class->getName()];
            }
            $ret = new ClassInstance($class);
            return $ret;
        });

        $this->addObjectClassMethods($class, 'from:', function ($args) {
            $ret = new ClassInstance($this->classDefinitions[$args[0]->getClass()->getName()]);
            $ret->setAttributes($args[1]->getAttributes());
            return $ret;
        });

        $this->addObjectClassMethods($class, 'identicalTo:', function ($args) {
            if ($args[0] === $args[1]) {
                return $this->singletons['True'];
            }
            return $this->singletons['False'];
        });

        $this->addObjectClassMethods($class, 'equalTo:', function ($args) {
            $atr1 = $args[0]->getAttributes();
            $atr2 = $args[1]->getAttributes();
            if (count($atr1) !== count($atr2)) {
                return $this->singletons['False'];
            }
            for ($i = 0; $i < count($atr1); $i++) {
                if ($atr1[$i] !== $atr2[$i]) {
                    return $this->singletons['False'];
                }
            }
            return $this->singletons['True'];
        });

        $this->addObjectClassMethods($class, 'asString', function ($args) {
            $ret = new ClassInstance($this->classDefinitions['String']);
            $ret->setAttribute('0', '');
            return $ret;
        });

        $func = function ($args) {
            return $this->singletons['False'];
        };

        $this->addObjectClassMethods($class, 'isNil', $func);
        $this->addObjectClassMethods($class, 'isNumber', $func);
        $this->addObjectClassMethods($class, 'isString', $func);
        $this->addObjectClassMethods($class, 'isBlock', $func);

        return $class;
    }

    private function blockClass(): ClassDefinition
    {
        $class = $this->classDefinitions['Block'];
        $this->addObjectClassMethods($class, 'value', function ($args) {
            return $args[0]->executeInstructions(...$args);
        });

        $this->addObjectClassMethods($class, 'whileTrue:', function ($args) {
            $ret = null;
            $exec = $args[0]->executeInstructions($args[0]);
            while ($exec === $this->singletons['True']) {
                $ret = $args[1]->executeInstructions($args[1]);
                $exec = $args[0]->executeInstructions($args[0]);
            }
            return $ret;
        });

        return $class;
    }

    private function nilClass(): ClassDefinition
    {
        $class = $this->classDefinitions['Nil'];
        $this->addObjectClassMethods($class, 'asString', function ($args) {
            $ret = new ClassInstance($this->classDefinitions['String']);
            $ret->setAttribute('0', 'nil');
            return $ret;
        });

        $this->addObjectClassMethods($class, 'isNil', function ($args) {
            return $this->singletons['True'];
        });

        return $class;
    }

    private function integerClass(): ClassDefinition
    {
        $class = $this->classDefinitions['Integer'];

        $this->addObjectClassMethods($class, 'new', function ($args) {
            $ret = new ClassInstance($args[0]->getClass());
            $ret->setAttribute('0', 0);
            return $ret;
        });

        $this->addObjectClassMethods($class, 'from:', function ($args) {
            $ret = new ClassInstance($this->classDefinitions[$args[0]->getClass()->getName()]);
            if ($args[1]->getClass()->getName() === 'String') {
                exit(53);
            }

            $ret->setAttributes($args[1]->getAttributes());
            return $ret;
        });


        $this->addObjectClassMethods($class, 'asString', function ($args) {
            $ret = new ClassInstance($this->classDefinitions['String']);
            $ret->setAttribute('0', (string)($args[0]->getAttribute('0')));
            return $ret;
        });

        $this->addObjectClassMethods($class, 'isNumber', function ($args) {
            return $this->singletons['True'];
        });

        $this->addObjectClassMethods($class, 'greaterThan:', function ($args) {
            if ($args[0]->getAttribute('0') > $args[1]->getAttribute('0')) {
                return $this->singletons['True'];
            }
            return $this->singletons['False'];
        });
        $this->addObjectClassMethods($class, 'plus:', function ($args) {
            $ret = new ClassInstance($args['0']->getClass());
            $ret->setAttribute('0', $args[0]->getAttribute('0') + $args[1]->getAttribute('0'));
            return $ret;
        });
        $this->addObjectClassMethods($class, 'minus:', function ($args) {
            $ret = new ClassInstance($args['0']->getClass());
            $ret->setAttribute('0', $args[0]->getAttribute('0') - $args[1]->getAttribute('0'));
            return $ret;
        });
        $this->addObjectClassMethods($class, 'multiplyBy:', function ($args) {
            $ret = new ClassInstance($args['0']->getClass());
            $ret->setAttribute('0', $args[0]->getAttribute('0') * $args[1]->getAttribute('0'));
            return $ret;
        });
        $this->addObjectClassMethods($class, 'divBy:', function ($args) {
            if ($args[1]->getAttribute('0') === 0) {
                exit(53);
            }
            $ret = new ClassInstance($args['0']->getClass());
            $ret->setAttribute('0', $args[0]->getAttribute('0') / $args[1]->getAttribute('0'));
            return $ret;
        });

        $this->addObjectClassMethods($class, 'timesRepeat:', function ($args) {
            $ret = null;
            $times = $args[0];
            if ($times->getAttribute('0') <= 0) {
                return $this->singletons['Nil'];
            }
            for ($i = 1; $i <= $args[0]->getAttribute('0'); $i++) {
                $cnt = new ClassInstance($this->classDefinitions['Integer']);
                $cnt->setAttribute('0', $i);
                $ret = $args[1]->executeInstructions($args[1], $cnt);
            }
            return $ret;
        });

        return $class;
    }

    private function stringClass(): ClassDefinition
    {
        $class = $this->classDefinitions['String'];

        $this->addObjectClassMethods($class, 'new', function ($args) {
            $ret = new ClassInstance($args[0]->getClass());
            $ret->setAttribute('0', '');
            return $ret;
        });

        $this->addObjectClassMethods($class, 'isString', function ($args) {
            return $this->singletons['True'];
        });

        $this->addObjectClassMethods($class, 'from:', function ($args) {
            $ret = new ClassInstance($this->classDefinitions['String']);

            $ret->setAttributes($args[1]->getAttributes());
            return $ret;
        });

        $this->addObjectClassMethods($class, 'read', function ($args) {
            $ret = new ClassInstance($this->classDefinitions['String']);
            $ret->setAttribute('0', $this->input->readString());
            return $ret;
        });

        $this->addObjectClassMethods($class, 'print', function ($args) {
            $toPrint = $args[0]->getAttribute('0');

            $slash = false;
            foreach (str_split($toPrint) as $char) {
                if ($slash) {
                    $slash = false;
                    if ($char === 'n') {
                        $this->stdout->writeString("\n");
                        continue;
                    } elseif ($char === '\\') {
                        $this->stdout->writeString("\\");
                        continue;
                    } elseif ($char === '"') {
                        $this->stdout->writeString('"');
                        continue;
                    } elseif ($char === '\'') {
                        $this->stdout->writeString("'");
                        continue;
                    } else {
                        $this->stdout->writeString($char);
                        continue;
                    }
                }
                if ($char === '\\') {
                    $slash = true;
                    continue;
                } else {
                    $this->stdout->writeString($char);
                }
            }

            $this->stderr->writeString("\nprinted: $toPrint\n");
            return $args[0];
        });

        $this->addObjectClassMethods($class, 'asString', function ($args) {
            return $args[0];
        });

        $this->addObjectClassMethods($class, 'asInteger', function ($args) {
            if (is_numeric($args[0]->getAttribute('0'))) {
                $ret = new ClassInstance($this->classDefinitions['Integer']);
                $ret->setAttribute('0', (int)$args[0]->getAttribute('0'));
                return $ret;
            }
            return $this->singletons['Nil'];
        });

        $this->addObjectClassMethods($class, 'concatenateWith:', function ($args) {
            if ($args[1]->getClass()->getName() !== 'String') {
                return $this->singletons['Nil'];
            }

            $ret = new ClassInstance($this->classDefinitions['String']);
            $ret->setAttribute('0', $args[0]->getAttribute('0') . $args[1]->getAttribute('0'));
            return $ret;
        });

        $this->addObjectClassMethods($class, 'startsWith:endsBefore:', function ($args) {
            $str = $args[0]->getAttribute('0');
            $num1 = $args[1]->getAttribute('0');
            $num2 = $args[2]->getAttribute('0');

            if ($num1 <= 0 || $num2 <= 0) {
                return $this->singletons['Nil'];
            }

            if ($num2 - $num1 <= 0) {
                $ret = new ClassInstance($this->classDefinitions['String']);
                $ret->setAttribute('0', "");
                return $ret;
            }

            $i = 1;
            $ret = "";
            foreach (str_split($str) as $char) {
                if ($i >= $num1 && $i < $num2) {
                    $ret .= $char;
                }
                $i++;
            }

            $retInstance = new ClassInstance($this->classDefinitions['String']);
            $retInstance->setAttribute('0', $ret);
            return $retInstance;
        });

        return $class;
    }

    private function trueClass(): ClassDefinition
    {
        $class = $this->classDefinitions['True'];
        $this->addObjectClassMethods($class, 'not', function ($args) {
            return $this->singletons['False'];
        });

        $this->addObjectClassMethods($class, 'and:', function ($args) {

            $value = $args[1];
            $ret = $value->callMethod('value', $value, ...$args);
            return $ret;
        });

        $this->addObjectClassMethods($class, 'or:', function ($args) {
            return $this->singletons['True'];
        });

        $this->addObjectClassMethods($class, 'ifTrue:ifFalse:', function ($args) {
            $value = $args[1];
            $ret = $value->callMethod('value', $value, ...$args);
            return $ret;
        });
        return $class;
    }

    private function falseClass(): ClassDefinition
    {
        $class = $this->classDefinitions['False'];
        $this->addObjectClassMethods($class, 'not', function ($args) {
            return $this->singletons['True'];
        });

        $this->addObjectClassMethods($class, 'and:', function ($args) {
            return $this->singletons['False'];
        });

        $this->addObjectClassMethods($class, 'or:', function ($args) {
            $value = $args[1];
            $ret = $value->callMethod('value', $value, ...$args);
            return $ret;
        });

        $this->addObjectClassMethods($class, 'ifTrue:ifFalse:', function ($args) {
            $value = $args[2];
            $ret = $value->callMethod('value', $value, ...$args);
            return $ret;
        });
        return $class;
    }

    public function eprint(string $message): void
    {
        $this->stderr->writeString($message);
    }
}
