<?php
session_start();

$e = 3; // количество типов кубиков
$width = 7; // Количество клеток по вертикали
$height = 7; // Количество клеток по горизонтали

if (!isset($_SESSION['count'])) {
    $_SESSION['count'] = 0;
}

if (!isset($_SESSION['best_score'])) {
    $_SESSION['best_score'] = 0;
}

if (!isset($_SESSION['last_move'])) {
    $_SESSION['last_move'] = 0;
}

if (!isset($_SESSION['last_removed'])) {
    $_SESSION['last_removed'] = 0;
}

$_SESSION['ab'] = $_SESSION['a'] ?? [];

$row = filter_input(INPUT_GET, 'i', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$col = filter_input(INPUT_GET, 'j', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($row && $col && isset($_SESSION['a'])) {
    $points = Remove($_SESSION['a'], $row, $col);
    $earned = 0;
    if ($points > 1) {
        $earned = $points * ($points - 1) * 10;
        $_SESSION['count'] += $earned;
        $_SESSION['best_score'] = max($_SESSION['best_score'], $_SESSION['count']);
    }
    $_SESSION['last_move'] = $earned;
    $_SESSION['last_removed'] = $points > 1 ? $points : 0;
}

$action = filter_input(INPUT_GET, 'r', FILTER_VALIDATE_INT);

if ($action !== null) {
    if ($action === 1) {
        unset($_SESSION['a']);
        $_SESSION['count'] = 0;
        $_SESSION['last_move'] = 0;
        $_SESSION['last_removed'] = 0;
    }
    if ($action === 2 && isset($_SESSION['a'])) {
        $map = $_SESSION['a'];
        for ($i = 1; $i <= $width; $i++) {
            for ($j = 1; $j <= $height; $j++) {
                $_SESSION['ab'][$j][$i] = $map[$i][abs($j - ($height + 1))];
            }
        }
        Packing($_SESSION['ab']);
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

if (empty($_SESSION['a'])) {
    for ($i = 1; $i <= $width; $i++) {
        for ($j = 1; $j <= $height; $j++) {
            $a[$i][$j] = rand(1, $e);
        }
    }
    $_SESSION['ab'] = $_SESSION['a'] = $a;
}

$fallen = isset($_SESSION['fallen']) ? json_encode($_SESSION['fallen']) : 'null';
$move = isset($_SESSION['move']) ? json_encode($_SESSION['move']) : 'null';
?>
<!DOCTYPE html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <meta name="description" content="Классическая игра на сбор одинаковых кубиков" />
        <link rel="stylesheet" href="style.css" type="text/css" />
        <script>
            const height = <?php echo $height; ?>;
            const width = <?php echo $width; ?>;
            const fallen = <?php echo $fallen; ?>;
            const move = <?php echo $move; ?>;
        </script>
        <script defer src="main.js"></script>
        <title>Кубики</title>
    </head>
    <body>
        <div class="page" id="wrapper">
            <header class="site-header" id="header">
                <a class="site-title" id="title" href="/">Кубики</a>
                <p class="site-subtitle">Собирай группы одинаковых кубиков, чтобы заработать очки</p>
            </header>
            <main class="layout" id="gamebody" aria-label="Игровое поле">
                <section class="scoreboard" aria-label="Статистика игры">
                    <div class="score-card">
                        <p class="score-label">Текущий счёт</p>
                        <p class="score-value"><?php echo number_format($_SESSION['count'], 0, '.', ' '); ?></p>
                    </div>
                    <div class="score-card">
                        <p class="score-label">Лучший результат</p>
                        <p class="score-value"><?php echo number_format($_SESSION['best_score'], 0, '.', ' '); ?></p>
                    </div>
                    <div class="score-card" aria-live="polite">
                        <p class="score-label">Последний ход</p>
                        <p class="score-value">+<?php echo number_format($_SESSION['last_move'], 0, '.', ' '); ?></p>
                        <p class="score-meta"><?php echo $_SESSION['last_removed'] > 0 ? formatCubesCount($_SESSION['last_removed']) : 'Нет комбинации'; ?></p>
                    </div>
                </section>
                <div class="board" role="grid" aria-label="Поле кубиков">
                    <?php
                    for ($i = 1; $i <= $height; $i++) { //горизонталь
                        if (isset($_SESSION['fallen'][$i])) {
                            $num = count($_SESSION['fallen'][$i]) - 1;
                        }
                        echo '<div class="reel" role="row">';
                        for ($j = 1; $j <= $width; $j++) { //вертикаль
                            if (($_SESSION['a'][$j][$i])) {
                                $value = (int) $_SESSION['a'][$j][$i];
                                $baseClass = "cell cell$i";
                                $ariaLabel = " aria-label=\"Выбрать группу кубиков цвета $value\"";
                                if (isset($_SESSION['move'][$i])) {
                                    echo '<a class="' . $baseClass . ' cell--anim" role="gridcell"' . $ariaLabel . '>';
                                    echo '<img class="cell__icon" src="img/b' . $value . '.png" alt="" />';
                                    echo '</a>';
                                } elseif (isset($_SESSION['fallen'][$i]) && (key($_SESSION['fallen'][$i]) >= $j)) {
                                    echo '<a class="' . $baseClass . ' cell--anim cell--drop" role="gridcell"' . $ariaLabel . '>';
                                    echo '<img class="cell__icon" src="img/b' . $value . '.png" alt="" />';
                                    echo '</a>';
                                    $num--;
                                } else {
                                    echo '<a class="' . $baseClass . ' cell--interactive" role="gridcell" href="?i=' . $j . '&j=' . $i . '"' . $ariaLabel . '>';
                                    echo '<img class="cell__icon" src="img/b' . $value . '.png" alt="" />';
                                    echo '</a>';
                                }
                            } else {
                                echo '<span class="cell cell--empty" role="gridcell" aria-hidden="true"></span>';
                            }
                        }
                        echo '</div>';
                    }
                    $_SESSION['a'] = $_SESSION['ab'];
                    ?>
                </div>
                <nav class="actions" id="nav" aria-label="Управление">
                    <a class="action-button action-button--primary" href="?r=1">Новая игра</a>
                    <a class="action-button" href="?r=2">Повернуть поле</a>
                </nav>
            </main>
            <aside class="help" aria-label="Советы">
                <h2 class="help__title">Как играть</h2>
                <p>Найди группу соседних кубиков одного цвета и нажми на неё, чтобы удалить и получить очки.</p>
                <ul class="help__list">
                    <li>Чем больше кубиков в группе, тем больше очков ты получишь.</li>
                    <li>Используй кнопку «Повернуть поле», чтобы увидеть новые комбинации.</li>
                    <li>Новая игра создаст совершенно свежую раскладку и обнулит счёт.</li>
                </ul>
            </aside>
            <footer class="site-footer" id="footer">
                <p class="footer-text">Удачи! Собери как можно больше кубиков за минимум ходов.</p>
                <?php
                unset($_SESSION['fallen']);
                unset($_SESSION['move']);
                ?>
            </footer>
        </div>
    </body>
</html>

<?php

function Packing(&$map) {
    global $width;
    global $height;
    for ($j = 1; $j <= $height; ++$j) {
        $step = 0;
        for ($i = $width; $i > 0; --$i) {
            if ($map[$i][$j] == 0) {
                $step++;
            } else {
                if ($step) {
                    $_SESSION['fallen'][$j][$i] = $step + $i;
                }
                $map[$i + $step][$j] = $map[$i][$j];
            }
        }
        for ($i = 1; $i <= $step; ++$i) {
            $map[$i][$j] = 0;
        }
    }
    for ($i = 1; $i <= $width; ++$i) {
        $step = 0;
        for ($j = $height; $j > 0; --$j) {
            if ($map[$width][$j] == 0)
                $step++;
            else {
                $map[$i][$j + $step] = $map[$i][$j];
                if (($step) && ($map[$i][$j] != 0))
                    $_SESSION['move'][$j][$i] = $step + $i;
            }
        }
        for ($j = 1; $j <= $step; ++$j) {
            $map[$i][$j] = 0;
        }
    }
}

function Remove($map, $row, $col) {
    global $width;
    global $height;
    if (($col > $height) || ($row > $width) || ($map [$row][$col] == 0)) {
        return 0;
    }
    $count = RecursiveRemove($map, $row, $col, $map[$row][$col]);
    if ($count > 1) {
        $_SESSION['ab'] = $_SESSION['a'] = $map;
        Packing($_SESSION['ab']);
    }
    return $count;
}

function RecursiveRemove(&$map, $row, $col, $val) {
    global $width;
    global $height;
    if ($map[$row][$col] != $val) {
        return 0;
    }
    $count = 1;
    $map[$row][$col] = 0;
    if ($col > 1) {
        $count += RecursiveRemove($map, $row, $col - 1, $val);
    } if ($row > 1) {
        $count += RecursiveRemove($map, $row - 1, $col, $val);
    } if ($col < $height) {
        $count += RecursiveRemove($map, $row, $col + 1, $val);
    } if ($row < $width) {
        $count += RecursiveRemove($map, $row + 1, $col, $val);
    } return $count;
}

function formatCubesCount($count) {
    $count = (int) $count;
    $forms = ['кубик', 'кубика', 'кубиков'];
    $cases = [2, 0, 1, 1, 1, 2];
    $index = ($count % 100 > 4 && $count % 100 < 20) ? 2 : $cases[min($count % 10, 5)];
    return $count . ' ' . $forms[$index];
}
?>