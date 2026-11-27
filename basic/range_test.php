<?php
header('Content-Type: text/plain; charset=utf-8');

/**
 * Rangeヘッダーを [開始, 終了] の配列にする。不正なら null。
 *
 * @param string $header  例: 'bytes=500-'
 * @param int    $size    ファイルサイズ(バイト)
 * @return array|null     [start, end](両端を含む) / 不正なら null
 */
function parse_range(string $header, int $size): ?array
{
    // 形式チェック: bytes=数字?-数字?
    if (!preg_match('/^bytes=(\d*)-(\d*)$/', $header, $m)) {
        return null;
    }
    // 'bytes=-' のように両方空は不正
    if ($m[1] === '' && $m[2] === '') {
        return null;
    }

    if ($m[1] === '') {
        // bytes=-200 → 末尾から200バイト
        $start = max(0, $size - (int)$m[2]);
        $end   = $size - 1;
    } else {
        // bytes=500-999 / bytes=500-
        $start = (int)$m[1];
        $end   = ($m[2] === '') ? $size - 1 : min((int)$m[2], $size - 1);
    }

    // 範囲として成立しない場合
    if ($start >= $size || $start > $end) {
        return null;
    }

    return [$start, $end];
}
// ---------------------------------------------------------------
// テストケース: [説明, ヘッダー, ファイルサイズ, 期待する結果]
// ---------------------------------------------------------------
$cases = [
    // 基本の3パターン
    ['先頭から範囲指定',           'bytes=0-499',     1000, [0, 499]],
    ['開始位置から最後まで',       'bytes=500-',      1000, [500, 999]],
    ['末尾から200バイト',          'bytes=-200',      1000, [800, 999]],

    // 境界・はみ出し
    ['終了位置がサイズを超える',   'bytes=900-5000',  1000, [900, 999]],
    ['全体を指定',                 'bytes=0-',        1000, [0, 999]],
    ['1バイトだけ',                'bytes=0-0',       1000, [0, 0]],
    ['末尾指定がサイズより大きい', 'bytes=-200',       100, [0, 99]],

    // 不正な入力(すべて null になるべき)
    ['開始位置がファイルの外',     'bytes=1000-',     1000, null],
    ['開始が終了より大きい',       'bytes=500-100',   1000, null],
    ['数字が何もない',             'bytes=-',         1000, null],
    ['形式が違う',                 'abc',             1000, null],
    ['単位が違う',                 'items=0-10',      1000, null],
];

// ---------------------------------------------------------------
// 実行
// ---------------------------------------------------------------
$pass = 0;
foreach ($cases as [$label, $header, $size, $expected]) {
    $actual = parse_range($header, $size);
    $ok = ($actual === $expected);
    if ($ok) {
        $pass++;
    }
    printf(
        "[%s] %s\n       header=%s size=%d\n       期待=%s 結果=%s\n\n",
        $ok ? 'PASS' : 'FAIL',
        $label,
        $header,
        $size,
        json_encode($expected),
        json_encode($actual)
    );
}

printf("%d / %d 通過\n", $pass, count($cases));