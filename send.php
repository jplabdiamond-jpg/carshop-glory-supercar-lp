<?php
/* カーショップグローリー スーパーカー買取 無料査定フォーム送信ハンドラ
   POST(JSON) → carshopglory.yasuda@gmail.com 宛にメール送信 */
header('Content-Type: application/json; charset=utf-8');

$TO      = 'carshopglory.yasuda@gmail.com';
$SUBJECT = '【スーパーカー買取査定依頼】カーショップグローリー';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['ok' => false, 'error' => 'method']); exit;
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) { $data = $_POST; }

// 必須チェック
$required = ['maker','model','year','mileage','grade','name','tel'];
foreach ($required as $k) {
  if (empty($data[$k])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'required:'.$k]); exit;
  }
}
// メールは任意。入力があれば形式チェック
if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
  http_response_code(400);
  echo json_encode(['ok' => false, 'error' => 'email']); exit;
}

// ラベル定義（表示順）
$labels = [
  'maker'=>'メーカー','model'=>'車種','year'=>'年式','mileage'=>'走行距離','grade'=>'グレード',
  'aftermarket'=>'社外品の有無','aftermarket_detail'=>'社外品の詳細',
  'history'=>'修復/冠水/メーター改ざん歴','history_detail'=>'歴の詳細',
  'trouble'=>'不具合の有無','trouble_detail'=>'不具合の詳細',
  'warranty'=>'新車保証書','sparekey'=>'スペアキー',
  'timing'=>'手放し予定時期','hope_price'=>'希望金額',
  'name'=>'お名前','tel'=>'電話番号','email'=>'メールアドレス','message'=>'備考',
  'agree'=>'個人情報の取扱い同意',
];

$lines = [];
foreach ($labels as $key => $label) {
  if (!isset($data[$key]) || $data[$key] === '' || $data[$key] === []) continue;
  $v = $data[$key];
  if (is_array($v)) $v = implode(' / ', $v);
  $lines[] = $label.'：'.$v;
}
$body = "スーパーカー買取 無料査定フォームより送信されました。\n\n".implode("\n", $lines)."\n";

mb_internal_encoding('UTF-8');

// SPF通過のため差出人は自ドメイン固定（lexus-lx/rxと同一運用）
$FROM_ADDR = 'form@car-kaitori.net';
$FROM_NAME = 'カーショップグローリー 買取査定';

$enc_subject = mb_encode_mimeheader($SUBJECT, 'UTF-8', 'B', "\r\n");
$enc_name    = mb_encode_mimeheader($FROM_NAME, 'UTF-8', 'B', "\r\n");
$enc_body    = chunk_split(base64_encode($body));

$headers  = "From: {$enc_name} <{$FROM_ADDR}>\r\n";
if (!empty($data['email'])) { $headers .= "Reply-To: ".$data['email']."\r\n"; }
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
$headers .= "Content-Transfer-Encoding: base64\r\n";

$ok = @mail($TO, $enc_subject, $enc_body, $headers, '-f '.$FROM_ADDR);
if ($ok) {
  echo json_encode(['ok' => true]);
} else {
  error_log('[send.php] mail() failed to '.$TO.' from '.$FROM_ADDR);
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => 'mail']);
}
