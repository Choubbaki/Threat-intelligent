# ThreatBoard × Cowrie — Guide d'intégration

## Architecture

```
[Attaquant Internet]
        │ SSH brute force, scans...
        ▼
[Cowrie Docker Container - VM NAT]
        │ Output plugin / log_shipper.py
        │ POST /api/ingest
        ▼
[ThreatBoard - Windows Host : 0.0.0.0:8000]
        │ ip-api.com géolocalisation
        │ SQLite
        ▼
[Dashboard Live - http://127.0.0.1:8000]
```

## Informations de connexion

| Paramètre | Valeur |
|---|---|
| ThreatBoard URL (depuis VM) | `http://10.0.2.2:8000` |
| API Endpoint | `POST /api/ingest` |
| Header auth | `X-Ingest-Key` |
| API Key | `392c69bb1dea331defca92c3c5b29757797e52077da5171838abeb` |

---

## Méthode 1 : Plugin Output Cowrie (recommandée)

### Étape 1 — Copier le plugin dans le container

```bash
# Depuis ta VM, dans le dossier où tu as cet intégration
docker cp threatboard.py <nom_container_cowrie>:/cowrie/cowrie/output/threatboard.py
```

> Pour connaître le nom du container : `docker ps`

### Étape 2 — Modifier cowrie.cfg

```bash
docker exec -it <nom_container_cowrie> bash
# Dans le container :
cat >> /cowrie/etc/cowrie.cfg << 'EOF'

[output_threatboard]
enabled = true
url = http://10.0.2.2:8000/api/ingest
api_key = 392c69bb1dea331defca92c3c5b29757797e52077da5171838abeb
batch_size = 10
flush_interval = 5
EOF
exit
```

### Étape 3 — Installer requests dans le container

```bash
docker exec <nom_container_cowrie> pip install requests
```

### Étape 4 — Redémarrer Cowrie

```bash
docker restart <nom_container_cowrie>
```

### Étape 5 — Vérifier les logs Cowrie

```bash
docker logs -f <nom_container_cowrie>
# Tu dois voir : "ThreatBoard output plugin started → http://10.0.2.2:8000/api/ingest"
```

---

## Méthode 2 : Log Shipper (si tu ne peux pas modifier Cowrie)

Plus simple — pas besoin de modifier Cowrie.

```bash
# Copier le script dans le container
docker cp log_shipper.py <nom_container_cowrie>:/cowrie/log_shipper.py

# Installer requests
docker exec <nom_container_cowrie> pip install requests

# Lancer en arrière-plan dans le container
docker exec -d <nom_container_cowrie> python3 /cowrie/log_shipper.py

# Voir les logs
docker exec <nom_container_cowrie> cat /tmp/threatboard_shipper.log
```

---

## Test de l'endpoint depuis la VM

```bash
# Dans la VM (ou le container) — teste la connectivité
curl -X POST http://10.0.2.2:8000/api/ingest \
  -H "Content-Type: application/json" \
  -H "X-Ingest-Key: 392c69bb1dea331defca92c3c5b29757797e52077da5171838abeb" \
  -d '[{"eventid":"cowrie.login.failed","timestamp":"2026-04-25T22:00:00Z","src_ip":"218.92.0.56","username":"root","password":"test","session":"abc","sensor":"cowrie","dst_port":22}]'

# Réponse attendue :
# {"ingested":1,"attacks":[{...}]}
```

---

## Mapping des événements Cowrie → ThreatBoard

| Cowrie eventid | Type | Sévérité |
|---|---|---|
| `cowrie.login.failed` | ssh_bruteforce | medium |
| `cowrie.login.success` | ssh_bruteforce | **critical** |
| `cowrie.command.input` | ssh_bruteforce | high |
| `cowrie.command.failed` | ssh_bruteforce | medium |
| `cowrie.session.connect` | port_scan | low |
| `cowrie.session.file_download` | http_flood | high |
| `cowrie.session.file_upload` | http_flood | critical |
| `cowrie.client.fingerprint` | port_scan | low |
| `cowrie.client.version` | port_scan | medium |
| `cowrie.direct-tcpip.request` | port_scan | medium |

---

## Dépannage

| Problème | Solution |
|---|---|
| `Connection refused` | Vérifie que ThreatBoard tourne avec `--host=0.0.0.0` |
| `401 Unauthorized` | Vérifie la clé API dans cowrie.cfg et dans `.env` |
| Pas de logs dans ThreatBoard | Les IPs privées (192.168.x.x, 10.x.x.x) sont filtrées automatiquement |
| `requests not found` | `pip install requests` dans le container |

## Port Forwarding VirtualBox NAT (si besoin)

Si la VM ne peut pas atteindre `10.0.2.2:8000`, ajoute une règle dans VirtualBox :

```
VirtualBox > VM > Settings > Network > NAT > Port Forwarding
Name:     ThreatBoard
Protocol: TCP
Host IP:  127.0.0.1
Host Port: 8000
Guest IP: (vide)
Guest Port: 8000
```

Ensuite utilise `http://10.0.2.2:8000` dans le plugin.
