"""Genera los logos e íconos de front_end/public/brand a partir de material_diseño.

Uso: python generar_marca.py material_diseño front_end/public/brand  (requiere Pillow, numpy y scipy)
"""
import sys
from pathlib import Path

import numpy as np
from PIL import Image, ImageDraw, ImageFilter
from scipy import ndimage

ORIGEN = Path(sys.argv[1])
DESTINO = Path(sys.argv[2])
DESTINO.mkdir(parents=True, exist_ok=True)

CREMA = (255, 251, 239)  # #FFFBEF


def rgb(nombre):
    return np.asarray(Image.open(ORIGEN / nombre).convert('RGB')).astype(np.float64)


def recortar(im, margen=0.03):
    caja = im.getbbox()
    w, h = caja[2] - caja[0], caja[3] - caja[1]
    m = int(max(w, h) * margen)
    return im.crop((caja[0] - m, caja[1] - m, caja[2] + m, caja[3] + m))


def a_ancho(im, ancho):
    alto = round(im.height * ancho / im.width)
    return im.resize((ancho, alto), Image.LANCZOS)


# ---------- Logo a color sin el fondo crema ----------
a = rgb('logo.png')
r, g, b = a[..., 0], a[..., 1], a[..., 2]
# El fondo es crema (254,252,244); los pétalos de la flor son blanco puro (azul >= 253).
fondo = (r >= 248) & (g >= 245) & (b >= 236) & (b <= 248) & (g - b >= 4)
# Islas diminutas de "fondo" dentro de la letra son ruido, no huecos.
etiquetas, n = ndimage.label(fondo)
tam = ndimage.sum(fondo, etiquetas, range(1, n + 1))
fondo = np.isin(etiquetas, 1 + np.flatnonzero(tam >= 40))

dist = ndimage.distance_transform_edt(~fondo)
nucleo = dist > 2.5
_, (iy, ix) = ndimage.distance_transform_edt(~nucleo, return_indices=True)
color_fg = a[iy, ix]
bg = np.array([254, 252, 244], dtype=np.float64)
d_fg = color_fg - bg
den = (d_fg ** 2).sum(-1)
alfa = np.where(den > 100, ((a - bg) * d_fg).sum(-1) / np.maximum(den, 1), 1.0)
alfa = np.clip(alfa, 0, 1)
alfa[nucleo] = 1
alfa[fondo] = 0
salida = np.dstack([color_fg, alfa * 255]).round().astype(np.uint8)
logo = recortar(Image.fromarray(salida, 'RGBA'))
logo = a_ancho(logo, 900)
logo.save(DESTINO / 'logo.png', optimize=True)
print('logo', logo.size)


# ---------- Logos de un solo color ----------
def monocromo(nombre, invertir, color):
    lum = np.asarray(Image.open(ORIGEN / nombre).convert('L')).astype(np.float64)
    alfa = 255 - lum if invertir else lum
    alfa = np.clip((alfa - 8) * 255 / 239, 0, 255)
    im = np.zeros(lum.shape + (4,), np.uint8)
    im[..., :3] = color
    im[..., 3] = alfa.round()
    return a_ancho(recortar(Image.fromarray(im, 'RGBA')), 900)


blanco = monocromo('logo_blanco.png', False, (255, 255, 255))
blanco.save(DESTINO / 'logo-blanco.png', optimize=True)
negro = monocromo('logo_negro.png', True, (0, 0, 0))
negro.save(DESTINO / 'logo-negro.png', optimize=True)
print('blanco', blanco.size, 'negro', negro.size)


# ---------- Íconos ----------
def caja_icono(a):
    """Caja del cuadro redondeado: lo que no es el blanco (ni la sombra gris) de afuera."""
    r, g, b = a[..., 0], a[..., 1], a[..., 2]
    colorido = a.max(-1) - a.min(-1) > 12
    filas = np.flatnonzero(colorido.mean(1) > 0.5)
    cols = np.flatnonzero(colorido.mean(0) > 0.5)
    return cols[0], filas[0], cols[-1] + 1, filas[-1] + 1


def mascara_redonda(lado, radio):
    escala = 4
    m = Image.new('L', (lado * escala, lado * escala), 0)
    ImageDraw.Draw(m).rounded_rectangle((0, 0, lado * escala - 1, lado * escala - 1), radio * escala, fill=255)
    return m.resize((lado, lado), Image.LANCZOS)


def icono_cuadrado(nombre, recorte_extra=6):
    """El contenido del ícono a sangre: sin el blanco de afuera y con las esquinas rellenas."""
    a = rgb(nombre)
    x0, y0, x1, y1 = caja_icono(a)
    x0, y0, x1, y1 = x0 + recorte_extra, y0 + recorte_extra, x1 - recorte_extra, y1 - recorte_extra
    lado = min(x1 - x0, y1 - y0)
    cx, cy = (x0 + x1) // 2, (y0 + y1) // 2
    c = a[cy - lado // 2: cy - lado // 2 + lado, cx - lado // 2: cx - lado // 2 + lado]
    # Las esquinas quedan fuera del redondeo original: se rellenan con el color vecino.
    afuera = np.asarray(mascara_redonda(lado, int(lado * 0.24))) < 250
    _, (iy, ix) = ndimage.distance_transform_edt(afuera, return_indices=True)
    c = c[iy, ix]
    return Image.fromarray(c.round().astype(np.uint8), 'RGB')


def redondeado(cuadro, lado, radio=0.225):
    im = cuadro.resize((lado, lado), Image.LANCZOS).convert('RGBA')
    im.putalpha(mascara_redonda(lado, int(lado * radio)))
    return im


app = icono_cuadrado('icono_app_3.png')
flor = icono_cuadrado('icono_app_2.png')

for lado in (192, 512):
    redondeado(app, lado).save(DESTINO / f'icono-{lado}.png', optimize=True)
# iOS redondea por su cuenta y no admite transparencia.
app.resize((180, 180), Image.LANCZOS).save(DESTINO / 'apple-touch-icon.png', optimize=True)
# En la pestaña el nombre no se lee: la flor sí.
redondeado(flor, 64).save(DESTINO / 'favicon.png', optimize=True)
redondeado(flor, 32).save(DESTINO / 'favicon-32.png', optimize=True)


# Maskable: Android recorta en círculo o gota, así que el logo va dentro de la
# zona segura (círculo del 80 %) sobre el fondo crema con manchas en las esquinas.
def maskable(lado):
    e = 4
    L = lado * e
    lienzo = Image.new('RGBA', (L, L), CREMA + (255,))
    # Cada mancha son dos óvalos encimados, como las de icono_app_3.
    for color, ovalos in [
        ((90, 212, 253), [(-0.18, -0.20, 0.34, 0.26), (-0.10, -0.05, 0.16, 0.36)]),
        ((253, 150, 205), [(0.70, -0.22, 1.20, 0.22), (0.86, -0.05, 1.15, 0.36)]),
        ((186, 168, 250), [(-0.20, 0.74, 0.40, 1.20), (-0.15, 0.62, 0.16, 1.05)]),
        ((186, 168, 250), [(0.72, 0.78, 1.20, 1.18), (0.80, 0.66, 1.10, 1.0)]),
    ]:
        m = Image.new('L', (L, L), 0)
        d = ImageDraw.Draw(m)
        for x0, y0, x1, y1 in ovalos:
            d.ellipse((x0 * L, y0 * L, x1 * L, y1 * L), fill=255)
        lienzo.paste(Image.new('RGBA', (L, L), color + (255,)), (0, 0), m.filter(ImageFilter.GaussianBlur(e)))
    marca = a_ancho(logo, int(L * 0.70))
    lienzo.alpha_composite(marca, ((L - marca.width) // 2, (L - marca.height) // 2))
    return lienzo.resize((lado, lado), Image.LANCZOS).convert('RGB')


for lado in (192, 512):
    maskable(lado).save(DESTINO / f'maskable-{lado}.png', optimize=True)

print('listo')


# ---------- Peso ----------
# El logo se muestra a lo mucho a ~320 px de ancho: 640 basta para pantallas 2x.
# Con paleta de 256 colores los PNG bajan a una décima parte sin que se note.
for nombre, ancho in [('logo.png', 640), ('logo-blanco.png', 480), ('logo-negro.png', 480),
                      ('icono-512.png', None), ('icono-192.png', None), ('apple-touch-icon.png', None),
                      ('maskable-512.png', None)]:
    im = Image.open(DESTINO / nombre)
    if ancho:
        im = a_ancho(im, ancho)
    metodo = Image.Quantize.FASTOCTREE if im.mode == 'RGBA' else None
    im.quantize(256, method=metodo, dither=Image.Dither.FLOYDSTEINBERG).save(DESTINO / nombre, optimize=True)
