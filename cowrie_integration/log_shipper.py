#!/usr/bin/env python3
"""
ThreatBoard Log Shipper — Cowrie → Dashboard
=============================================
Lit le fichier cowrie.json en temps réel et envoie chaque
événement capturé au dashboard ThreatBoard via l'API.

Architecture:
  Kali (192.168.150.131) → SSH → Ubuntu/Cowrie (192.168.150.133)
                                       ↓ log_shipper.py
                              Windows ThreatBoard (192.168.150.1:8000)

Usage sur Ubuntu (hôte du honeypot):
    pip3 install requests
    python3 log_shipper.py

En arrière-plan :
    nohup python3 log_shipper.py > /tmp/shipper.log 2>&1 &
    tail -f /tmp/shipper.log

Dans le conteneur Docker Cowrie :
    docker cp log_shipper.py cowrie:/cowrie/log_shipper.py
    docker exec -d cowrie python3 /cowrie/log_shipper.py
"""

import json
import os
import sys
import time
import hashlib
import requests
from datetime import datetime

# ── CONFIG ─────────────────────────────────────────────────────
# IP du serveur Windows qui héberge ThreatBoard
THREATBOARD_URL  = "http://192.168.150.1:8000/api/ingest"
API_KEY          = "392c69bb1dea331defca92c3c5b29757797e52077da5171838abeb"
POLL_INTERVAL    = 2      # secondes entre chaque lecture
BATCH_SIZE       = 20     # max événements par POST
STATE_FILE       = "/tmp/.threatboard_shipper_pos"  # position dans le fichier

# ── Chemins confirmés sur ce système ────────────────────────────
# Le vrai log live est dans le volume Docker (Cowrie tourne en conteneur)
COWRIE_LOG_CANDIDATES = [
    # ✅ Volume Docker live — Cowrie écrit ici en temps réel
    "/var/lib/docker/volumes/e37256bb5bc9aba90e29fcdaad7b661de8bee7d33d6e546b626f996a31e351d3/_data/log/cowrie/cowrie.json",
    # ✅ Copie locale dans honeypot-project
    "/home/mohamed/honeypot-project/cowrie-logs/cowrie.json",
    # Autres chemins standards
    "/home/cowrie/var/log/cowrie/cowrie.json",
    "/cowrie/var/log/cowrie/cowrie.json",
    "/opt/cowrie/var/log/cowrie/cowrie.json",
    "/var/log/cowrie/cowrie.json",
    "./cowrie.json",
]

def find_log_path():
    import os, subprocess

    # 1. Détection automatique via docker inspect (pour volumes futurs)
    try:
        res = subprocess.run(
            ["docker", "inspect", "--format",
             "{{range .Mounts}}{{.Source}} {{.Destination}}\n{{end}}",
             "cowrie"],
            capture_output=True, text=True, timeout=3
        )
        if res.returncode == 0:
            for line in res.stdout.strip().splitlines():
                parts = line.split()
                if len(parts) >= 2:
                    src = parts[0]
                    candidate = os.path.join(src, "log", "cowrie", "cowrie.json")
                    if os.path.exists(candidate):
                        return candidate
                    candidate2 = os.path.join(src, "cowrie.json")
                    if os.path.exists(candidate2):
                        return candidate2
    except Exception:
        pass

    # 2. Tester les chemins connus dans l'ordre
    for path in COWRIE_LOG_CANDIDATES:
        if os.path.exists(path):
            return path

    # 3. Par défaut (Docker volume confirmé)
    return COWRIE_LOG_CANDIDATES[0]

COWRIE_LOG_PATH = find_log_path()

TRACKED_EVENTS = {
    'cowrie.login.failed',
    'cowrie.login.success',
    'cowrie.command.input',
    'cowrie.command.failed',
    'cowrie.session.connect',
    'cowrie.session.file_download',
    'cowrie.session.file_upload',
    'cowrie.client.version',
    'cowrie.direct-tcpip.request',
}
# ── END CONFIG ─────────────────────────────────────────────────


def load_position() -> int:
    try:
        with open(STATE_FILE) as f:
            return int(f.read().strip())
    except (FileNotFoundError, ValueError):
        return 0


def save_position(pos: int) -> None:
    with open(STATE_FILE, 'w') as f:
        f.write(str(pos))


def ship(events: list) -> bool:
    try:
        r = requests.post(
            THREATBOARD_URL,
            json=events,
            headers={
                'Content-Type': 'application/json',
                'Accept':       'application/json',
                'X-Ingest-Key': API_KEY,
            },
            timeout=8,
        )
        if r.status_code == 201:
            data = r.json()
            print(f"[{ts()}] Shipped {data.get('ingested',0)}/{len(events)} events", flush=True)
            return True
        elif r.status_code == 401:
            print(f"[{ts()}] ERROR: 401 Unauthorized — check API_KEY", flush=True)
        else:
            print(f"[{ts()}] WARN: {r.status_code} — {r.text[:100]}", flush=True)
    except requests.exceptions.ConnectionError:
        print(f"[{ts()}] Connection refused → {THREATBOARD_URL} (will retry)", flush=True)
    except Exception as e:
        print(f"[{ts()}] Error: {e}", flush=True)
    return False


def ts():
    return datetime.now().strftime('%H:%M:%S')


def tail():
    if not os.path.exists(COWRIE_LOG_PATH):
        print(f"[{ts()}] Waiting for log file: {COWRIE_LOG_PATH}", flush=True)
        return

    pos = load_position()
    size = os.path.getsize(COWRIE_LOG_PATH)

    # Reset if file was rotated
    if pos > size:
        pos = 0

    with open(COWRIE_LOG_PATH, 'r') as f:
        f.seek(pos)
        batch = []
        for line in f:
            line = line.strip()
            if not line:
                continue
            try:
                event = json.loads(line)
                if event.get('eventid') in TRACKED_EVENTS:
                    batch.append(event)
                    if len(batch) >= BATCH_SIZE:
                        ship(batch)
                        batch = []
            except json.JSONDecodeError:
                pass
        if batch:
            ship(batch)
        save_position(f.tell())


def main():
    print(f"[{ts()}] ThreatBoard log shipper started", flush=True)
    print(f"         → ThreatBoard: {THREATBOARD_URL}", flush=True)
    print(f"         → Log file:    {COWRIE_LOG_PATH}", flush=True)
    print(f"         → Poll every:  {POLL_INTERVAL}s", flush=True)

    while True:
        try:
            tail()
        except KeyboardInterrupt:
            print(f"\n[{ts()}] Stopped.", flush=True)
            sys.exit(0)
        except Exception as e:
            print(f"[{ts()}] Unexpected error: {e}", flush=True)
        time.sleep(POLL_INTERVAL)


if __name__ == '__main__':
    main()
