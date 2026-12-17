#!/usr/bin/env bash
# Car Shop Glory スーパーカー買取LP → さくらインターネット FTPS デプロイ
set -euo pipefail
cd "$(dirname "$0")"

CFG=".ftp-config.json"
HOST=$(python3 -c "import json;print(json.load(open('$CFG'))['host'])")
USER=$(python3 -c "import json;print(json.load(open('$CFG'))['user'])")
PASS=$(python3 -c "import json;print(json.load(open('$CFG'))['password'])")
ROOT=$(python3 -c "import json;print(json.load(open('$CFG'))['remote_root'])")   # /home/<user>/www/supercar
# FTP path relative to login home: strip /home/<user>/
REL=$(python3 -c "import json;p=json.load(open('$CFG'))['remote_root'];u=json.load(open('$CFG'))['user'];print(p.replace('/home/%s/'%u,''))")

# Files to upload (mirror the site; skip repo/meta files)
mapfile -t FILES < <(find . -type f \
  -not -path './.git/*' \
  -not -name '.gitignore' \
  -not -name 'README.md' \
  -not -name 'deploy.sh' \
  -not -name 'push.sh' \
  -not -name '.ftp-config.json' \
  -not -name '.github-token' \
  -not -name 'pass.txt' \
  -not -name '.DS_Store' \
  | sed 's#^\./##' | sort)

echo "アップロード先: ftp://$HOST/$REL/  (${#FILES[@]} files)"
for f in "${FILES[@]}"; do
  printf '  → %s\n' "$f"
  curl -sS --ftp-ssl --ssl-reqd --ftp-create-dirs \
       -T "$f" -u "$USER:$PASS" \
       "ftp://$HOST/$REL/$f" || { echo "FAILED: $f"; exit 1; }
done
echo "完了: 全 ${#FILES[@]} ファイルをアップロードしました。"
