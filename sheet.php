<?php
require_once 'functions.php';

// どの人か（URLの ?id= で届く）
$id = $_GET['id']?? '';

// 全員分の中から、番号が同じ人をさがす
$s = null;
foreach(readCsv('data/sheets.csv') as $r){
    if($r[0] == $id){
        $s = $r;
    }
}

// 見つからなかったら、ここで止める
if ($s == null){
    exit('確認書が見つかりません。<a href = "list.php">さがす画面へ</a>');

}

// 日時を「2026年12月10日」の形にする
$date = date('Y年n月j日', strtotime($s[1]));

// この人のACP草案（PDF）の場所
$pdf = 'data/drafts/'. $s[0] . '.pdf';
?>

<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8" />
  <title><?= h($s[2]) ?>さんのコード確認書</title>
    <style>
    .item::before { content: "☐ "; }
    .item.on::before { content: "☑ "; }
    .item.on { font-weight: bold; }
    .basis { background: #e8f2ea; border-left: 4px solid #2e6b45; padding: 4px 10px; color: #2e6b45; }
  </style>
</head>
<body>
  <?php if (file_exists($pdf)) { ?>
  <p><a href="<?= h($pdf) ?>" target="_blank">📄 ACP草案を見る（PDF）</a></p>
  <?php } ?>

  <h2>コード確認書</h2>
  <p>（医療処置に関する事前指示書）</p>
    <p><?= h($date) ?>　患者氏名：<b><?= h($s[2]) ?></b>
    <?php if ($s[3] != '') { ?>　<?= h($s[3]) ?>年生まれ<?php } ?></p>
  
  <h3>【 心肺停止の場合 】</h3>
  <div class="item <?= same($s[8], 'full_code', 'on') ?>">心肺蘇生術を実施する（Full Code）</div>
  <div class="item <?= same($s[8], 'dnr', 'on') ?>">心肺蘇生術を実施しない（DNR）</div>
  <?php if (($s[11] ?? '') != '') { ?><p class="basis">［転記根拠］：「<?= h($s[11]) ?>」</p><?php } ?>
  
  <h3>【 心肺停止の状態ではない場合 】</h3>
  <div class="item <?= same($s[9], 'comfort', 'on') ?>">苦痛緩和を最優先とする医療処置を行う</div>
  <div class="item <?= same($s[9], 'low', 'on') ?>">侵襲性の低い医療処置を行う</div>
  <div class="item <?= same($s[9], 'full', 'on') ?>">侵襲的医療も含む医療処置を行う（Full Treatment）</div>
  <?php if (($s[12] ?? '') != '') { ?><p class="basis">［転記根拠］：「<?= h($s[12]) ?>」</p><?php } ?>

  <h3>【 人工経管栄養 】</h3>
  <div class="item <?= same($s[10], 'no', 'on') ?>">行わない</div>
  <div class="item <?= same($s[10], 'trial', 'on') ?>">一定期間試みる</div>
  <div class="item <?= same($s[10], 'yes', 'on') ?>">行う</div>
  <?php if (($s[13] ?? '') != '') { ?><p class="basis">［転記根拠］：「<?= h($s[13]) ?>」</p><?php } ?>
  
  <h3>代理判断者</h3>
  <p><?= h($s[4]) ?></p>
  
  <h3>大切にしていること</h3>
  <p><?= h($s[7]) ?></p>

  <?php if (($s[14] ?? '') != '') { ?>
    <h3>備考</h3>
    <p><?= h($s[14]) ?></p>
  <?php } ?>

  <p>書いた人：<?= h($s[5]) ?>・<?= h($s[6]) ?>　最終更新：<?= h($s[1]) ?></p>

</body>
</html>