<?php
require_once 'functions.php';
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8" />
  <title>希望を書く</title>
   <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <h1>もしものときのコード確認書</h1>
  <p>試すときは、架空の名前と内容で入力してください。</p>

   <form action="write.php" method="post" enctype="multipart/form-data">

 <!-- 自動転記：ACP草案のPDFを選んで、ボタンを押す -->
    <div class="auto">
      <p>ACP文書草案（PDF）から、自動で転記する</p>
      <input type="file" name="pdf" id="pdf" accept="application/pdf">
       <p>合言葉：<input type="password" id="aikotoba" size="20"></p>
      <p><button type="button" id="auto">自動で転記する</button> <span id="autoStatus"></span></p>
    </div>
    <p>患者氏名 <input type="text" name="name" required></p>
    <p>生まれた年 <input type="text" name="born" placeholder="1946"></p>
        <p>代理判断者 <input type="text" name="proxy" placeholder="山田みどり">
      続柄 <input type="text" name="relation" size="10" placeholder="長女"></p>

    <p>書いている人
      <label><input type="radio" name="role" value="本人" required> 本人</label>
      <label><input type="radio" name="role" value="家族"> 家族</label>
      <label><input type="radio" name="role" value="ケアマネジャー"> ケアマネジャー</label>
      <label><input type="radio" name="role" value="その他"> その他</label>
    </p>
    <p>書いている人のお名前 <input type="text" name="writer"></p>

    <p>【心肺停止の場合】<br>
      <label><input type="radio" name="cardiac" value="full_code"> 心肺蘇生術を実施する（Full Code）</label><br>
      <label><input type="radio" name="cardiac" value="dnr"> 心肺蘇生術を実施しない（DNR）</label>
      <br><input type="text" name="b_cardiac" size="60" placeholder="転記根拠（本人のもとの言葉）">
    </p>
    

    <p>【心肺停止の状態ではない場合】<br>
      <label><input type="radio" name="care" value="comfort"> 苦痛緩和を最優先とする医療処置を行う</label><br>
      <label><input type="radio" name="care" value="low"> 侵襲性の低い医療処置を行う</label><br>
      <label><input type="radio" name="care" value="full"> 侵襲的医療も含む医療処置を行う（Full Treatment）</label>
      <br><input type="text" name="b_care" size="60" placeholder="転記根拠（本人のもとの言葉）">
    </p>

    <p>【人工経管栄養】<br>
      <label><input type="radio" name="tube" value="no"> 行わない</label>
      <label><input type="radio" name="tube" value="trial"> 一定期間試みる</label>
      <label><input type="radio" name="tube" value="yes"> 行う</label>
      <br><input type="text" name="b_tube" size="60" placeholder="転記根拠（本人のもとの言葉）">
    </p>

        <p>大切にしていること<br>
      <textarea name="values" rows="3" cols="60" placeholder="例：家族と話せること"></textarea></p>

        <p>備考（3つの欄に入らない、医療やケアの希望）<br>
      <textarea name="note" rows="3" cols="60" placeholder="例：輸血は望まない／痛みだけはとってほしい"></textarea></p>
    　
      <button type="submit">保存する</button>
  </form>

  <script>
    // 「自動で転記する」ボタンを押したとき
    $("#auto").on("click", function () {  // 名札 auto（ボタン）が押されたら、{ } の中をする
           const file = $("#pdf")[0].files[0]; // 名札 pdf の欄で選んだファイルを取り出す
      if (!file) {
        $("#autoStatus").html("まず、PDFを選んでください。");
        return;
      }
      $("#autoStatus").html("読んでいます…（少し時間がかかります）");

      // ファイルを送るための入れもの（FormData）に、PDF を入れる
      const fd = new FormData();
      fd.append("aikotoba", $("#aikotoba").val());
      fd.append("pdf", file);

      // transcribe.php（転記係）に、PDF を送る
      $.ajax({
        url: "transcribe.php",
        type: "post",
        data: fd,
        processData: false,
        contentType: false,
        dataType: "json"
      }).done(function (data) {
        console.log(data);
        // うまく読めなかったときは、知らせを出して終わる
        if (data.error) {
          $("#autoStatus").html(data.error);
          return;
        }
       
        // 文字の欄を埋める
        $("input[name=name]").val(data.name);
        $("input[name=proxy]").val(data.proxy);
        $("input[name=relation]").val(data.relation);
        $("textarea[name=values]").val(data.values);
        $("input[name=b_cardiac]").val(data.basis.cardiac);
        $("input[name=b_care]").val(data.basis.care);
        $("input[name=b_tube]").val(data.basis.tube);

        // ラジオボタンを、いったん全部外す
        $("input[name=cardiac]").prop("checked",false);
        $("input[name=care]").prop("checked",false);
        $("input[name=tube]").prop("checked",false);
        

        // 答えがある欄だけ、同じValueのラジオボタンをえらぶ
        // 答えが空（読みとれなかった）なら、何も選ばないままにする
        if (data.cardiac != "") { $("input[name=cardiac][value=" + data.cardiac + "]").prop("checked", true); }
        if (data.care != "")    { $("input[name=care][value=" + data.care + "]").prop("checked", true); }
        if (data.tube != "")    { $("input[name=tube][value=" + data.tube + "]").prop("checked", true); }
       
        $("#autoStatus").html("転記しました。中身を確かめてください。");

      }).fail(function () {
        // 通信がとぎれたときなど、返事が来なかったとき
        $("#autoStatus").html("うまく読めませんでした。少し時間をおいて、もう一度お試しください。");
      });
    });
  </script>
</body>
</html>