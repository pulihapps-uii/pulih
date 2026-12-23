#!/bin/bash
# Klik dua kali: ambil kode terbaru dari GitHub lalu build ulang web PULIH
cd "$(dirname "$0")" || exit 1
exec > >(tee push-log.txt) 2>&1
date
selesai() { echo; echo "$1"; read -n 1 -s -r -p "Tekan tombol apa saja untuk menutup."; echo; exit; }

docker info >/dev/null 2>&1 || selesai "Docker belum jalan. Buka Docker Desktop, lalu klik dua kali file ini lagi."
git switch docker-setup && git pull --ff-only origin docker-setup || selesai "GAGAL AMBIL KODE. Screenshot jendela ini."
docker compose up -d --build || selesai "BUILD GAGAL. Screenshot jendela ini."
selesai "SELESAI. Buka http://localhost:8080 lalu tekan Option+Command+R."
