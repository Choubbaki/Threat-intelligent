"""
ThreatBoard Output Plugin for Cowrie Honeypot
==============================================
Automatically ships Cowrie events to ThreatBoard in real-time.

Installation:
    1. Copy this file to $COWRIE_HOME/src/cowrie/output/threatboard.py
    2. Add [output_threatboard] section to cowrie.cfg (see below)
    3. Restart Cowrie: docker restart <container_name>

cowrie.cfg section to add:
    [output_threatboard]
    enabled = true
    url = http://10.0.2.2:8000/api/ingest
    api_key = 392c69bb1dea331defca92c3c5b29757797e52077da5171838abeb
    batch_size = 10
    flush_interval = 5
"""

from __future__ import annotations

import json
import threading
import time
from typing import Any

from twisted.internet import threads
from twisted.python import log

import cowrie.core.output as output
from cowrie.core.config import CowrieConfig

try:
    import requests
    HAS_REQUESTS = True
except ImportError:
    HAS_REQUESTS = False


# Events to ship to ThreatBoard (others are ignored)
TRACKED_EVENTS = {
    'cowrie.login.failed',
    'cowrie.login.success',
    'cowrie.command.input',
    'cowrie.command.failed',
    'cowrie.session.connect',
    'cowrie.session.closed',
    'cowrie.session.file_download',
    'cowrie.session.file_upload',
    'cowrie.client.fingerprint',
    'cowrie.client.version',
    'cowrie.direct-tcpip.request',
    'cowrie.direct-tcpip.data',
}


class Output(output.Output):
    """
    Cowrie output plugin that ships events to ThreatBoard.
    Batches events and flushes every `flush_interval` seconds
    or when `batch_size` events accumulate.
    """

    def start(self) -> None:
        if not HAS_REQUESTS:
            log.msg("ThreatBoard: 'requests' library not found. Install with: pip install requests")
            self.enabled = False
            return

        self.url        = CowrieConfig.get('output_threatboard', 'url',
                                           fallback='http://10.0.2.2:8000/api/ingest')
        self.api_key    = CowrieConfig.get('output_threatboard', 'api_key',    fallback='')
        self.batch_size = CowrieConfig.getint('output_threatboard', 'batch_size',
                                              fallback=10)
        self.flush_interval = CowrieConfig.getfloat('output_threatboard', 'flush_interval',
                                                    fallback=5.0)

        self._queue: list[dict] = []
        self._lock = threading.Lock()
        self._stop_event = threading.Event()

        # Background flush thread
        self._flush_thread = threading.Thread(
            target=self._flush_loop, daemon=True, name='threatboard-flush'
        )
        self._flush_thread.start()

        log.msg(f"ThreatBoard output plugin started → {self.url}")

    def stop(self) -> None:
        if hasattr(self, '_stop_event'):
            self._stop_event.set()
            self._flush(force=True)

    def write(self, event: dict[str, Any]) -> None:
        event_id = event.get('eventid', '')

        if event_id not in TRACKED_EVENTS:
            return

        # Only keep the fields ThreatBoard needs
        payload = {
            'eventid':   event_id,
            'timestamp': event.get('timestamp', ''),
            'src_ip':    event.get('src_ip', ''),
            'dest_port': event.get('dst_port', event.get('dest_port', 22)),
            'username':  event.get('username', ''),
            'password':  event.get('password', ''),
            'input':     event.get('input', ''),
            'session':   event.get('session', ''),
            'sensor':    event.get('sensor', 'cowrie'),
        }

        with self._lock:
            self._queue.append(payload)
            should_flush = len(self._queue) >= self.batch_size

        if should_flush:
            threads.deferToThread(self._flush)

    # ── Internal ────────────────────────────────────────────────

    def _flush_loop(self) -> None:
        """Periodically flush the event queue."""
        while not self._stop_event.is_set():
            time.sleep(self.flush_interval)
            self._flush()

    def _flush(self, force: bool = False) -> None:
        with self._lock:
            if not self._queue:
                return
            batch = self._queue.copy()
            self._queue.clear()

        try:
            response = requests.post(
                self.url,
                json=batch,
                headers={
                    'Content-Type':  'application/json',
                    'Accept':        'application/json',
                    'X-Ingest-Key':  self.api_key,
                },
                timeout=8,
            )

            if response.status_code == 201:
                data = response.json()
                log.msg(f"ThreatBoard: shipped {data.get('ingested', 0)}/{len(batch)} events")
            elif response.status_code == 401:
                log.msg("ThreatBoard: authentication failed — check api_key in cowrie.cfg")
            else:
                log.msg(f"ThreatBoard: unexpected response {response.status_code}: {response.text[:200]}")

        except requests.exceptions.ConnectionError:
            log.msg(f"ThreatBoard: cannot reach {self.url} — check host/port and that ThreatBoard is running")
            # Re-queue events so they're not lost
            with self._lock:
                self._queue = batch + self._queue
        except Exception as exc:
            log.msg(f"ThreatBoard flush error: {exc}")
