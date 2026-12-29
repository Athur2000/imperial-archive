<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Services/DiceExpression.php';

$parser = new DiceExpression();
$cases = [
    'd20' => ['dice_count' => 1, 'dice_type' => 'd20', 'modifier' => 0],
    '2d6+3' => ['dice_count' => 2, 'dice_type' => 'd6', 'modifier' => 3],
    '4d6-2' => ['dice_count' => 4, 'dice_type' => 'd6', 'modifier' => -2],
    '100d6' => ['dice_count' => 100, 'dice_type' => 'd6', 'modifier' => 0],
    '/roll 2d20 adv' => ['dice_count' => 2, 'dice_type' => 'd20', 'mode' => 'adv'],
];

foreach ($cases as $expression => $expected) {
    $parsed = $parser->parse($expression);
    foreach ($expected as $key => $value) {
        if ($parsed[$key] !== $value) {
            fwrite(STDERR, "Falha: {$expression} em {$key}\n");
            exit(1);
        }
    }
}

$invalid = ['1d7', '2d6+eval', '1d20; DROP TABLE users', '0d20', '101d6', '1d20 adv', '3d20 dis'];
foreach ($invalid as $expression) {
    try {
        $parser->parse($expression);
        fwrite(STDERR, "Falha: expressão inválida foi aceita: {$expression}\n");
        exit(1);
    } catch (InvalidArgumentException) {
    }
}

echo "DiceExpressionTest: OK\n";
