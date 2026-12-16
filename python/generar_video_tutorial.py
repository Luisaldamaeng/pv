#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""
Generador automatico de video tutorial (.mp4) para el modulo de Cajeros y Caja.

Recorre la aplicacion web real en Microsoft Edge/Chrome mediante Playwright
siguiendo las secciones de frontend/helpcajeros.html, genera narracion en
espanol (Edge TTS con respaldo offline de Windows SAPI) y ensambla el video
final en docs/tutorial_caja_cajeros.mp4 usando FFmpeg.

Uso:
    python python/generar_video_tutorial.py
    python python/generar_video_tutorial.py --base-url http://localhost/PV --output docs/tutorial_caja_cajeros.mp4
"""

import argparse
import asyncio
import json
import os
import re
import shutil
import subprocess
import sys
import tempfile
import time
import wave
from pathlib import Path
from urllib.parse import parse_qs, urlparse

import imageio_ffmpeg
from playwright.sync_api import sync_playwright

try:
    import edge_tts
except ImportError:
    edge_tts = None


ROOT_DIR = Path(__file__).resolve().parent.parent
DEFAULT_BASE_URL = "http://localhost/PV"
DEFAULT_OUTPUT = ROOT_DIR / "docs" / "tutorial_caja_cajeros.mp4"


class DemoState:
    """Estado simulado en memoria para grabar el tutorial sin alterar la BD real."""

    def __init__(self):
        self.cajeros = [
            {
                "id": 1,
                "nombre": "Luis Aldama",
                "activo": 1,
                "caja_abierta": 0,
                "fecha_alta": "2026-12-01 08:00:00",
            },
            {
                "id": 2,
                "nombre": "Maria Gomez",
                "activo": 1,
                "caja_abierta": 0,
                "fecha_alta": "2026-12-05 09:30:00",
            },
        ]
        self.next_cajero_id = 3
        self.pins = {1: "1111", 2: "2222"}
        self.identificado_id = 0
        self.identificado_nombre = ""
        self.turno_abierto = None
        self.turnos_cerrados = []
        self.next_turno_id = 101
        self.movimientos = []
        self.facturas = []
        self.next_movifact = 9001
        self.next_boleta = 610

    def handle_route(self, route):
        url = route.request.url
        parsed = urlparse(url)
        path = parsed.path
        qs = parse_qs(parsed.query)

        body_data = {}
        if route.request.method == "POST":
            raw = route.request.post_data or ""
            if raw.strip().startswith("{"):
                try:
                    body_data = json.loads(raw)
                except json.JSONDecodeError:
                    body_data = {}

        if path.endswith("/backend/cajeros_api.php"):
            return self._handle_cajeros(route, qs, body_data)
        if path.endswith("/backend/caja_api.php"):
            return self._handle_caja(route, qs, body_data)
        if path.endswith("/backend/caja_reportes.php"):
            return self._handle_reportes(route, qs)
        if path.endswith("/backend/guardar_factura.php"):
            return self._handle_guardar_factura(route, body_data)
        if path.endswith("/backend/registrar_pago.php"):
            return self._handle_registrar_pago(route, body_data)
        return route.continue_()

    def _json(self, route, payload):
        route.fulfill(
            status=200,
            content_type="application/json; charset=utf-8",
            body=json.dumps(payload, ensure_ascii=False),
        )

    def _handle_cajeros(self, route, qs, body):
        accion = qs.get("accion", [body.get("accion", "")])[0]
        if accion == "listar":
            solo_activos = qs.get("solo_activos", ["0"])[0] == "1"
            lista = [c for c in self.cajeros if (not solo_activos or c["activo"] == 1)]
            return self._json(route, {"success": True, "data": lista})
        if accion == "crear":
            nombre = str(body.get("nombre", "")).strip()
            pin = str(body.get("pin", "")).strip()
            cid = self.next_cajero_id
            self.next_cajero_id += 1
            self.cajeros.append(
                {
                    "id": cid,
                    "nombre": nombre,
                    "activo": 1,
                    "caja_abierta": 0,
                    "fecha_alta": "2026-12-13 10:00:00",
                }
            )
            self.pins[cid] = pin
            return self._json(route, {"success": True, "message": "Cajero creado", "id": cid})
        if accion == "editar":
            cid = int(body.get("id", 0))
            for c in self.cajeros:
                if c["id"] == cid:
                    c["nombre"] = str(body.get("nombre", c["nombre"])).strip()
                    if body.get("pin"):
                        self.pins[cid] = str(body["pin"])
                    break
            return self._json(route, {"success": True, "message": "Cajero actualizado"})
        if accion == "cambiar_estado":
            cid = int(body.get("id", 0))
            activo = int(body.get("activo", 1))
            for c in self.cajeros:
                if c["id"] == cid:
                    c["activo"] = activo
                    break
            return self._json(route, {"success": True, "message": "Estado actualizado"})
        return self._json(route, {"success": False, "message": "Accion no soportada"})

    def _handle_caja(self, route, qs, body):
        accion = qs.get("accion", [body.get("accion", "")])[0]
        if accion == "identificar":
            cid = int(body.get("id_cajero", 0))
            pin = str(body.get("pin", "")).strip()
            cajero = next((c for c in self.cajeros if c["id"] == cid), None)
            if not cajero or self.pins.get(cid) != pin:
                return self._json(route, {"success": False, "message": "PIN incorrecto"})
            self.identificado_id = cid
            self.identificado_nombre = cajero["nombre"]
            return self._json(
                route,
                {
                    "success": True,
                    "message": "Cajero identificado",
                    "cajero": {"id": cid, "nombre": cajero["nombre"]},
                },
            )

        if accion == "abrir":
            fondo = float(body.get("fondo_inicial", 0))
            tid = self.next_turno_id
            self.next_turno_id += 1
            self.movimientos = []
            self.facturas = []
            self.turno_abierto = {
                "id": tid,
                "id_cajero": self.identificado_id,
                "nombre": self.identificado_nombre,
                "fondo_inicial": fondo,
                "fecha_apertura": "2026-12-13 08:30:00",
                "estado": "ABIERTA",
            }
            for c in self.cajeros:
                if c["id"] == self.identificado_id:
                    c["caja_abierta"] = 1
            return self._json(
                route,
                {
                    "success": True,
                    "message": "Caja abierta",
                    "id_apertura": tid,
                    "fondo_inicial": fondo,
                    "fecha_apertura": self.turno_abierto["fecha_apertura"],
                },
            )

        if accion in ("estado", "predeterminado"):
            if self.turno_abierto:
                ventas_turno = sum(f["total"] for f in self.facturas)
                ventas_efectivo = sum(f["efectivo"] for f in self.facturas)
                sesion = dict(self.turno_abierto)
                sesion["ventas_turno"] = ventas_turno
                sesion["ventas_efectivo"] = ventas_efectivo
                sesion["facturas_turno"] = len(self.facturas)
                return self._json(
                    route,
                    {
                        "success": True,
                        "caja_abierta": True,
                        "es_mia": True,
                        "sesion_abierta": sesion,
                        "cajero": {
                            "id": self.identificado_id,
                            "nombre": self.identificado_nombre,
                        },
                    },
                )
            return self._json(
                route,
                {
                    "success": True,
                    "caja_abierta": False,
                    "es_mia": False,
                    "sesion_abierta": None,
                    "cajero": (
                        {"id": self.identificado_id, "nombre": self.identificado_nombre}
                        if self.identificado_id
                        else None
                    ),
                },
            )

        if accion == "movimientos":
            tot_ing = sum(m["monto"] for m in self.movimientos if m["tipo"] == "INGRESO")
            tot_egr = sum(m["monto"] for m in self.movimientos if m["tipo"] == "EGRESO")
            return self._json(
                route,
                {
                    "success": True,
                    "data": list(reversed(self.movimientos)),
                    "total_ingresos": tot_ing,
                    "total_egresos": tot_egr,
                },
            )

        if accion == "movimiento":
            tipo = str(body.get("tipo", "EGRESO")).upper()
            monto = float(body.get("monto", 0))
            concepto = str(body.get("concepto", "")).strip()
            self.movimientos.append(
                {
                    "fecha": "2026-12-13 11:15:00",
                    "tipo": tipo,
                    "concepto": concepto,
                    "monto": monto,
                }
            )
            return self._json(route, {"success": True, "message": "Movimiento registrado"})

        if accion == "cerrar":
            contado = float(body.get("contado_cierre", 0))
            t = self.turno_abierto
            tot_ing = sum(m["monto"] for m in self.movimientos if m["tipo"] == "INGRESO")
            tot_egr = sum(m["monto"] for m in self.movimientos if m["tipo"] == "EGRESO")
            ventas_ef = sum(f["efectivo"] for f in self.facturas)
            ventas_tot = sum(f["total"] for f in self.facturas)
            esperado = t["fondo_inicial"] + tot_ing + ventas_ef - tot_egr
            dif = contado - esperado
            estado_arq = "cuadrado" if dif == 0 else ("faltante" if dif < 0 else "sobrante")

            cerrado = {
                "id": t["id"],
                "id_cajero": t["id_cajero"],
                "nombre": t["nombre"],
                "fecha_apertura": t["fecha_apertura"],
                "fecha_cierre": "2026-12-13 18:00:00",
                "estado": "CERRADA",
                "fondo_inicial": t["fondo_inicial"],
                "ventas": ventas_tot,
                "efectivo": ventas_ef,
                "otros": ventas_tot - ventas_ef,
                "egresos": tot_egr,
                "esperado_cierre": esperado,
                "contado_cierre": contado,
                "diferencia": dif,
                "facturas": len(self.facturas),
            }
            self.turnos_cerrados.insert(0, cerrado)
            for c in self.cajeros:
                c["caja_abierta"] = 0
            self.turno_abierto = None
            return self._json(
                route,
                {
                    "success": True,
                    "message": "Caja cerrada",
                    "esperado_cierre": esperado,
                    "contado_cierre": contado,
                    "diferencia": dif,
                    "estado_arqueo": estado_arq,
                },
            )

        return self._json(route, {"success": False, "message": "Accion desconocida"})

    def _handle_guardar_factura(self, route, body):
        items = body.get("items", [])
        total = sum(round(float(it.get("total", 0))) for it in items)
        movifact = self.next_movifact
        self.next_movifact += 1
        boleta = str(self.next_boleta).zfill(6)
        self.next_boleta += 1
        self.facturas.append(
            {
                "movifact": movifact,
                "boleta": boleta,
                "total": total,
                "efectivo": 0,
                "otros": 0,
            }
        )
        return self._json(
            route,
            {
                "success": True,
                "message": "Factura guardada correctamente",
                "movifact": movifact,
                "boleta": boleta,
                "serie": "001",
                "timbrado": "12345678",
                "total": total,
                "cedula": "",
                "ruc": "",
            },
        )

    def _handle_registrar_pago(self, route, body):
        movifact = int(body.get("movifact", 0))
        monto = float(body.get("monto", 0))
        metodo = str(body.get("metodo", body.get("forma_pago", "EFECTIVO"))).upper()
        for f in self.facturas:
            if f["movifact"] == movifact:
                if "EFECT" in metodo or metodo == "":
                    f["efectivo"] += min(monto, f["total"])
                else:
                    f["otros"] += min(monto, f["total"])
                break
        return self._json(route, {"success": True, "message": "Pago registrado", "saldo": 0})

    def _handle_reportes(self, route, qs):
        accion = qs.get("accion", ["por_cajero"])[0]
        hoy = time.strftime("%Y-%m-%d")
        turnos = list(self.turnos_cerrados)
        if self.turno_abierto:
            t = self.turno_abierto
            tot_egr = sum(m["monto"] for m in self.movimientos if m["tipo"] == "EGRESO")
            ventas_tot = sum(f["total"] for f in self.facturas)
            ventas_ef = sum(f["efectivo"] for f in self.facturas)
            turnos.insert(
                0,
                {
                    "id": t["id"],
                    "id_cajero": t["id_cajero"],
                    "nombre": t["nombre"],
                    "fecha_apertura": t["fecha_apertura"],
                    "fecha_cierre": None,
                    "estado": "ABIERTA",
                    "fondo_inicial": t["fondo_inicial"],
                    "ventas": ventas_tot,
                    "efectivo": ventas_ef,
                    "otros": ventas_tot - ventas_ef,
                    "egresos": tot_egr,
                    "esperado_cierre": None,
                    "contado_cierre": None,
                    "diferencia": None,
                    "facturas": len(self.facturas),
                },
            )

        if accion == "por_cajero":
            por_caj = {}
            for t in turnos:
                key = t["nombre"]
                row = por_caj.setdefault(
                    key, {"nombre": key, "facturas": 0, "total": 0, "efectivo": 0, "otros": 0}
                )
                row["facturas"] += t["facturas"]
                row["total"] += t["ventas"]
                row["efectivo"] += t["efectivo"]
                row["otros"] += t["otros"]
            data = sorted(por_caj.values(), key=lambda x: x["total"], reverse=True)
            totales = {
                "facturas": sum(r["facturas"] for r in data),
                "total": sum(r["total"] for r in data),
                "efectivo": sum(r["efectivo"] for r in data),
                "otros": sum(r["otros"] for r in data),
            }
            return self._json(
                route,
                {
                    "success": True,
                    "data": data,
                    "totales": totales,
                    "rango": {"desde": hoy, "hasta": hoy},
                },
            )

        if accion == "por_turno":
            return self._json(
                route,
                {
                    "success": True,
                    "data": turnos,
                    "rango": {"desde": hoy, "hasta": hoy},
                },
            )
        return self._json(route, {"success": False, "message": "Accion desconocida"})


def inject_overlay(page, titulo: str, subtitulo: str):
    """Inyecta una barra de subtitulos y resaltado visual de clics para el video."""
    page.evaluate(
        """({titulo, subtitulo}) => {
            let box = document.getElementById('__tutorial_overlay__');
            if (!box) {
                box = document.createElement('div');
                box.id = '__tutorial_overlay__';
                box.style.cssText = [
                    'position:fixed',
                    'left:50%',
                    'bottom:18px',
                    'transform:translateX(-50%)',
                    'z-index:2147483647',
                    'background:rgba(15,23,42,0.92)',
                    'color:#ffffff',
                    'padding:12px 22px',
                    'border-radius:12px',
                    'border:1px solid rgba(255,255,255,0.2)',
                    'box-shadow:0 10px 30px rgba(0,0,0,0.35)',
                    'font-family:Inter,Segoe UI,sans-serif',
                    'max-width:86%',
                    'text-align:center',
                    'pointer-events:none'
                ].join(';');
                document.body.appendChild(box);
            }
            box.innerHTML = '<div style="font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#60a5fa;margin-bottom:4px;"></div>'
                          + '<div style="font-size:16px;font-weight:500;line-height:1.35;"></div>';
            box.children[0].textContent = titulo;
            box.children[1].textContent = subtitulo;

            if (!document.getElementById('__tutorial_style__')) {
                const st = document.createElement('style');
                st.id = '__tutorial_style__';
                st.textContent = '@keyframes __tutPulse{0%{box-shadow:0 0 0 0 rgba(37,99,235,.75)}70%{box-shadow:0 0 0 12px rgba(37,99,235,0)}100%{box-shadow:0 0 0 0 rgba(37,99,235,0)}} .__tut-focus__{outline:3px solid #2563eb !important;animation:__tutPulse 1s ease-out 2;}';
                document.head.appendChild(st);
            }
        }""",
        {"titulo": titulo, "subtitulo": subtitulo},
    )


def highlight_and_click(page, selector: str, pause_before: float = 0.45):
    loc = page.locator(selector).first
    loc.scroll_into_view_if_needed()
    loc.evaluate("el => el.classList.add('__tut-focus__')")
    time.sleep(pause_before)
    loc.click()
    time.sleep(0.25)


def highlight_and_type(page, selector: str, text: str, delay_ms: int = 55):
    loc = page.locator(selector).first
    loc.scroll_into_view_if_needed()
    loc.evaluate("el => el.classList.add('__tut-focus__')")
    loc.click()
    loc.fill("")
    loc.type(text, delay=delay_ms)
    time.sleep(0.3)


def generate_audio_edge_tts(text: str, out_path: Path, voice: str) -> bool:
    if edge_tts is None:
        return False
    try:
        async def _run():
            comm = edge_tts.Communicate(text, voice)
            await comm.save(str(out_path))

        asyncio.run(_run())
        return out_path.exists() and out_path.stat().st_size > 500
    except Exception:
        return False


def generate_audio_sapi(text: str, out_wav: Path, voice_name: str = "Microsoft Helena Desktop") -> bool:
    """Genera audio WAV offline usando Windows System.Speech.Synthesis."""
    ps_script = f"""
Add-Type -AssemblyName System.Speech
$synth = New-Object System.Speech.Synthesis.SpeechSynthesizer
try {{ $synth.SelectVoice("{voice_name}") }} catch {{}}
$synth.Rate = 1
$synth.SetOutputToWaveFile("{str(out_wav).replace('"', '`"')}")
$synth.Speak(@'
{text}
'@)
$synth.Dispose()
"""
    r = subprocess.run(
        ["powershell", "-NoProfile", "-Command", ps_script],
        capture_output=True,
        text=True,
    )
    return r.returncode == 0 and out_wav.exists() and out_wav.stat().st_size > 500


def get_media_duration(ffmpeg_exe: str, media_path: Path) -> float:
    if media_path.suffix.lower() == ".wav":
        with wave.open(str(media_path), "rb") as w:
            return w.getnframes() / float(w.getframerate())
    r = subprocess.run(
        [ffmpeg_exe, "-i", str(media_path)],
        capture_output=True,
        text=True,
        encoding="utf-8",
        errors="ignore",
    )
    m = re.search(r"Duration:\s*(\d+):(\d+):(\d+(?:\.\d+)?)", r.stderr or "")
    if not m:
        return 6.0
    h, mn, s = int(m.group(1)), int(m.group(2)), float(m.group(3))
    return h * 3600 + mn * 60 + s


def build_narration(text: str, work_dir: Path, idx: int, voice: str, offline_tts: bool, ffmpeg_exe: str):
    if not offline_tts:
        mp3_path = work_dir / f"audio_{idx:02d}.mp3"
        if generate_audio_edge_tts(text, mp3_path, voice):
            return mp3_path, get_media_duration(ffmpeg_exe, mp3_path), "edge-tts"
    wav_path = work_dir / f"audio_{idx:02d}.wav"
    if generate_audio_sapi(text, wav_path):
        return wav_path, get_media_duration(ffmpeg_exe, wav_path), "windows-sapi"
    raise RuntimeError(f"No se pudo generar narracion para la escena {idx}")


def launch_browser(p):
    for channel in ("msedge", "chrome"):
        try:
            return p.chromium.launch(channel=channel, headless=True)
        except Exception:
            continue
    return p.chromium.launch(headless=True)


def run_scenes(base_url: str, work_dir: Path, voice: str, offline_tts: bool, ffmpeg_exe: str):
    state = DemoState()

    scenes = [
        {
            "titulo": "1. Flujo General del Modulo",
            "subtitulo": "Guia paso a paso: Cajeros, Apertura con PIN, Ventas, Movimientos, Arqueo y Reportes.",
            "narracion": (
                "Bienvenido al tutorial del modulo de Cajeros y Caja. "
                "El sistema sigue un flujo ordenado: primero damos de alta al cajero con su PIN, "
                "luego abrimos caja, registramos ventas y movimientos del turno, "
                "cerramos con arqueo fisico y consultamos los reportes."
            ),
            "actions": lambda page: (
                page.goto(f"{base_url}/frontend/menu.html", wait_until="networkidle"),
                inject_overlay(
                    page,
                    "1. Menu Principal y Guia de Ayuda",
                    "Vista general del sistema y acceso a Cajeros, Caja y Reportes.",
                ),
                time.sleep(2.2),
                page.goto(f"{base_url}/frontend/helpcajeros.html", wait_until="networkidle"),
                inject_overlay(
                    page,
                    "1. Flujo Diario (helpcajeros.html)",
                    "Alta de cajero -> Apertura con PIN -> Ventas -> Movimientos -> Arqueo -> Reportes.",
                ),
                time.sleep(2.5),
            ),
        },
        {
            "titulo": "2. Gestion de Cajeros",
            "subtitulo": "Crea cajeros activos y asignales un PIN secreto de 4 a 6 digitos.",
            "narracion": (
                "En la pantalla de Gestion de Cajeros hacemos clic en Nuevo Cajero, "
                "ingresamos el nombre Carlos Perez, definimos un PIN de cuatro digitos, "
                "lo confirmamos y guardamos. El PIN se almacena cifrado por seguridad."
            ),
            "actions": lambda page: (
                page.goto(f"{base_url}/frontend/cajeros.html", wait_until="networkidle"),
                inject_overlay(
                    page,
                    "2. Gestion de Cajeros (cajeros.html)",
                    "Haz clic en '+ Nuevo Cajero' para registrar un operador.",
                ),
                time.sleep(1.0),
                highlight_and_click(page, "#btnNuevo"),
                inject_overlay(
                    page,
                    "2. Alta de Cajero",
                    "Ingresa el nombre y un PIN numerico de 4 a 6 digitos.",
                ),
                highlight_and_type(page, "#nombre", "Carlos Perez"),
                highlight_and_type(page, "#pin", "1234"),
                highlight_and_type(page, "#pinConfirm", "1234"),
                highlight_and_click(page, "#btnGuardar"),
                time.sleep(1.8),
            ),
        },
        {
            "titulo": "3. Apertura de Caja con PIN",
            "subtitulo": "Selecciona el cajero activo, ingresa su PIN y el fondo inicial en guaranies.",
            "narracion": (
                "Para iniciar el turno vamos a Caja, seleccionamos a Carlos Perez, "
                "escribimos su PIN, cargamos un fondo inicial de cincuenta mil guaranies "
                "y presionamos Abrir Caja. A partir de aqui el sistema habilita la facturacion."
            ),
            "actions": lambda page: (
                page.goto(f"{base_url}/frontend/caja.html", wait_until="networkidle"),
                inject_overlay(
                    page,
                    "3. Apertura de Caja (caja.html)",
                    "Selecciona el cajero, escribe su PIN y el fondo inicial del cajon.",
                ),
                time.sleep(1.0),
                page.select_option("#cajero", label="Carlos Perez"),
                time.sleep(0.5),
                highlight_and_type(page, "#pin", "1234"),
                highlight_and_type(page, "#fondo", "50000"),
                highlight_and_click(page, "#btnAbrir"),
                time.sleep(2.0),
            ),
        },
        {
            "titulo": "4. Ventas del Turno en Facturacion",
            "subtitulo": "Cada factura queda asignada automaticamente al cajero y turno abierto.",
            "narracion": (
                "En Facturacion vemos arriba el cajero y turno activo. "
                "Buscamos un producto, agregamos dos unidades y registramos la venta en efectivo. "
                "El monto se suma de inmediato al efectivo esperado de la caja."
            ),
            "actions": lambda page: _action_facturacion(page, base_url),
        },
        {
            "titulo": "5. Movimientos del Turno",
            "subtitulo": "Registra retiros o ingresos manuales para mantener cuadrado el cajon.",
            "narracion": (
                "De vuelta en Caja, podemos registrar retiros o ingresos manuales. "
                "Elegimos Retiro o Egreso, cargamos diez mil guaranies con el concepto "
                "Retiro a caja fuerte y guardamos. El efectivo esperado se actualiza al instante."
            ),
            "actions": lambda page: (
                page.goto(f"{base_url}/frontend/caja.html", wait_until="networkidle"),
                inject_overlay(
                    page,
                    "5. Movimientos del Turno (caja.html)",
                    "Registra egresos o ingresos manuales que afectan el efectivo esperado.",
                ),
                time.sleep(1.0),
                page.select_option("#movTipo", "EGRESO"),
                highlight_and_type(page, "#movMonto", "10000"),
                highlight_and_type(page, "#movConcepto", "Retiro a caja fuerte"),
                highlight_and_click(page, "#btnMov"),
                time.sleep(2.0),
            ),
        },
        {
            "titulo": "6. Cierre de Caja con Arqueo",
            "subtitulo": "Cuenta el efectivo fisico, ingresalo y verifica si el arqueo esta cuadrado.",
            "narracion": (
                "Al terminar el turno contamos el efectivo fisico de la caja. "
                "Ingresamos el monto contado igual al esperado, presionamos Cerrar Caja "
                "y confirmamos. El sistema muestra el resultado como Arqueo Cuadrado."
            ),
            "actions": lambda page: _action_cierre(page, base_url, state),
        },
        {
            "titulo": "7. Reportes de Caja",
            "subtitulo": "Consulta el resumen acumulado Por Cajero y el detalle Por Turno.",
            "narracion": (
                "Finalmente, en Reportes de Caja podemos revisar el total facturado "
                "y el desglose de efectivo por cajero, o cambiar a la pestana Por Turno "
                "para auditar apertura, cierre, egresos y diferencias de arqueo."
            ),
            "actions": lambda page: (
                page.goto(f"{base_url}/frontend/reportes_caja.html", wait_until="networkidle"),
                inject_overlay(
                    page,
                    "7. Reportes de Caja (reportes_caja.html)",
                    "Pestana Por Cajero: facturas, total, efectivo y otros medios.",
                ),
                time.sleep(2.4),
                highlight_and_click(page, "button.tab[data-panel='panelTurno']"),
                inject_overlay(
                    page,
                    "7. Reportes por Turno",
                    "Historial completo de turnos con fondo, ventas, egresos, arqueo y diferencia.",
                ),
                time.sleep(2.6),
            ),
        },
    ]

    scene_clips = []
    with sync_playwright() as p:
        browser = launch_browser(p)
        for idx, sc in enumerate(scenes, start=1):
            audio_path, audio_dur, tts_engine = build_narration(
                sc["narracion"], work_dir, idx, voice, offline_tts, ffmpeg_exe
            )
            print(f"[Escena {idx}/{len(scenes)}] {sc['titulo']} | TTS={tts_engine} ({audio_dur:.1f}s)")

            video_dir = work_dir / f"raw_{idx:02d}"
            video_dir.mkdir(parents=True, exist_ok=True)

            context = browser.new_context(
                viewport={"width": 1280, "height": 720},
                record_video_dir=str(video_dir),
                record_video_size={"width": 1280, "height": 720},
            )
            page = context.new_page()
            page.route("**/*", state.handle_route)

            t0 = time.monotonic()
            sc["actions"](page)
            elapsed = time.monotonic() - t0
            if elapsed < audio_dur + 0.6:
                time.sleep((audio_dur + 0.6) - elapsed)

            raw_video_path = Path(page.video.path())
            context.close()

            clip_mp4 = work_dir / f"scene_{idx:02d}.mp4"
            target_dur = max(elapsed, audio_dur) + 0.5
            cmd = [
                ffmpeg_exe,
                "-y",
                "-i", str(raw_video_path),
                "-i", str(audio_path),
                "-t", f"{target_dur:.2f}",
                "-vf", "scale=1280:720:force_original_aspect_ratio=decrease,pad=1280:720:(ow-iw)/2:(oh-ih)/2,fps=25,tpad=stop_mode=clone:stop_duration=30",
                "-af", "apad",
                "-c:v", "libx264",
                "-preset", "veryfast",
                "-pix_fmt", "yuv420p",
                "-c:a", "aac",
                "-ar", "44100",
                "-ac", "2",
                "-b:a", "128k",
                str(clip_mp4),
            ]
            r = subprocess.run(cmd, capture_output=True, text=True, encoding="utf-8", errors="ignore")
            if r.returncode != 0:
                raise RuntimeError(f"FFmpeg error en escena {idx}: {r.stderr[-600:]}")
            scene_clips.append(clip_mp4)

        browser.close()

    return scene_clips


def _action_facturacion(page, base_url: str):
    page.goto(f"{base_url}/frontend/facturacion.html", wait_until="networkidle")
    inject_overlay(
        page,
        "4. Facturacion del Turno (facturacion.html)",
        "El encabezado confirma el cajero y turno activo antes de facturar.",
    )
    time.sleep(1.2)
    page.locator("#cajeroBadge").evaluate("el => el.classList.add('__tut-focus__')")
    time.sleep(0.8)

    # Seleccionar primer cliente disponible si hay mas de uno
    options = page.locator("#cliente option")
    if options.count() > 1:
        val = options.nth(1).get_attribute("value")
        if val:
            page.select_option("#cliente", val)

    # Buscar un producto real en el catalogo
    highlight_and_type(page, "#producto_search", "a")
    time.sleep(0.8)
    first_item = page.locator("#producto_list .autocomplete-item").first
    if first_item.count() > 0:
        first_item.click()
        time.sleep(0.4)
        highlight_and_type(page, "#cantidad", "2")
        highlight_and_click(page, "#btn_add_item")
    else:
        page.evaluate(
            """() => {
                document.getElementById('producto_id').value = '1';
                document.getElementById('producto_nombre').value = 'Producto Demo';
                document.getElementById('precio_visible').value = '16000';
                document.getElementById('cantidad').value = '2';
                document.getElementById('btn_add_item').click();
            }"""
        )

    inject_overlay(
        page,
        "4. Cobro de la Factura",
        "La venta queda atribuida al turno de Carlos Perez para el arqueo.",
    )
    time.sleep(0.8)
    # Guardar factura via boton enviar/pago o modal de pago si abre
    page.evaluate(
        """() => {
            const ov = document.getElementById('pago_overlay');
            if (window.onPagoConfirmado) {
                fetch('../backend/guardar_factura.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        tipo: document.getElementById('tipo_fact').value || 1,
                        cliente: document.getElementById('cliente').value || 1,
                        a_credito: 0,
                        items: [{
                            codprod: document.getElementById('producto_id').value || 1,
                            cant: 2,
                            nombre: 'Producto Demo',
                            precio: Number(document.getElementById('precio_visible').value || 16000),
                            total: Number(document.getElementById('total_display').textContent.replace(/\\./g,'')) || 32000
                        }]
                    })
                }).then(r => r.json()).then(resp => {
                    if (resp.success) {
                        if (window.PagoModal && window.PagoModal.open) {
                            window.PagoModal.open(resp.total, resp.boleta, 'Cliente Demo');
                        }
                        fetch('../backend/registrar_pago.php', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/json'},
                            body: JSON.stringify({movifact: resp.movifact, metodo: 'EFECTIVO', monto: resp.total})
                        });
                    }
                });
            }
        }"""
    )
    time.sleep(1.5)


def _action_cierre(page, base_url: str, state: DemoState):
    page.goto(f"{base_url}/frontend/caja.html", wait_until="networkidle")
    inject_overlay(
        page,
        "6. Cierre con Arqueo (caja.html)",
        "Revisa el Efectivo Esperado e ingresa el Efectivo Contado fisico.",
    )
    time.sleep(1.2)
    t = state.turno_abierto
    tot_ing = sum(m["monto"] for m in state.movimientos if m["tipo"] == "INGRESO")
    tot_egr = sum(m["monto"] for m in state.movimientos if m["tipo"] == "EGRESO")
    ventas_ef = sum(f["efectivo"] for f in state.facturas)
    esperado = int(round(t["fondo_inicial"] + tot_ing + ventas_ef - tot_egr))

    highlight_and_type(page, "#contado", str(esperado))
    highlight_and_click(page, "#btnCerrar")
    time.sleep(0.8)
    highlight_and_click(page, "#btnConfirmarCierre")
    inject_overlay(
        page,
        "6. Resultado del Arqueo",
        "Arqueo Cuadrado: diferencia cero entre el efectivo esperado y contado.",
    )
    time.sleep(2.2)


def concat_clips(clips, output_path: Path, work_dir: Path, ffmpeg_exe: str):
    output_path.parent.mkdir(parents=True, exist_ok=True)
    concat_file = work_dir / "concat.txt"
    with concat_file.open("w", encoding="utf-8") as f:
        for c in clips:
            clean = str(c.resolve()).replace("\\", "/")
            f.write(f"file '{clean}'\n")
    cmd = [
        ffmpeg_exe,
        "-y",
        "-f", "concat",
        "-safe", "0",
        "-i", str(concat_file),
        "-c", "copy",
        str(output_path),
    ]
    r = subprocess.run(cmd, capture_output=True, text=True, encoding="utf-8", errors="ignore")
    if r.returncode != 0:
        raise RuntimeError(f"FFmpeg concat error: {r.stderr[-600:]}")


def main():
    parser = argparse.ArgumentParser(description="Genera el video tutorial MP4 de Cajeros y Caja.")
    parser.add_argument("--base-url", default=DEFAULT_BASE_URL, help="URL base del sistema PV")
    parser.add_argument("--output", default=str(DEFAULT_OUTPUT), help="Ruta del archivo .mp4 de salida")
    parser.add_argument("--voice", default="es-PY-TaniaNeural", help="Voz Edge TTS (ej: es-PY-TaniaNeural, es-AR-ElenaNeural)")
    parser.add_argument("--offline-tts", action="store_true", help="Usar directamente la voz offline de Windows")
    args = parser.parse_args()

    ffmpeg_exe = imageio_ffmpeg.get_ffmpeg_exe()
    output_path = Path(args.output)
    if not output_path.is_absolute():
        output_path = ROOT_DIR / output_path

    work_dir = Path(tempfile.mkdtemp(prefix="pv_tutorial_"))
    try:
        clips = run_scenes(args.base_url.rstrip("/"), work_dir, args.voice, args.offline_tts, ffmpeg_exe)
        concat_clips(clips, output_path, work_dir, ffmpeg_exe)
        size_mb = output_path.stat().st_size / (1024 * 1024)
        print(f"OK: Video tutorial generado en {output_path} ({size_mb:.2f} MB)")
    finally:
        shutil.rmtree(work_dir, ignore_errors=True)


if __name__ == "__main__":
    main()
