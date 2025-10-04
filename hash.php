<?php
// 平文パスワード
$plain_password = 'password';

// ハッシュ化（ハッシュ強度はデフォルト：BCRYPT）
$hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);

// 表示
echo "ハッシュ化されたパスワード：<br>" . $hashed_password . "<br><br>";

// 照合テスト
if (password_verify($plain_password, $hashed_password)) {
    echo "✅ パスワード一致しました";
} else {
    echo "❌ パスワードが一致しません";
}
?>