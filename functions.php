<?php
// 日時を日本の時間にする
date_default_timezone_set('Asia/Tokyo');

// 画面に出す前に、記号を安全な形に変える（授業の h() と同じ）
function h($str)
{
  return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// CSVにしまう前に、区切りの「,」と改行を別の文字に変える
function clean($str)
{
  $str = str_replace(',', '、', $str);
  $str = str_replace(["\r\n", "\r", "\n"], ' ', $str);
  return $str;
}

// POSTで届いた値を受け取る。届いていない欄は空にする
function post($key)
{
  return clean($_POST[$key] ?? '');
}

// CSVファイルを読んで、1行ずつ「,」で分けた配列のリストにする
function readCsv($path)
{
  $rows = [];
  if (!file_exists($path)) {
    return $rows;
  }
  $file = fopen($path, 'r');
  while (!feof($file)) {
    $line = trim(fgets($file));
    if ($line == '') {
      continue;
    }
    $rows[] = explode(',', $line);
  }
  fclose($file);
  return $rows;
}

// 欄の答え（記号）を、一覧で見せる短い言葉にする
function shortLabel($v)
{
  $labels = [
    'full_code' => '蘇生する', 'dnr' => 'DNR',
    'comfort' => '苦痛緩和を優先', 'low' => '侵襲性の低い処置', 'full' => 'Full Treatment',
    'no' => '行わない', 'trial' => '一定期間試みる', 'yes' => '行う',
  ];
  return $labels[$v] ?? '未記入';
}


// ２つが同じなら、そのことばを返す（チェック欄で使う）
function same($a, $b, $word)
{
  if ($a == $b) {
    return $word;
  }
  return '';
}