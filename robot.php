<?php
declare(strict_types=1);

$directions = [[-1, 0], [0, 1], [1, 0], [0, -1]];

function turnRobot(int $direction, int $quarterTurns): int
{
    return (($direction + $quarterTurns) % 4 + 4) % 4;
}

function canStep(array $map, int $row, int $col): bool
{
    if ($row < 0 || $row >= count($map)) {
        return false;
    }
    if ($col < 0 || $col >= strlen($map[$row])) {
        return false;
    }
    return $map[$row][$col] !== '#';
}

function atGoal(array $position, array $goal): bool
{
    return $position === $goal;
}

function parseMap(array $lines): array
{
    while (count($lines) > 0 && end($lines) === '') {
        array_pop($lines);
    }

    if (count($lines) === 0) {
        throw new InvalidArgumentException('пустая карта');
    }

    $width = strlen($lines[0]);
    if ($width === 0) {
        throw new InvalidArgumentException('пустая строка в карте');
    }

    $start = null;
    $goal = null;
    $countS = 0;
    $countG = 0;

    foreach ($lines as $r => $line) {
        if (strlen($line) !== $width) {
            throw new InvalidArgumentException('строки разной длины');
        }

        for ($c = 0; $c < $width; $c++) {
            $ch = $line[$c];

            if ($ch !== '#' && $ch !== '.' && $ch !== 'S' && $ch !== 'G') {
                throw new InvalidArgumentException('неизвестный символ');
            }

            if ($ch === 'S') {
                $start = [$r, $c];
                $countS++;
            }
            if ($ch === 'G') {
                $goal = [$r, $c];
                $countG++;
            }
        }
    }

    if ($countS !== 1) {
        throw new InvalidArgumentException('должен быть ровно один S');
    }
    if ($countG !== 1) {
        throw new InvalidArgumentException('должна быть ровно одна G');
    }

    return [
        'map' => $lines,
        'start' => $start,
        'goal' => $goal,
    ];
}

// Правило правой руки
function rightHand(array $maze): array
{
    global $directions;

    $map = $maze['map'];
    $goal = $maze['goal'];
    $pos = $maze['start'];

    $dir = 1;

    $path = [$pos];
    $seen = [];
    $checks = 0;

    while (true) {
        if (atGoal($pos, $goal)) {
            return [
                'status' => 'found',
                'path' => $path,
                'moves' => count($path) - 1,
                'checks' => $checks,
            ];
        }

        $state = $pos[0] . ',' . $pos[1] . ',' . $dir;
        if (isset($seen[$state])) {
            return [
                'status' => 'cycle',
                'path' => $path,
                'moves' => count($path) - 1,
                'checks' => $checks,
            ];
        }
        $seen[$state] = true;

        // направо, прямо, налево, назад
        $moved = false;
        foreach ([1, 0, -1, 2] as $turn) {
            $newDir = turnRobot($dir, $turn);
            $nr = $pos[0] + $directions[$newDir][0];
            $nc = $pos[1] + $directions[$newDir][1];

            $checks++;

            if (canStep($map, $nr, $nc)) {
                $dir = $newDir;
                $pos = [$nr, $nc];
                $path[] = $pos;
                $moved = true;
                break;
            }
        }

        if (!$moved) {
            return [
                'status' => 'trapped',
                'path' => $path,
                'moves' => count($path) - 1,
                'checks' => $checks,
            ];
        }
    }
}

function run(array $lines): array
{
    try {
        $maze = parseMap($lines);
    } catch (InvalidArgumentException $e) {
        return [
            'status' => 'error',
            'message' => 'Ошибка входа: ' . $e->getMessage(),
            'path' => [],
            'moves' => 0,
            'checks' => 0,
        ];
    }

    return rightHand($maze);
}

function printShort(string $title, array $res): void
{
    if ($res['status'] === 'error') {
        echo "{$title}: error — {$res['message']}\n";
        return;
    }

    echo "{$title}: {$res['status']}, длина: {$res['moves']}, checks: {$res['checks']}\n";
}

// Запуск на файле: php robot.php variant-7.txt
if ($argc > 1) {
    $file = $argv[1];

    if (!is_file($file)) {
        echo "Файл не найден: {$file}\n";
        exit(1);
    }

    $lines = file($file, FILE_IGNORE_NEW_LINES);
    $res = run($lines);

    if (preg_match('/variant-(\d+)/i', $file, $m)) {
        $title = $m[1];
    } else {
        $title = basename($file);
    }

    printShort($title, $res);
    exit(0);
}

// Карты A–E
$maps = [
    'A' => [
        '#######',
        '#S...G#',
        '#######',
    ],
    'B' => [
        '#######',
        '#S#..G#',
        '#.#.#.#',
        '#...#.#',
        '#######',
    ],
    'C' => [
        '#####',
        '#S#G#',
        '#####',
    ],
    'D' => [
        '#######',
        '#S....#',
        '#.....#',
        '#..G..#',
        '#.....#',
        '#.....#',
        '#######',
    ],
    'E' => [
        'S.G',
    ],
];

foreach ($maps as $name => $lines) {
    printShort($name, run($lines));
}

// Некорректные входы F
$badMaps = [
    'F1: пустой ввод' => [],
    'F2: разная длина строк' => ['S.G', '####'],
    'F3: нет G' => ['#####', '#S..#', '#####'],
    'F4: два S' => ['#####', '#SSG#', '#####'],
    'F5: неизвестный символ' => ['#####', '#S?G#', '#####'],
];

foreach ($badMaps as $name => $lines) {
    printShort($name, run($lines));
}

// Вариант 7, если файл лежит рядом
if (is_file(__DIR__ . '/variant-7.txt')) {
    $lines = file(__DIR__ . '/variant-7.txt', FILE_IGNORE_NEW_LINES);
    printShort('7', run($lines));
}