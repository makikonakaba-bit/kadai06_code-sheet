<?php
require_once 'functions.php';

// 一人ひとりに番号をつける（日時＋ランダムな2けた）
$id = date('YmdHis') . rand(10, 99);

// 0番号 1日時 2名前 3生まれた年 4代理判断者 5書いた人の立場 6書いた人の名前
// 7大切にしていること 8心肺停止の場合 9それ以外の場合 10経管栄養
// 11〜13 転記根拠（心肺停止・それ以外・経管栄養）
// 14 備考　15 代理判断者の続柄
$line = $id . ',' . date('Y-m-d H:i') . ','
      . post('name') . ',' . post('born') . ',' . post('proxy') . ','
      . post('role') . ',' . post('writer') . ',' . post('values') . ','
      . post('cardiac') . ',' . post('care') . ',' . post('tube') . ','
      . post('b_cardiac') . ',' . post('b_care') . ',' . post('b_tube') . ','
      . post('note') . ',' . post('relation') . "\n";

// ファイルを開いて、いちばん下に1行足して、閉じる
$file = fopen('data/sheets.csv', 'a');
fwrite($file, $line);
fclose($file);

// ACP草案のPDFが届いていたら、data/drafts/番号.pdf としてしまう
if (isset($_FILES['pdf']) && $_FILES['pdf']['error'] == UPLOAD_ERR_OK) {
  if (!is_dir('data/drafts')) {
    mkdir('data/drafts');
  }
  move_uploaded_file($_FILES['pdf']['tmp_name'], 'data/drafts/' . $id . '.pdf');
}

// 書き終わったら、書く画面にもどる（あとで「確認書を見る画面」に変えます）
header('Location: list.php');
exit;