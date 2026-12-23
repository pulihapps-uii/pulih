#!/bin/bash
# Ganti tampilan PULIH yang jalan di Docker laptop ini, tanpa push ke GitHub.
# Jalankan dari folder pulih:  bash _desain-baru/ganti-docker.sh
set -e
cd "$(dirname "$0")/.."

[ -f .env ] || { echo "File .env tidak ada di folder pulih."; exit 1; }
docker info >/dev/null 2>&1 || { echo "Docker belum jalan. Buka Docker Desktop dulu."; exit 1; }
if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
  echo "Masih ada perubahan yang belum di-commit. Commit atau stash dulu."; exit 1
fi

git show-ref -q --verify refs/heads/desain-frontend || bash _desain-baru/pasang.sh

if git show-ref -q --verify refs/heads/desain-docker; then
  git switch -q desain-docker
else
  git switch -q -c desain-docker 235c125
  git apply --index _desain-baru/backend.patch
  git commit -q -m "feat(be): ubah pasien, aktif/nonaktif akun, ubah dan batal jadwal"
fi

# Sumber frontend diambil dari branch lokal, bukan dari GitHub
rm -rf _desain-baru/fe_src && mkdir -p _desain-baru/fe_src
git archive desain-frontend | tar -x -C _desain-baru/fe_src
cat > _desain-baru/compose.lokal.yml <<'Y'
services:
  frontend:
    build:
      additional_contexts:
        frontend_src: ./_desain-baru/fe_src
  storage:
    build:
      additional_contexts:
        frontend_src: ./_desain-baru/fe_src
Y

docker compose -f docker-compose.yml -f _desain-baru/compose.lokal.yml up -d --build frontend storage db
echo "Selesai. Buka http://localhost:8080"
