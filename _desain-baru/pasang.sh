#!/bin/bash
# Pasang desain baru PULIH ke branch BARU. Branch lama tidak diubah, tidak ada push.
# Jalankan dari folder pulih:  bash _desain-baru/pasang.sh
set -e
cd "$(dirname "$0")/.."
P="$(pwd)/_desain-baru"

if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
  echo "Masih ada perubahan yang belum di-commit. Commit atau stash dulu."; exit 1
fi
for b in desain-frontend desain-backend desain-gabungan; do
  if git show-ref -q --verify "refs/heads/$b"; then echo "Branch $b sudah ada. Berhenti."; exit 1; fi
done
awal="$(git symbolic-ref --short HEAD)"

git switch -q -c desain-frontend df4f4d045bef7e23cf872da58c60cb2d836de74d
git apply --index "$P/frontend.patch"
git commit -q -m "feat(fe): tampilan sesuai desain Figma, ubah pasien dan jadwal"

git switch -q -c desain-backend 17aa540a858c7c5e69d01238f308fba93271cfee
git apply --index "$P/backend.patch"
git commit -q -m "feat(be): ubah pasien, aktif/nonaktif akun, ubah dan batal jadwal"

# Gabungan untuk dijalankan di laptop: backend + tampilan
git switch -q -c desain-gabungan
git checkout -q desain-frontend -- resources package.json vite.config.js
git checkout -q desain-backend -- resources/views/emails
git commit -q -m "gabungan backend dan frontend untuk dicoba lokal"

git switch -q "$awal"
echo "Selesai. Branch baru: desain-frontend, desain-backend, desain-gabungan"
