# -*- coding: utf-8 -*-
"""Génère la version PHP du site Cogidis à partir des pages d'origine.
Usage : python build.py <dossier_pages_brutes> <dossier_sortie>

Produit :
  pages/<chemin>.php   contenu de chaque page (métadonnées + HTML)
  data/menu.json       arborescence du menu
  data/partners.json   logos partenaires
  assets/search-index.js
Le gabarit (en-tête, menu, pied de page) est dans includes/layout.php.
"""
import sys, os, re, html, json, urllib.request
from urllib.parse import urljoin, urlparse, quote, unquote
from bs4 import BeautifulSoup, Comment

RAW, OUT = sys.argv[1], sys.argv[2]
BASE = "https://www.cogidis.com/"
B = "{{BASE}}"   # remplacé par le chemin de base au moment de l'affichage (PHP)
IMG_EXT = (".png", ".jpg", ".jpeg", ".gif", ".svg", ".webp", ".bmp")

def raw_to_slug(fname):
    n = fname[:-5]
    return "" if n == "index" else n.replace("__", "/")

def path_to_slug(path):
    path = unquote(path).strip("/")
    if path in ("", "index.php", "index.html"):
        return ""
    return path[:-5] if path.endswith(".html") else path

pages = {}
for f in sorted(os.listdir(RAW)):
    if not f.endswith(".html") or f.startswith("commander__cogishop__"):
        continue
    pages[raw_to_slug(f)] = f

def link(slug):
    return B + "/" + quote(slug, safe="/-_.~")

def esc(s):
    return html.escape(s, quote=True)

# ---------------------------------------------------------------- images
downloaded = {}
def download(path):
    if path in downloaded:
        return downloaded[path]
    local = path.lstrip("/") if path.startswith("/images/") else "images/" + path.lstrip("/")
    dest = os.path.join(OUT, *local.split("/"))
    if not os.path.exists(dest):
        try:
            req = urllib.request.Request(BASE.rstrip("/") + quote(path), headers={"User-Agent": "Mozilla/5.0"})
            data = urllib.request.urlopen(req, timeout=30).read()
            os.makedirs(os.path.dirname(dest), exist_ok=True)
            open(dest, "wb").write(data)
        except Exception as e:
            print("  ! image introuvable", path, e)
            downloaded[path] = None
            return None
    downloaded[path] = local
    return local

def fix_url(u, kind="link"):
    if u is None:
        return u
    u = u.strip()
    if not u or u.startswith(("mailto:", "tel:", "#", "javascript:", "data:")):
        return u
    p = urlparse(urljoin(BASE, u))
    host = p.netloc.lower().replace("www.", "")
    if host and host != "cogidis.com":
        return u
    path = unquote(p.path)
    frag = ("#" + p.fragment) if p.fragment else ""
    slug = path_to_slug(path)
    if slug in pages and not p.query:
        return link(slug) + frag
    if path.lower().endswith(IMG_EXT):
        local = download(path)
        if local:
            return link(local)
    return "https://www.cogidis.com" + quote(path) + (("?" + p.query) if p.query else "") + frag

# ---------------------------------------------------------------- menu
IDX_RAW = open(os.path.join(RAW, "index.html"), encoding="utf-8").read()
idx = BeautifulSoup(IDX_RAW, "html.parser")

def menu_target(href):
    if href.rstrip("/") in ("https://www.cogidis.com", "http://www.cogidis.com", ""):
        return {"path": ""}
    p = urlparse(urljoin(BASE, href))
    if p.netloc.lower().replace("www.", "") == "cogidis.com":
        slug = path_to_slug(p.path)
        if slug in pages:
            return {"path": slug}
    return {"url": href}

menu, stack = [], []
for li in idx.select("ul.maximenuck li[data-level]"):
    lvl = int(li["data-level"])
    a = li.find("a")
    item = {"title": a.get_text(strip=True), **menu_target(a.get("href", "")), "children": []}
    while stack and stack[-1][0] >= lvl:
        stack.pop()
    (stack[-1][1]["children"] if stack else menu).append(item)
    stack.append((lvl, item))

partners = []
for d in idx.select("#camera_wrap_106 > div"):
    partners.append({"img": fix_url(d.get("data-src"), "img").replace(B, ""),
                     "alt": (d.get("data-alt") or "").strip() or "cybermalveillance.gouv.fr",
                     "link": d.get("data-link")})

slides = []
for m in re.finditer(r'data-title="([^"]*)"[^>]*data-href="([^"]*)"', IDX_RAW):
    slides.append({"img": "/images/pub/" + m.group(1), "href": m.group(2)})

# ---------------------------------------------------------------- nettoyage du contenu
def preclean(raw):
    # balises non fermées suivies d'un commentaire : <td width="50%"<!-- ... -->
    raw = re.sub(r'(<(?:td|th|tr|table)\b[^<>]*?)\s*<!\s*-+.*?-+>', r'\1>', raw, flags=re.S)
    # faux commentaires "<! ------ ... ------>"
    raw = re.sub(r'<!\s+-+.*?-+>', '', raw, flags=re.S)
    return raw

def decode_cloaks(soup):
    for span in soup.select('span[id^="cloak"]'):
        script = span.find_next("script")
        email = None
        if script and script.string:
            s = script.string
            m1 = re.search(r"var addy\w+ = (.*?);\s*$", s, re.M)
            m2 = re.search(r"addy\w+ = addy\w+ \+ (.*?);\s*$", s, re.M)
            if m1:
                strs = lambda e: html.unescape("".join(re.findall(r"'([^']*)'", e)))
                email = strs(m1.group(1)) + (strs(m2.group(1)) if m2 else "")
            script.decompose()
        if email:
            a = soup.new_tag("a", href="mailto:" + email)
            a.string = email
            span.replace_with(a)

KEEP_STYLE = ("color", "text-align", "float", "margin-left", "margin-right", "display", "vertical-align")
def clean_style(st):
    keep = []
    for decl in st.split(";"):
        if ":" not in decl:
            continue
        k, v = decl.split(":", 1)
        if k.strip().lower() in KEEP_STYLE:
            keep.append(f"{k.strip()}: {v.strip()}")
    return "; ".join(keep)

def clean_content(soup):
    for c in soup.find_all(string=lambda t: isinstance(t, Comment)):
        c.extract()
    decode_cloaks(soup)
    for s in soup.find_all(["script", "meta", "noscript", "style"]):
        s.decompose()
    for f in soup.find_all("font"):
        f.unwrap()
    for el in soup.find_all(True):
        if el.has_attr("style"):
            if el.name in ("table", "td", "th", "tr", "tbody"):
                v = "; ".join(d for d in clean_style(el["style"]).split("; ") if d.startswith("text-align"))
            elif el.name == "div" and "myiframe" in (el.get("class") or []):
                v = ""
            else:
                v = clean_style(el["style"])
            if v:
                el["style"] = v
            else:
                del el["style"]
        for att in ("bgcolor", "border", "frameborder", "position", "cellpadding", "cellspacing"):
            if el.has_attr(att) and el.name != "img":
                del el[att]
        if el.name in ("h1", "h2", "h3") and el.has_attr("alt"):
            del el["alt"]
        if el.name == "a" and el.has_attr("href"):
            el["href"] = fix_url(el["href"])
            if el["href"].startswith("http") and "cogidis.com" not in el["href"]:
                el["target"] = "_blank"; el["rel"] = "noopener"
        if el.name in ("img", "iframe", "source", "video") and el.has_attr("src"):
            el["src"] = fix_url(el["src"], "img")
            if el.name == "img":
                el["loading"] = "lazy"
        if el.name == "form" and el.has_attr("action"):
            el["action"] = fix_url(el["action"])
        if el.has_attr("style") and "url(" in el.get("style", ""):
            el["style"] = re.sub(r"url\('([^']+)'\)", lambda m: "url('" + fix_url(m.group(1), "img") + "')", el["style"])
    for t in soup.find_all("table"):
        cls = t.get("class") or []
        cls.append("layout" if t.find("table") else "data")
        t["class"] = cls
        if "layout" not in cls and t.find_parent("table") is None:
            t.wrap(soup.new_tag("div", attrs={"class": "table-wrap"}))
    for img in soup.select('img[src*="icone_pdf"]'):
        img.replace_with(BeautifulSoup(PDF_BADGE, "html.parser"))
    for d in soup.select("div.myiframe"):
        d["class"] = ["embed-form"]
    for ifr in soup.find_all("iframe"):
        if "google.com/maps" in ifr.get("src", ""):
            ifr["class"] = ["map"]
            for a in ("width", "height"):
                if ifr.has_attr(a): del ifr[a]
    return soup

PDF_BADGE = '<span class="pdf-badge" aria-label="PDF"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" fill="currentColor" opacity=".18"/><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>PDF</span>'

FORM_HEIGHTS = {"contact/formulaire-de-contact": 1300, "commander/commande-de-prestations": 1550}

def icon(name):
    paths = {
        "phone": '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8.1 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.8 2z"/>',
        "pin": '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
        "check": '<path d="M20 6 9 17l-5-5"/>',
        "arrow": '<path d="M5 12h14M13 5l7 7-7 7"/>',
    }
    return f'<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{paths[name]}</svg>'

# ---------------------------------------------------------------- écriture d'une page PHP
def php_str(s):
    return "'" + s.replace("\\", "\\\\").replace("'", "\\'") + "'"

def write_page(slug, meta, content):
    content = content.replace("<?", "&lt;?")
    lines = ["<?php", "// Page générée depuis www.cogidis.com — le contenu peut être modifié librement.", "return ["]
    for k, v in meta.items():
        if isinstance(v, list):
            items = ", ".join("[" + php_str(n) + ", " + ("null" if u is None else php_str(u)) + "]" for n, u in v)
            lines.append(f"    {php_str(k)} => [{items}],")
        else:
            lines.append(f"    {php_str(k)} => {php_str(v)},")
    lines.append("    'content' => <<<'HTML'")
    lines.append(content.strip())
    lines.append("HTML")
    lines.append("];")
    name = slug or "accueil"
    dest = os.path.join(OUT, "pages", *name.split("/")) + ".php"
    os.makedirs(os.path.dirname(dest), exist_ok=True)
    open(dest, "w", encoding="utf-8").write("\n".join(lines) + "\n")

search_index = []

def build_inner(slug, fname):
    soup = BeautifulSoup(preclean(open(os.path.join(RAW, fname), encoding="utf-8").read()), "html.parser")
    title = soup.title.get_text(strip=True) if soup.title else "Cogidis"
    md = soup.find("meta", attrs={"name": "description"})
    desc = md["content"] if md else ""
    crumbs = []
    for li in soup.select("ul.breadcrumbbreadcrumbs li[itemprop]"):
        a = li.find("a")
        target = None
        if a:
            p = urlparse(urljoin(BASE, a["href"]))
            target = path_to_slug(p.path)
        crumbs.append((li.get_text(" ", strip=True), target))
    main = soup.select_one("main#content")
    for x in main.select("#system-message-container"):
        x.decompose()
    body = main.select_one('[itemprop="articleBody"]')
    if body is None or not body.get_text(strip=True):
        body = main
        for x in body.select(".item-page"):
            if not x.get_text(strip=True):
                x.decompose()
    body = clean_content(body)
    h1 = body.find("h1")
    hero = None
    if h1 is not None and body.get_text(strip=True).startswith(h1.get_text(strip=True)[:20]):
        hero = h1.decode_contents().strip()
        nxt = h1.find_next_sibling()
        if nxt is not None and nxt.name == "hr":
            nxt.decompose()
        h1.decompose()
    if not hero:
        hero = esc(crumbs[-1][0]) if crumbs else esc(title)
    inner = body.decode_contents()
    inner = re.sub(r"^\s*(<br\s*/?>\s*)+", "", inner)
    if slug in FORM_HEIGHTS:
        inner = inner.replace('<div class="embed-form">', f'<div class="embed-form" style="height:{FORM_HEIGHTS[slug]}px">', 1)
    section = crumbs[1][0] if len(crumbs) > 2 else ""
    write_page(slug, {"title": title, "description": desc, "hero": hero, "section": section, "crumbs": crumbs}, inner)
    text = re.sub(r"\s+", " ", BeautifulSoup(inner, "html.parser").get_text(" ")).strip()
    search_index.append({"t": BeautifulSoup(hero, "html.parser").get_text(" ", strip=True),
                         "s": " › ".join(c[0] for c in crumbs[1:]), "u": slug, "x": text[:1500]})

SLOGAN = "L'informatique sur mesure pour les entreprises et les particuliers"

def build_home():
    soup = BeautifulSoup(IDX_RAW, "html.parser")
    title = soup.title.get_text(strip=True)
    desc = soup.find("meta", attrs={"name": "description"})["content"]
    art = soup.select_one('[itemprop="articleBody"]')
    h1 = art.find("h1").get_text(" ", strip=True)
    cols = []
    for th in art.select("table.cogitableLI table.cogitableLI th"):
        tbl = th.find_parent("table")
        cols.append((th.get_text(strip=True), [li.get_text(" ", strip=True) for li in tbl.find_all("li")]))
    slides_html = "".join(
        f'<a class="slide{" is-on" if i == 0 else ""}" href="{fix_url(s["href"])}"><img src="{fix_url(s["img"], "img")}" alt=""></a>'
        for i, s in enumerate(slides))
    dots = "".join(f'<button class="dot{" is-on" if i == 0 else ""}" aria-label="Diapositive {i+1}"></button>' for i in range(len(slides)))
    quick = [("icons/globe.svg", "services"), ("icons/laptop.svg", "produits"),
             ("icons/handshake.svg", "partenaires"), ("icons/disc.svg", "commander")]
    quick_html = ""
    for img, target in quick:
        item = next((m for m in menu if m.get("path") == target), None)
        subs = ", ".join(c["title"] for c in item["children"][:4]) if item else ""
        quick_html += (f'<a class="quick" href="{link(target)}"><img src="{B}/assets/img/{img}" alt="">'
                       f'<span class="q-t">{esc(item["title"] if item else target)}</span><span class="q-s">{esc(subs)}</span>'
                       f'<span class="q-go">{icon("arrow")}</span></a>')
    col_html = ""
    for i, (h, items) in enumerate(cols):
        lis = "".join(f'<li>{icon("check")}<span>{esc(t)}</span></li>' for t in items)
        col_html += (f'<div class="offer card reveal"><div class="offer-head"><img src="{B}/assets/img/{"icons/laptop.svg" if i == 0 else "icons/handshake.svg"}" alt="">'
                     f'<h2>{esc(h)}</h2></div><ul class="checks">{lis}</ul></div>')
    content = f'''
<section class="hero">
  <div class="hero-bg" aria-hidden="true"></div>
  <div class="wrap hero-in">
    <div class="hero-text">
      <p class="eyebrow light">{esc(SLOGAN)}</p>
      <h1>{esc(h1.replace("Cogidis : ", ""))}</h1>
      <p class="lead">Cogidis propose des produits et services informatiques sur mesure aux sociétés, associations, collectivités locales et aux particuliers qui attendent une qualité de classe entreprise.</p>
      <div class="hero-cta">
        <a class="btn btn-light" href="{link("services")}">Services {icon("arrow")}</a>
        <a class="btn btn-ghost" href="{link("contact")}">Contact</a>
      </div>
      <ul class="hero-facts">
        <li>{icon("phone")} 01 80 82 60 41</li>
        <li>{icon("pin")} 78410 Aubergenville</li>
      </ul>
    </div>
    <div class="hero-visual">
      <div class="carousel" aria-roledescription="carrousel">
        {slides_html}
        <div class="dots">{dots}</div>
        <div class="car-progress"><span></span></div>
      </div>
    </div>
  </div>
</section>

<section class="quick-wrap">
  <div class="wrap quick-grid">{quick_html}</div>
</section>

<section class="section">
  <div class="wrap">
    <div class="section-head reveal">
      <p class="eyebrow">Cogidis</p>
      <p class="intro">Notre équipe technique et commerciale vous propose son expertise pour vous conseiller le matériel et les logiciels adaptés à vos besoins et vous accompagner dans le développement et la maintenance de votre parc informatique.</p>
    </div>
    <div class="offers">{col_html}</div>
  </div>
</section>

<section class="section section-alt">
  <div class="wrap video-grid">
    <div class="reveal">
      <p class="eyebrow">Vidéos</p>
      <h2>Vidéo Cogidis</h2>
      {{{{CONTACT_CARD}}}}
    </div>
    <div class="video-frame reveal">
      <video controls playsinline preload="none" poster="{fix_url("/images/Cogidis-fleurs.jpg", "img")}">
        <source src="https://www.cogidis.com/images/Presentation-cogidis.mp4" type="video/mp4">
      </video>
    </div>
  </div>
</section>

<section class="section partners-section">
  <div class="wrap">
    <div class="section-head reveal"><p class="eyebrow">Partenaires</p><h2>Partenaires</h2></div>
    <div class="marquee"><div class="marquee-track">{{{{PARTNERS}}}}{{{{PARTNERS}}}}</div></div>
  </div>
</section>

<section class="cta-band">
  <div class="wrap cta-in">
    <div>
      <h2>Contact</h2>
      <p>Cogidis — 9, rue des vieilles granges, ZAC des Chevries, 78410 Aubergenville</p>
    </div>
    <div class="cta-actions">
      <a class="btn btn-light" href="tel:+33180826041">{icon("phone")} 01 80 82 60 41</a>
      <a class="btn btn-ghost" href="{link("contact/formulaire-de-contact")}">Formulaire de contact</a>
    </div>
  </div>
</section>'''
    write_page("", {"title": title, "description": desc, "layout": "home"}, content)
    search_index.append({"t": "Accueil", "s": "", "u": "", "x": h1 + " " + " ".join(sum((c[1] for c in cols), []))})

# ---------------------------------------------------------------- génération
os.makedirs(os.path.join(OUT, "data"), exist_ok=True)
os.makedirs(os.path.join(OUT, "assets"), exist_ok=True)
for slug, fname in pages.items():
    build_home() if slug == "" else build_inner(slug, fname)

json.dump(menu, open(os.path.join(OUT, "data", "menu.json"), "w", encoding="utf-8"), ensure_ascii=False, indent=1)
json.dump(partners, open(os.path.join(OUT, "data", "partners.json"), "w", encoding="utf-8"), ensure_ascii=False, indent=1)
with open(os.path.join(OUT, "assets", "search-index.js"), "w", encoding="utf-8") as f:
    f.write("window.SEARCH_INDEX=" + json.dumps(search_index, ensure_ascii=False) + ";")
print(len(pages), "pages")
