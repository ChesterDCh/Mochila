# -*- coding: utf-8 -*-
"""Genera los iconos de la APK de Mochila a partir de las imagenes de
'Proyecto Mochila/Mochila offline' (icono de app = logo.png)."""
from PIL import Image, ImageDraw
import os
import shutil

ROOT = os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..'))
SRC = os.path.join(ROOT, 'Proyecto Mochila', 'Mochila offline')
RES_DIRS = [
    os.path.join(ROOT, 'android-manual', 'app', 'src', 'main', 'res'),
    os.path.join(ROOT, 'android', 'app', 'src', 'main', 'res'),
]

# --- 1. Iconos de carpetas (se copian tal cual, con nombres de recurso validos)
FOLDER_MAP = {
    'Aplicaciones.png': 'folder_aplicaciones.png',
    'De mi terruño.png': 'folder_terruno.png',
    'Educación para todos.png': 'folder_educacion.png',
    'Estanquillo.png': 'folder_estanquillo.png',
    'Me dicen Cuba.png': 'folder_me_dicen_cuba.png',
    'Somos el mundo.png': 'folder_somos_el_mundo.png',
    'Utilísimo.png': 'folder_utilisimo.png',
}

# --- 2. Logo
LOGO = Image.open(os.path.join(SRC, 'logo.png')).convert('RGBA')


def circle_icon(draw_fn, bg):
    """Dibuja un icono circular de 32x32 con supersampling (4x)."""
    S = 128
    img = Image.new('RGBA', (S, S), (0, 0, 0, 0))
    d = ImageDraw.Draw(img)
    d.ellipse([0, 0, S - 1, S - 1], fill=bg)
    draw_fn(d, S)
    return img.resize((32, 32), Image.LANCZOS)


def draw_ludox(d, S):
    dark = (30, 41, 59, 255)  # #1E293B
    light = (245, 158, 11, 255)  # mismo fondo
    # cuerpo del mando
    d.rounded_rectangle([20, 44, 108, 90], radius=22, fill=dark)
    # empunaduras
    d.ellipse([16, 62, 52, 98], fill=dark)
    d.ellipse([76, 62, 112, 98], fill=dark)
    # cruceta
    d.rectangle([38, 64, 62, 72], fill=light)
    d.rectangle([46, 54, 54, 82], fill=light)
    # botones
    d.ellipse([78, 60, 90, 72], fill=light)
    d.ellipse([90, 72, 102, 84], fill=light)


def draw_folder(d, S):
    dark = (30, 41, 59, 255)
    light = (129, 140, 248, 255)
    d.polygon([(22, 40), (56, 40), (66, 50), (106, 50), (106, 42), (66, 42), (56, 34), (22, 34)], fill=dark)
    d.rounded_rectangle([20, 42, 108, 96], radius=10, fill=dark)
    d.line([(28, 56), (100, 56)], fill=light, width=4)


def draw_file(d, S):
    dark = (30, 41, 59, 255)
    light = (148, 163, 184, 255)
    d.rounded_rectangle([34, 20, 94, 108], radius=8, fill=dark)
    for y in (48, 62, 76, 90):
        d.rounded_rectangle([46, y, 82 if y < 90 else 68, y + 6], radius=3, fill=light)
    # esquina doblada
    d.polygon([(74, 20), (94, 40), (74, 40)], fill=light)


def make_legacy(size, bg1, bg2):
    """Icono clasico: cuadrado redondeado con degradado + logo blanco."""
    scale = 4
    S = size * scale
    grad = Image.new('RGBA', (S, 1))
    for x in range(S):
        t = x / (S - 1)
        r = int(bg1[0] + (bg2[0] - bg1[0]) * t)
        g = int(bg1[1] + (bg2[1] - bg1[1]) * t)
        b = int(bg1[2] + (bg2[2] - bg1[2]) * t)
        grad.putpixel((x, 0), (r, g, b, 255))
    # degradado con ligero oscurecido hacia abajo para dar profundidad
    canvas = Image.new('RGBA', (S, S), (0, 0, 0, 0))
    grad2 = Image.new('RGBA', (S, S))
    base_row = [grad.getpixel((x, 0)) for x in range(S)]
    for y in range(S):
        p = 1.0 - 0.10 * (y / (S - 1))
        for x in range(S):
            r, g, b, a = base_row[x]
            grad2.putpixel((x, y), (int(r * p), int(g * p), int(b * p), 255))
    mask = Image.new('L', (S, S), 0)
    ImageDraw.Draw(mask).rounded_rectangle([0, 0, S - 1, S - 1], radius=int(S * 0.24), fill=255)
    canvas.paste(grad2, (0, 0), mask)

    lw, lh = LOGO.size
    target_w = int(S * 0.64)
    target_h = int(lh * target_w / lw)
    lg = LOGO.resize((target_w, target_h), Image.LANCZOS)
    canvas.alpha_composite(lg, ((S - target_w) // 2, (S - target_h) // 2))
    return canvas.resize((size, size), Image.LANCZOS)


def make_adaptive_foreground(size=432, logo_max=222):
    img = Image.new('RGBA', (size, size), (0, 0, 0, 0))
    lw, lh = LOGO.size
    factor = min(logo_max / lw, logo_max / lh)
    tw, th = int(lw * factor), int(lh * factor)
    lg = LOGO.resize((tw, th), Image.LANCZOS)
    img.alpha_composite(lg, ((size - tw) // 2, (size - th) // 2))
    return img


def write_xml(path, text):
    os.makedirs(os.path.dirname(path), exist_ok=True)
    with open(path, 'w', encoding='utf-8', newline='\n') as f:
        f.write(text)


# --- generar en cada proyecto
ludox = circle_icon(draw_ludox, (245, 158, 11, 255))
folder_default = circle_icon(draw_folder, (129, 140, 248, 255))
file_default = circle_icon(draw_file, (148, 163, 184, 255))

DENSITIES = {
    'mipmap-mdpi': 48,
    'mipmap-hdpi': 72,
    'mipmap-xhdpi': 96,
    'mipmap-xxhdpi': 144,
    'mipmap-xxxhdpi': 192,
}

for res in RES_DIRS:
    nodpi = os.path.join(res, 'drawable-nodpi')
    os.makedirs(nodpi, exist_ok=True)
    # copiar iconos de carpetas originales
    for src_name, res_name in FOLDER_MAP.items():
        shutil.copy2(os.path.join(SRC, src_name), os.path.join(nodpi, res_name))
    # logo y fallbacks
    shutil.copy2(os.path.join(SRC, 'logo.png'), os.path.join(nodpi, 'logo_mochila.png'))
    ludox.save(os.path.join(nodpi, 'folder_ludox.png'))
    folder_default.save(os.path.join(nodpi, 'folder_default.png'))
    file_default.save(os.path.join(nodpi, 'ic_file_default.png'))
    # foreground adaptativo
    make_adaptive_foreground().save(os.path.join(nodpi, 'ic_launcher_foreground.png'))

    # mipmaps clasicos (por si el launcher no usa adaptativos)
    for folder, size in DENSITIES.items():
        d = os.path.join(res, folder)
        os.makedirs(d, exist_ok=True)
        make_legacy(size, (0x6D, 0x28, 0xD9), (0xA8, 0x55, 0xF7)).save(os.path.join(d, 'ic_launcher.png'))

    # icono adaptativo (API 26+)
    anydpi = os.path.join(res, 'mipmap-anydpi-v26')
    os.makedirs(anydpi, exist_ok=True)
    adaptive = '''<?xml version="1.0" encoding="utf-8"?>
<adaptive-icon xmlns:android="http://schemas.android.com/apk/res/android">
    <background android:drawable="@color/ic_launcher_background"/>
    <foreground android:drawable="@drawable/ic_launcher_foreground"/>
</adaptive-icon>
'''
    write_xml(os.path.join(anydpi, 'ic_launcher.xml'), adaptive)
    write_xml(os.path.join(anydpi, 'ic_launcher_round.xml'), adaptive)

    # color de fondo adaptativo en colors.xml
    colors_path = os.path.join(res, 'values', 'colors.xml')
    if os.path.exists(colors_path):
        with open(colors_path, 'r', encoding='utf-8-sig') as f:
            txt = f.read()
    else:
        txt = '<resources>\n</resources>\n'
    if 'ic_launcher_background' not in txt:
        txt = txt.replace('</resources>', '    <color name="ic_launcher_background">#7C3AED</color>\n</resources>')
        write_xml(colors_path, txt)

print('iconos generados OK')
