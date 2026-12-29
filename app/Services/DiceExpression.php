<?php

declare(strict_types=1);

final class DiceExpression
{
    private const SIDES = [4, 6, 8, 10, 12, 20, 100];

    public function parse(string $input): array
    {
        $expression = trim(mb_strtolower($input));
        $expression = preg_replace('/^\/roll\s+/', '', $expression) ?? $expression;

        if (strlen($expression) > 40) {
            throw new InvalidArgumentException('A expressão de dados é longa demais.');
        }

        if (!preg_match('/^(\d{1,3})?[dD](4|6|8|10|12|20|100)([+-]\d{1,3})?\s*(adv|dis)?$/', $expression, $matches)) {
            throw new InvalidArgumentException('Sintaxe inválida. Use formatos como 2d6+3 ou 2d20 adv.');
        }

        $count = isset($matches[1]) && $matches[1] !== '' ? (int) $matches[1] : 1;
        $sides = (int) $matches[2];
        $modifierText = $matches[3] ?? '';
        $modifier = $modifierText === '' ? 0 : (int) $modifierText;
        $mode = isset($matches[4]) && $matches[4] !== '' ? $matches[4] : 'normal';

        if (!in_array($sides, self::SIDES, true)) {
            throw new InvalidArgumentException('Tipo de dado não permitido.');
        }
        if ($count < 1 || $count > 100) {
            throw new InvalidArgumentException('Informe entre 1 e 100 dados.');
        }
        if (($mode === 'adv' || $mode === 'dis') && $count !== 2) {
            throw new InvalidArgumentException('Vantagem (adv) e desvantagem (dis) exigem exatamente 2 dados (ex.: 2d20 adv).');
        }
        if ($modifier < -1000 || $modifier > 1000) {
            throw new InvalidArgumentException('O modificador deve estar entre -1000 e 1000.');
        }

        return [
            'dice_count' => $count,
            'dice_type' => 'd' . $sides,
            'modifier' => $modifier,
            'mode' => $mode,
            'expression' => $expression,
        ];
    }

    public function roll(array $parsed): array
    {
        $sides = (int) substr($parsed['dice_type'], 1);
        $count = $parsed['dice_count'];
        $results = [];

        for ($i = 0; $i < $count; $i++) {
            $results[] = random_int(1, $sides);
        }

        $mode = $parsed['mode'];
        if ($mode === 'adv' && count($results) === 2) {
            $kept = max($results);
            $base = $kept;
        } elseif ($mode === 'dis' && count($results) === 2) {
            $kept = min($results);
            $base = $kept;
        } else {
            $base = array_sum($results);
            $kept = null;
        }

        return [
            'individual_results' => $results,
            'kept_result' => $kept,
            'base_total' => $base,
            'total' => $base + $parsed['modifier'],
        ];
    }
}
