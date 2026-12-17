#!/usr/bin/env bash
# Car Shop Glory スーパーカー買取LP → GitHub push（トークン認証）
# 使い方: ./push.sh            … 現在のブランチを origin へ push
# トークンは .github-token（1行、gitignore済み）に保存しておくこと
set -euo pipefail
cd "$(dirname "$0")"

TOKEN_FILE=".github-token"
if [[ ! -s "$TOKEN_FILE" ]]; then
  echo "エラー: $TOKEN_FILE がありません。GitHubのPersonal Access Token（Contents: Read and write）を1行で保存してください。" >&2
  exit 1
fi
TOKEN=$(tr -d ' \t\r\n' < "$TOKEN_FILE")

# origin のURLから owner/repo を取り出す（.git の有無どちらでも可）
SLUG=$(git remote get-url origin | sed -E 's#^.*github\.com[:/]##; s#\.git$##')
BRANCH=$(git rev-parse --abbrev-ref HEAD)

echo "push: $SLUG ($BRANCH)"
# トークンをremoteに保存せず、その場限りのURLで push する
git push "https://x-access-token:${TOKEN}@github.com/${SLUG}.git" "HEAD:${BRANCH}" 2>&1 \
  | sed -E "s#x-access-token:[^@]*@#x-access-token:***@#g"
echo "完了"
