<?php
// ① 準備
require_once 'config.php';
header('Content-Type: application/json; charset=UTF-8');

// ★ 合言葉が合っていなければ、Claude に頼まずに終わる（キーの料金を守る）
if (($_POST['aikotoba'] ?? '') !== AIKOTOBA) {
  echo json_encode(['error' => '合言葉がちがいます。'], JSON_UNESCAPED_UNICODE);
  exit;
}

// ★ input.php から届いた PDF
if (!isset($_FILES['pdf']) || $_FILES['pdf']['error'] != UPLOAD_ERR_OK) {
  echo json_encode(['error' => 'PDFが届いていません。'], JSON_UNESCAPED_UNICODE);
  exit;
}
// ★ PDF の中身を読んで、送れる形の文字（base64）にする
$pdf64 = base64_encode(file_get_contents($_FILES['pdf']['tmp_name']));

// ② Claude への頼み方（★ 決めた約束を足した）
$role = 'あなたは、ACP文書（草案）から「コード確認書」の下書きを転記する係です。'
  . 'この文書には「本人記入」と「AI読み取り（AI推論）」があります。'
  . '選ぶ根拠にしてよいのは、本人記入と、かぎかっこ「」の中の本人の言葉だけです。'
  . 'AIがまとめた文（「〜かもしれません」「〜と思われます」など）は根拠にしないでください。'
  . '確信度が「中」「低」、または「要確認」とある項目は選ばず "" にしてください。'
  . '「まだ書いていません」「読み取れませんでした」も "" にしてください。'
  . '3つの欄の記号：'
  . 'cardiac（心肺停止の場合）："full_code"＝心肺蘇生術を実施する／"dnr"＝実施しない。'
  . 'care（心肺停止の状態ではない場合）："comfort"＝苦痛緩和を最優先／"low"＝侵襲性の低い医療処置まで／"full"＝侵襲的医療も含む。'
  . 'tube（人工経管栄養）："no"＝行わない／"trial"＝一定期間試みる／"yes"＝行う。'
  . '推測で埋めず、迷ったら "" にしてください。'
  . 'basis には、その欄を選んだ理由になる本人の言葉を、文書の中からそのまま抜き出してください（言いかえない）。選ばなかった欄は ""。'
  . 'proxy は代わりに決めてほしい人の名前だけ。relation はその人と本人との続柄（「長男」「妻」など）。電話番号などの連絡先は入れないでください。'
  . 'name は文書の対象者（本人）の氏名。「様」などの敬称はつけない。'
  . 'どちらも、なければ ""。'
  . '次のJSONだけを返してください。前後に説明や記号をつけないでください。'
  . '{"name":"","proxy":"","relation":"","values":"","cardiac":"","care":"","tube":"","basis":{"cardiac":"","care":"","tube":""}}';

  // ③ Claude に送る中身
$body = [
  'model' => 'claude-haiku-5-5',
  'max_tokens' => 4000,                          // ★ 考える分もふくめて、多めに
  'output_config' => ['effort' => 'low'],        // ★ 考える量は少なめでよい
  'system' => $role,
  'messages' => [[
    'role' => 'user',
    'content' => [                               // ★ PDF と、ひとことの頼みを、いっしょに送る
      ['type' => 'document', 'source' => ['type' => 'base64', 'media_type' => 'application/pdf', 'data' => $pdf64]],
      ['type' => 'text', 'text' => 'このACP文書を、コード確認書に転記してください。'],
    ],
  ]],
];

// ④ 送る（キーをつけて、Anthropic の窓口へ）
$options = [
  'http' => [
    'method' => 'POST',
    'header' => "Content-Type: application/json\r\n"
      . "x-api-key: " . CLAUDE_KEY . "\r\n"
      . "anthropic-version: 2023-06-01\r\n",
    'content' => json_encode($body),
    'ignore_errors' => true,
    'timeout' => 120,                            // ★ PDF は時間がかかるので、2分まで待つ
  ],
];
$res = file_get_contents('https://api.anthropic.com/v1/messages', false, stream_context_create($options));

// ⑤ 答えを取り出して、input.php に返す
$data = json_decode($res, true);

// ★ Anthropic からエラーが返ってきたら、その中身を知らせる
if (isset($data['error'])) {
  echo json_encode(['error' => 'Claudeからのエラー：' . $data['error']['message']], JSON_UNESCAPED_UNICODE);
  exit;
}

// ★ 答えの中から「文（text）」のかたまりをさがす（1つ目は「考えたメモ」のことがある）
$text = '';
foreach ($data['content'] ?? [] as $block) {
  if ($block['type'] == 'text') {
    $text = $block['text'];
  }
}

$start = strpos($text, '{');
$end = strrpos($text, '}');
$answer = null;
if ($start !== false && $end !== false) {
  $answer = json_decode(substr($text, $start, $end - $start + 1), true);
}
if ($answer === null) {
  echo json_encode(['error' => '転記できませんでした。もう一度押してみてください。'], JSON_UNESCAPED_UNICODE);
  exit;
}
echo json_encode($answer, JSON_UNESCAPED_UNICODE);