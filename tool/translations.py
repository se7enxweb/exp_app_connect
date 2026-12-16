#!/usr/bin/env python3
# SPDX-License-Identifier: GPL-2.0-or-later
"""Writes translations/ger-DE/translation.ts from the German texts below and checks that every i18n string of the
templates and PHP files has one (exit 1 when one is missing)."""
import html
import os
import re
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
DE = {
    "App Connect": "App Connect",
    "Everything this site needs so that the %app app can sign people in, open shared links and run in a browser: the app’s public sign-in clients, the browser origins it may call from, and the app-link files.":
        "Alles, was diese Website braucht, damit die App %app Personen anmelden, geteilte Links öffnen und im Browser laufen kann: die öffentlichen Anmelde-Clients der App, die Browser-Ursprünge, von denen sie zugreifen darf, und die App-Link-Dateien.",
    "Settings to check": "Zu prüfende Einstellungen",
    "Get the app": "Die App holen",
    "Add this site in the app": "Diese Website in der App hinzufügen",
    "Or enter this address in the app:": "Oder diese Adresse in der App eingeben:",
    "Sign-in clients": "Anmelde-Clients",
    "This installation cannot register public sign-in clients yet. It needs Exponential 6.0.15 with public OAuth clients (upgrade step 6.0.15-oauth-public-clients). Until then the app can be used with a personal API key.":
        "Diese Installation kann noch keine öffentlichen Anmelde-Clients registrieren. Dafür ist Exponential 6.0.15 mit öffentlichen OAuth-Clients nötig (Upgrade-Schritt 6.0.15-oauth-public-clients). Bis dahin kann die App mit einem persönlichen API-Schlüssel genutzt werden.",
    "Client": "Client",
    "Redirect addresses": "Weiterleitungsadressen",
    "State": "Zustand",
    "registered": "registriert",
    "not registered": "nicht registriert",
    "redirect addresses differ": "Weiterleitungsadressen weichen ab",
    "conflict": "Konflikt",
    "Register or update the clients": "Clients registrieren oder aktualisieren",
    "Browser origins": "Browser-Ursprünge",
    "The web version of the app runs on another address and may call this site’s API only from the origins allowed in rest.ini [CorsSettings].":
        "Die Web-Version der App läuft unter einer anderen Adresse und darf die API dieser Website nur von den in rest.ini [CorsSettings] erlaubten Ursprüngen aufrufen.",
    "Cross-origin requests": "Ursprungsübergreifende Anfragen",
    "enabled": "eingeschaltet",
    "disabled": "ausgeschaltet",
    "Allowed now": "Derzeit erlaubt",
    "none": "keine",
    "Needed by the app": "Von der App benötigt",
    "Allow these origins and headers": "Diese Ursprünge und Header erlauben",
    "Response headers the app reads": "Antwort-Header, die die App liest",
    "missing:": "fehlt:",
    "exposed": "freigegeben",
    "Writes settings/override/rest.ini.append.php and keeps its other values.": "Schreibt settings/override/rest.ini.append.php und behält die übrigen Werte.",
    "App links": "App-Links",
    "With these files, links to this site open in the app on iPhone, iPad, Mac and Android.": "Mit diesen Dateien öffnen sich Links zu dieser Website auf iPhone, iPad, Mac und Android in der App.",
    "Not served: no app id in exp_app_connect.ini [AppleSettings] AppIds[].": "Nicht ausgeliefert: keine App-ID in exp_app_connect.ini [AppleSettings] AppIds[].",
    "Not served: no certificate fingerprint in exp_app_connect.ini [AndroidSettings] Sha256CertFingerprints[].": "Nicht ausgeliefert: kein Zertifikat-Fingerabdruck in exp_app_connect.ini [AndroidSettings] Sha256CertFingerprints[].",
    "Allowed the origins: %origins": "Erlaubte Ursprünge: %origins",
    "Nothing to change.": "Nichts zu ändern.",
}
MENU = {"App Connect": "App Connect"}

found = set()
for base, _, files in os.walk(ROOT):
    if "/.git" in base or base.endswith("/tool") or "/tests" in base:
        continue
    for f in files:
        p = os.path.join(base, f)
        if f.endswith(".tpl"):
            found |= set(re.findall(r"\{'((?:[^'\\]|\\.)*)'\|i18n\(\s*'extension/exp_app_connect'", open(p, encoding="utf-8").read()))
        elif f.endswith(".php"):
            found |= set(re.findall(r"ezpI18n::tr\(\s*'extension/exp_app_connect',\s*'((?:[^'\\]|\\.)*)'", open(p, encoding="utf-8").read()))
missing = sorted(s for s in found if s not in DE)
for s in missing:
    print("missing German text:", s)


def context(name, d, keys):
    out = [f"<context>\n    <name>{name}</name>"]
    for k in keys:
        out.append(f"    <message>\n        <source>{html.escape(k, quote=False)}</source>\n        <translation>{html.escape(d[k], quote=False)}</translation>\n    </message>")
    out.append("</context>")
    return "\n".join(out)


doc = '<?xml version="1.0" encoding="utf-8"?>\n<!DOCTYPE TS>\n<TS version="2.0" language="de_DE">\n'
doc += context("design/admin/parts/setup/menu", MENU, MENU) + "\n"
doc += context("extension/exp_app_connect", DE, sorted(DE)) + "\n</TS>\n"
os.makedirs(os.path.join(ROOT, "translations", "ger-DE"), exist_ok=True)
with open(os.path.join(ROOT, "translations", "ger-DE", "translation.ts"), "w", encoding="utf-8") as f:
    f.write(doc)
print(len(found), "strings,", len(missing), "missing")
sys.exit(1 if missing else 0)
