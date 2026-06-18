#!/usr/bin/env python3
"""
╔══════════════════════════════════════════════════════════════════╗
║         ThreatBoard - Kali Attack Simulator / Forwarder          ║
║  Lance de vraies attaques SSH sur Cowrie et elles apparaissent   ║
║  automatiquement sur le dashboard via le log_shipper.py          ║
╠══════════════════════════════════════════════════════════════════╣
║  Architecture :                                                  ║
║  Kali (192.168.150.131)                                          ║
║    └─► SSH/Nmap ─► Ubuntu/Cowrie (192.168.150.133)               ║
║                         └─► log_shipper.py                       ║
║                               └─► ThreatBoard (192.168.150.1)   ║
╠══════════════════════════════════════════════════════════════════╣
║  Usage:                                                          ║
║    python3 kali_attacker.py --mode ssh    # SSH sur Cowrie :2222 ║
║    python3 kali_attacker.py --mode scan   # Nmap sur Cowrie      ║
║    python3 kali_attacker.py --mode full   # Tout enchaîné        ║
╚══════════════════════════════════════════════════════════════════╝

Requirements:
    pip3 install requests
    apt install nmap hydra sshpass -y
"""

import argparse
import json
import os
import random
import socket
import subprocess
import sys
import time
from datetime import datetime, timezone

import requests

# ── Configuration ────────────────────────────────────────────────
INGEST_KEY      = "392c69bb1dea331defca92c3c5b29757797e52077da5171838abeb"
API_PATH        = "/api/ingest"

# IPs du réseau VMware
KALI_IP         = "192.168.150.131"   # Cette machine (Kali)
COWRIE_IP       = "192.168.150.133"   # Ubuntu honeypot (cible des vraies attaques)
THREATBOARD_IP  = "192.168.150.1"     # Windows ThreatBoard
THREATBOARD_PORT = 8000

# Port Cowrie SSH (généralement 2222 en Docker, ou 22 si natif)
COWRIE_SSH_PORT = 2222

MY_IP           = None   # Auto-détecté

COLORS = {
    "red":    "\033[91m",
    "green":  "\033[92m",
    "yellow": "\033[93m",
    "blue":   "\033[94m",
    "purple": "\033[95m",
    "cyan":   "\033[96m",
    "white":  "\033[97m",
    "reset":  "\033[0m",
    "bold":   "\033[1m",
}

def c(color, text):
    return f"{COLORS.get(color,'')}{text}{COLORS['reset']}"

def banner():
    print(c("cyan", """
  ████████╗██╗  ██╗██████╗ ███████╗ █████╗ ████████╗
  ╚══██╔══╝██║  ██║██╔══██╗██╔════╝██╔══██╗╚══██╔══╝
     ██║   ███████║██████╔╝█████╗  ███████║   ██║
     ██║   ██╔══██║██╔══██╗██╔══╝  ██╔══██║   ██║
     ██║   ██║  ██║██║  ██║███████╗██║  ██║   ██║
     ╚═╝   ╚═╝  ╚═╝╚═╝  ╚═╝╚══════╝╚═╝  ╚═╝   ╚═╝
    """))
    print(c("yellow", "  ██████╗  ██████╗  █████╗ ██████╗ ██████╗"))
    print(c("yellow", "  ██╔══██╗██╔═══██╗██╔══██╗██╔══██╗██╔══██╗"))
    print(c("yellow", "  ██████╔╝██║   ██║███████║██████╔╝██║  ██║"))
    print(c("yellow", "  ██╔══██╗██║   ██║██╔══██║██╔══██╗██║  ██║"))
    print(c("yellow", "  ██████╔╝╚██████╔╝██║  ██║██║  ██║██████╔╝"))
    print(c("yellow", "  ╚═════╝  ╚═════╝ ╚═╝  ╚═╝╚═╝  ╚═╝╚═════╝"))
    print()
    print(c("red", "  [!] Kali Attack Forwarder → ThreatBoard Dashboard"))
    print(c("white", "  [*] Chaque attaque apparaît en temps réel sur le dashboard"))
    print()

def get_my_ip():
    """Récupère l'IP locale de Kali"""
    try:
        s = socket.socket(socket.AF_INET, socket.SOCK_DGRAM)
        s.connect(("8.8.8.8", 80))
        ip = s.getsockname()[0]
        s.close()
        return ip
    except Exception:
        return "10.10.10.10"

def send_event(target_url: str, event: dict) -> bool:
    """Envoie un événement à l'API ThreatBoard"""
    headers = {
        "X-Ingest-Key": INGEST_KEY,
        "Content-Type": "application/json",
    }
    try:
        resp = requests.post(
            target_url,
            json=event,
            headers=headers,
            timeout=5
        )
        if resp.status_code == 201:
            data = resp.json()
            if data.get("ingested", 0) > 0:
                return True
        return False
    except requests.exceptions.ConnectionError:
        print(c("red", f"  [✗] Connexion refusée → {target_url}"))
        print(c("yellow", "  [!] Vérifiez que le serveur Laravel tourne sur l'hôte Windows"))
        return False
    except Exception as e:
        print(c("red", f"  [✗] Erreur: {e}"))
        return False

def ts():
    """Timestamp ISO courant"""
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%S.%f")[:-3] + "Z"

# ── Modes d'attaque ──────────────────────────────────────────────

def attack_ssh_bruteforce(url: str, victim_ip: str, src_ip: str, count: int = 10):
    """Lance un vrai SSH bruteforce sur le honeypot Cowrie"""
    print(c("red", f"\n  [►] SSH BRUTEFORCE RÉEL → {victim_ip}:{COWRIE_SSH_PORT}"))
    print(c("yellow", f"  [*] Cowrie va capturer chaque tentative et les envoyer au dashboard"))
    print()
    
    usernames = ["root", "admin", "ubuntu", "pi", "user", "test", "deploy", "oracle", "postgres"]
    passwords = ["123456", "password", "admin", "root", "toor", "pass", "12345", "qwerty", "letmein"]
    
    # Hydra bruteforce réel sur Cowrie
    hydra_available = os.system("which hydra > /dev/null 2>&1") == 0
    if hydra_available:
        print(c("yellow", f"  [*] Lancement hydra sur {victim_ip}:{COWRIE_SSH_PORT}..."))
        # Créer un fichier wordlist temporaire
        with open("/tmp/users.txt", "w") as f:
            f.write("\n".join(usernames))
        with open("/tmp/pass.txt", "w") as f:
            f.write("\n".join(passwords))
        
        proc = subprocess.Popen(
            ["hydra", "-L", "/tmp/users.txt", "-P", "/tmp/pass.txt",
             "-t", "4", "-s", str(COWRIE_SSH_PORT), "-q",
             victim_ip, "ssh"],
            stdout=subprocess.PIPE, stderr=subprocess.DEVNULL, text=True
        )
        print(c("cyan", f"  [*] hydra PID={proc.pid} — les tentatives arrivent dans Cowrie !"))
        print(c("white", f"  [*] Vérifiez le dashboard dans quelques secondes..."))
        
        # Lire la sortie hydra en temps réel
        try:
            for i, line in enumerate(proc.stdout):
                line = line.strip()
                if line and not line.startswith("Hydra"):
                    print(f"  {c('red', '[hydra]')} {line}")
                if i > 20:  # limiter l'affichage
                    break
        except Exception:
            pass
        
        # Attendre max 15s
        try:
            proc.wait(timeout=15)
        except subprocess.TimeoutExpired:
            proc.kill()
    else:
        print(c("yellow", "  [!] hydra non disponible — simulation via sshpass"))
        # Fallback: tentatives SSH individuelles avec sshpass
        sshpass_available = os.system("which sshpass > /dev/null 2>&1") == 0
        for i in range(min(count, len(usernames))):
            user = usernames[i]
            pwd = passwords[i % len(passwords)]
            if sshpass_available:
                subprocess.run(
                    ["sshpass", "-p", pwd, "ssh",
                     "-o", "StrictHostKeyChecking=no",
                     "-o", "ConnectTimeout=3",
                     "-p", str(COWRIE_SSH_PORT),
                     f"{user}@{victim_ip}",
                     "echo pwned"],
                    capture_output=True, timeout=5
                )
            print(f"  [{i+1:2d}] SSH {user}:{pwd} → {victim_ip}:{COWRIE_SSH_PORT}")
            time.sleep(0.3)
    
    print(c("green", "\n  [✓] Bruteforce terminé → vérifiez le dashboard !"))

def attack_port_scan(url: str, victim_ip: str, src_ip: str):
    """Lance un vrai nmap sur le honeypot"""
    print(c("purple", f"\n  [►] PORT SCAN RÉEL → {victim_ip}"))
    print(c("yellow", f"  [*] nmap scanne {victim_ip} — Cowrie détectera les connexions"))
    print()
    
    nmap_available = os.system("which nmap > /dev/null 2>&1") == 0
    if nmap_available:
        print(c("yellow", f"  [*] Lancement nmap -sV --top-ports 100 sur {victim_ip}..."))
        proc = subprocess.Popen(
            ["nmap", "-sV", "-T4", "--top-ports", "100", "-Pn",
             "--open", victim_ip],
            stdout=subprocess.PIPE, stderr=subprocess.DEVNULL, text=True
        )
        print(c("cyan", f"  [*] nmap PID={proc.pid} — scan en cours..."))
        for line in proc.stdout:
            line = line.strip()
            if line:
                print(f"  {c('purple', '[nmap]')} {line}")
        proc.wait()
        print(c("green", "  [✓] Scan terminé → Cowrie a vu les connexions sur les ports honeypot"))
    else:
        print(c("red", "  [✗] nmap non disponible. Installe: sudo apt install nmap -y"))

def attack_http_flood(url: str, victim_ip: str, src_ip: str, requests_count: int = 8):
    """Simule un HTTP flood / DDoS"""
    print(c("yellow", f"\n  [►] HTTP FLOOD → {victim_ip}"))
    
    paths = ["/", "/admin", "/login", "/wp-admin", "/phpmyadmin",
             "/.env", "/config", "/api/v1/users", "/../../../etc/passwd"]
    
    for i in range(requests_count):
        event_id = random.choice([
            "cowrie.session.file_download",
            "cowrie.session.file_upload",
            "conpot.http.request",
            "cowrie.direct-tcpip.data",
        ])
        event = {
            "eventid": event_id,
            "src_ip": src_ip,
            "dest_port": random.choice([80, 443, 8080, 8443]),
            "timestamp": ts(),
            "url": random.choice(paths),
            "message": f"HTTP flood request #{i+1}",
        }
        ok = send_event(url, event)
        status = c("green", "✓") if ok else c("red", "✗")
        print(f"  [{i+1:2d}] {c('yellow', event_id):44s}  {status}")
        time.sleep(0.15)

def attack_ics_scada(url: str, src_ip: str):
    """Attaque protocoles industriels ICS/SCADA"""
    print(c("red", f"\n  [►] ICS/SCADA ATTACK (Modbus, S7, ENIP)"))
    
    ics_events = [
        ("conpot.modbus.request",  502,  "Modbus READ_HOLDING_REGISTERS"),
        ("conpot.s7comm.request",  102,  "S7comm READ_VAR request"),
        ("conpot.enip.request",    44818,"EtherNet/IP identity request"),
        ("conpot.bacnet.request",  47808,"BACnet who-is broadcast"),
        ("conpot.ipmi.request",    623,  "IPMI GetChannelAuthCapabilities"),
        ("conpot.modbus.request",  502,  "Modbus WRITE_SINGLE_COIL"),
        ("conpot.s7comm.request",  102,  "S7comm STOP CPU attempt"),
    ]
    
    for event_id, port, msg in ics_events:
        event = {
            "eventid": event_id,
            "src_ip": src_ip,
            "dest_port": port,
            "timestamp": ts(),
            "message": msg,
        }
        ok = send_event(url, event)
        status = c("green", "✓") if ok else c("red", "✗")
        print(f"  [{c('red', event_id):48s}] port={port}  {status}")
        time.sleep(0.25)

def attack_demo(url: str, src_ip: str):
    """Mode démo rapide - toutes les attaques en rafale"""
    print(c("cyan", "\n  [►] MODE DÉMO - Rafale d'attaques toutes catégories"))
    
    demo_events = [
        {"eventid": "cowrie.session.connect",    "src_ip": src_ip, "dest_port": 22,  "timestamp": ts()},
        {"eventid": "cowrie.login.failed",        "src_ip": src_ip, "dest_port": 22,  "timestamp": ts(), "username": "root", "password": "toor"},
        {"eventid": "cowrie.login.failed",        "src_ip": src_ip, "dest_port": 22,  "timestamp": ts(), "username": "admin", "password": "admin"},
        {"eventid": "cowrie.login.success",       "src_ip": src_ip, "dest_port": 22,  "timestamp": ts(), "username": "root", "password": "password123"},
        {"eventid": "cowrie.command.input",       "src_ip": src_ip, "dest_port": 22,  "timestamp": ts(), "input": "cat /etc/passwd"},
        {"eventid": "cowrie.session.file_download","src_ip": src_ip, "dest_port": 80,  "timestamp": ts(), "url": "http://evil.ru/malware.sh"},
        {"eventid": "conpot.modbus.request",      "src_ip": src_ip, "dest_port": 502, "timestamp": ts()},
        {"eventid": "conpot.s7comm.request",      "src_ip": src_ip, "dest_port": 102, "timestamp": ts()},
        {"eventid": "conpot.http.request",        "src_ip": src_ip, "dest_port": 80,  "timestamp": ts()},
        {"eventid": "cowrie.client.fingerprint",  "src_ip": src_ip, "dest_port": 22,  "timestamp": ts()},
        {"eventid": "cowrie.direct-tcpip.request","src_ip": src_ip, "dest_port": 8080,"timestamp": ts()},
        {"eventid": "conpot.enip.request",        "src_ip": src_ip, "dest_port": 44818,"timestamp": ts()},
    ]
    
    total = 0
    for i, event in enumerate(demo_events):
        ok = send_event(url, event)
        status = c("green", "✓ dashboard mis à jour") if ok else c("red", "✗ échec envoi")
        evt = event["eventid"]
        print(f"  [{i+1:2d}] {c('cyan', evt):48s}  {status}")
        if ok:
            total += 1
        time.sleep(0.4)
    
    print(c("green", f"\n  [✓] {total}/{len(demo_events)} événements ingérés avec succès !"))

# ── Main ─────────────────────────────────────────────────────────

def main():
    global MY_IP
    
    banner()
    
    parser = argparse.ArgumentParser(
        description="ThreatBoard Kali Attack Forwarder",
        formatter_class=argparse.RawDescriptionHelpFormatter,
        epilog="""
Modes disponibles:
  ssh    SSH bruteforce RÉEL sur Cowrie (hydra) → apparaît sur dashboard
  scan   Port scan RÉEL nmap sur Cowrie → apparaît sur dashboard
  http   HTTP flood sur Cowrie
  ics    Attaques ICS/SCADA via API (ingest direct)
  demo   Ingest direct sans vrai honeypot (pour test rapide)
  full   ssh + scan + http enchaînés
        """
    )
    parser.add_argument("--target",   default=THREATBOARD_IP,  help=f"IP du serveur ThreatBoard Windows (défaut: {THREATBOARD_IP})")
    parser.add_argument("--port",     default=THREATBOARD_PORT, type=int, help=f"Port Laravel (défaut: {THREATBOARD_PORT})")
    parser.add_argument("--cowrie",   default=COWRIE_IP,        help=f"IP du honeypot Ubuntu/Cowrie (défaut: {COWRIE_IP})")
    parser.add_argument("--ssh-port", default=COWRIE_SSH_PORT,  type=int, help=f"Port SSH de Cowrie (défaut: {COWRIE_SSH_PORT})")
    parser.add_argument("--mode",     default="ssh",  choices=["demo","ssh","scan","http","ics","full"],
                        help="Type d'attaque (défaut: ssh)")
    parser.add_argument("--src-ip",   default="",      help="IP source à usurper dans les logs")
    parser.add_argument("--count",    default=10,      type=int, help="Nombre d'événements SSH (défaut: 10)")
    parser.add_argument("--loop",     action="store_true",       help="Répéter en boucle")
    
    args = parser.parse_args()
    
    MY_IP = get_my_ip()
    src_ip = args.src_ip if args.src_ip else MY_IP
    victim_ip = args.cowrie
    
    # Mettre à jour le port SSH global
    global COWRIE_SSH_PORT
    COWRIE_SSH_PORT = args.ssh_port
    
    target_url = f"http://{args.target}:{args.port}{API_PATH}"
    
    print(c("white", f"  [*] Dashboard ThreatBoard : {c('green', f'http://{args.target}:{args.port}/')}"))
    print(c("white", f"  [*] API Ingest            : {c('cyan', target_url)}"))
    print(c("white", f"  [*] Honeypot Cowrie       : {c('yellow', f'{victim_ip}:{COWRIE_SSH_PORT}')}"))
    print(c("white", f"  [*] IP source (Kali)      : {c('red', src_ip)}"))
    print(c("white", f"  [*] Mode d'attaque        : {c('red', args.mode.upper())}"))
    print()
    
    # Test de connexion au ThreatBoard
    print(c("cyan", "  [*] Test de connexion au ThreatBoard..."))
    try:
        r = requests.get(f"http://{args.target}:{args.port}/api/stats", timeout=5)
        print(c("green", f"  [✓] ThreatBoard accessible ! (HTTP {r.status_code})"))
    except Exception as e:
        print(c("red", f"  [✗] Impossible de joindre le ThreatBoard → {e}"))
        print(c("yellow", f"  [!] Vérifiez que Laravel tourne sur {args.target}:{args.port}"))
        sys.exit(1)
    
    # Test de connectivité vers Cowrie (modes réels)
    if args.mode in ["ssh", "scan", "full"]:
        print(c("cyan", f"  [*] Test de connexion au honeypot Cowrie ({victim_ip}:{COWRIE_SSH_PORT})..."))
        try:
            import socket
            s = socket.create_connection((victim_ip, COWRIE_SSH_PORT), timeout=3)
            s.close()
            print(c("green", f"  [✓] Cowrie accessible sur {victim_ip}:{COWRIE_SSH_PORT} !"))
        except Exception as e:
            print(c("yellow", f"  [!] Port {COWRIE_SSH_PORT} inaccessible sur {victim_ip}: {e}"))
            print(c("yellow", f"  [!] Essaie --ssh-port 22 si Cowrie n'est pas en Docker"))
    
    print()
    
    def run_attack():
        if args.mode == "demo":
            attack_demo(target_url, src_ip)
        elif args.mode == "ssh":
            attack_ssh_bruteforce(target_url, victim_ip, src_ip, args.count)
        elif args.mode == "scan":
            attack_port_scan(target_url, victim_ip, src_ip)
        elif args.mode == "http":
            attack_http_flood(target_url, victim_ip, src_ip)
        elif args.mode == "ics":
            attack_ics_scada(target_url, src_ip)
        elif args.mode == "full":
            attack_ssh_bruteforce(target_url, victim_ip, src_ip, 6)
            time.sleep(2)
            attack_port_scan(target_url, victim_ip, src_ip)
            time.sleep(1)
            attack_http_flood(target_url, victim_ip, src_ip, 5)
            time.sleep(1)
            attack_ics_scada(target_url, src_ip)
    
    if args.loop:
        print(c("yellow", "  [*] Mode boucle activé (Ctrl+C pour arrêter)\n"))
        iteration = 1
        while True:
            print(c("bold", f"\n  ═══ Itération #{iteration} ═══"))
            run_attack()
            print(c("cyan", "\n  [*] Pause 30s avant la prochaine vague..."))
            time.sleep(30)
            iteration += 1
    else:
        run_attack()
    
    print(c("green", "\n  [✓] Attaque terminée. Vérifiez le dashboard !"))
    print(c("white", f"  [→] http://{args.target}:{args.port}/\n"))

if __name__ == "__main__":
    main()
