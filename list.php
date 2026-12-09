<?php
require_once 'functions.php';

// さがす言葉（URLの ?q = で届く）
$q = $_GET['q']?? '';

// 全員分を読む。新しく書いた人が上に来るように、ならびを逆にする
$sheets = array_reverse(readCsv('data/sheets.csv'));
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8" />
  <title>さがす（医療者）</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <h1>もしものときのコード確認書</h1>
  <p><a href="input.php">希望を書く</a></p>

  <form action="list.php" method="get">
    <input type="text" name="q" value="<?= h($q) ?>" placeholder="名前か、生まれた年でさがす">
    <button type="submit">さがす</button>
  </form>

  <table border="1">
    <tr><th>患者氏名</th><th>心肺停止の場合</th><th>心肺停止ではない場合</th><th>経管栄養</th><th>書いた人・更新日</th></tr>
       <?php foreach ($sheets as $s) {
      // さがす言葉があって、名前にも生まれた年にも入っていなければ、とばす
      if ($q != '' && strpos($s[2], $q) === false && strpos($s[3], $q) === false) {
        continue;
      }
    ?>
      <tr>
        <td><a href="sheet.php?id=<?= h($s[0]) ?>"><?= h($s[2]) ?></a><?php if (($s[3] ?? '') != '') { ?><br><?= h($s[3]) ?>年生まれ<?php } ?></td>
        <td><?= shortLabel($s[8]) ?></td>
        <td><?= shortLabel($s[9]) ?></td>
        <td><?= shortLabel($s[10]) ?></td>
        <td><?= h($s[5]) ?>・<?= h($s[6]) ?><br><?= h($s[1]) ?></td>
      </tr>
    <?php } ?>
  </table>
</body>
</html>