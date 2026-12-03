"""
Genera datos/catalogo-demo.json a partir del catálogo de prueba de DummyJSON.

    curl -o productos.json "https://dummyjson.com/products?limit=0"
    python datos/generar_catalogo_demo.py productos.json datos/catalogo-demo.json

DummyJSON (https://dummyjson.com) publica productos y fotos de ejemplo para
prototipos. Aquí se traducen al español, se agrupan en categorías de la tienda,
los precios pasan de dólares a pesos y cada producto suma variantes (color,
capacidad, presentación) para tener un catálogo grande, como el de un
marketplace. Las fotos no se descargan: se enlazan desde cdn.dummyjson.com.

El resultado es determinista: con la misma entrada sale el mismo archivo.
"""

import json
import re
import sys
import unicodedata

TIPO_DE_CAMBIO = 18  # USD → MXN, redondo a propósito: son datos de prueba.

# Sección «Todo a $10» de la tienda (TIENDA_PRECIO_UNICO): lo barato baja a este
# precio, en centavos. Debe coincidir con la variable para que la sección se llene.
PRECIO_UNICO = 1000

# Categorías de la tienda: (slug, nombre, color de la marca) y qué categorías
# de DummyJSON entran en cada una. Autos y motos se quedan fuera.
CATEGORIAS = [
    ('belleza', 'Belleza', 'coral', ['beauty', 'skin-care', 'fragrances']),
    ('moda-mujer', 'Moda mujer', 'morado', ['tops', 'womens-dresses', 'womens-shoes', 'womens-bags', 'womens-jewellery']),
    ('moda-hombre', 'Moda hombre', 'ciruela', ['mens-shirts', 'mens-shoes']),
    ('relojes', 'Relojes', 'crema', ['mens-watches', 'womens-watches']),
    ('lentes', 'Lentes de sol', 'coral', ['sunglasses']),
    ('tecnologia', 'Tecnología', 'ciruela', ['smartphones', 'laptops', 'tablets']),
    ('accesorios-celular', 'Accesorios para celular', 'morado', ['mobile-accessories']),
    ('cocina', 'Cocina', 'coral', ['kitchen-accessories']),
    ('hogar', 'Hogar y decoración', 'crema', ['home-decoration', 'furniture']),
    ('despensa', 'Despensa', 'morado', ['groceries']),
    ('deportes', 'Deportes', 'ciruela', ['sports-accessories']),
]

NOMBRES = {
    1: 'Rímel Essence Lash Princess', 2: 'Paleta de sombras con espejo', 3: 'Polvo compacto en lata',
    4: 'Labial rojo intenso', 5: 'Esmalte de uñas rojo', 6: 'Perfume Calvin Klein CK One',
    7: 'Perfume Chanel Coco Noir', 8: "Perfume Dior J'adore", 9: 'Perfume Dolce Shine',
    10: 'Perfume Gucci Bloom', 11: 'Cama Annibale Colombo', 12: 'Sofá Annibale Colombo',
    13: 'Buró de cerezo africano', 14: 'Silla ejecutiva Knoll Saarinen', 15: 'Lavabo de madera con espejo',
    16: 'Manzana roja (kg)', 17: 'Corte de res para asar', 18: 'Alimento para gato', 19: 'Pechuga de pollo',
    20: 'Aceite para cocinar', 21: 'Pepino', 22: 'Alimento para perro', 23: 'Huevo blanco (docena)',
    24: 'Filete de pescado', 25: 'Pimiento verde', 26: 'Chile verde', 27: 'Miel de abeja en frasco',
    28: 'Helado de vainilla', 29: 'Jugo natural', 30: 'Kiwi', 31: 'Limón', 32: 'Leche entera',
    33: 'Moras', 34: 'Café Nescafé', 35: 'Papa blanca', 36: 'Proteína en polvo', 37: 'Cebolla morada',
    38: 'Arroz', 39: 'Refrescos surtidos', 40: 'Fresas', 41: 'Caja de pañuelos desechables',
    42: 'Agua natural', 43: 'Columpio decorativo', 44: 'Portarretratos árbol familiar',
    45: 'Planta decorativa', 46: 'Maceta de cerámica', 47: 'Lámpara de mesa', 48: 'Espátula de bambú',
    49: 'Vaso de aluminio negro', 50: 'Batidor de globo negro', 51: 'Licuadora', 52: 'Wok de acero al carbono',
    53: 'Tabla para picar', 54: 'Exprimidor de cítricos amarillo', 55: 'Rebanador de huevo',
    56: 'Parrilla eléctrica', 57: 'Colador de malla fina', 58: 'Tenedor', 59: 'Vaso de vidrio',
    60: 'Rallador negro', 61: 'Batidora de inmersión', 62: 'Charola para hielos', 63: 'Coladera de cocina',
    64: 'Cuchillo de chef', 65: 'Lonchera', 66: 'Horno de microondas', 67: 'Árbol para tazas',
    68: 'Sartén antiadherente', 69: 'Plato', 70: 'Pinzas de cocina rojas', 71: 'Olla con tapa de vidrio',
    72: 'Volteador ranurado', 73: 'Especiero', 74: 'Cuchara', 75: 'Charola de servicio',
    76: 'Rodillo de madera', 77: 'Pelador amarillo', 78: 'MacBook Pro 14" gris espacial',
    79: 'Laptop Asus Zenbook Pro doble pantalla', 80: 'Laptop Huawei Matebook X Pro', 81: 'Laptop Lenovo Yoga 920',
    82: 'Laptop Dell XPS 13 9300', 83: 'Camisa a cuadros azul y negro', 84: 'Playera Gigabyte Aorus',
    85: 'Camisa de franela a cuadros', 86: 'Camisa de manga corta', 87: 'Camisa a cuadros casual',
    88: 'Tenis Nike Air Jordan 1 rojo y negro', 89: 'Spikes de béisbol Nike', 90: 'Tenis Puma Future Rider',
    91: 'Tenis deportivos blanco y rojo', 92: 'Tenis deportivos hueso y rojo', 93: 'Reloj con correa de piel café',
    94: 'Reloj Longines Master Collection', 95: 'Reloj Rolex Cellini Date carátula negra',
    96: 'Reloj Rolex Cellini Moonphase', 97: 'Reloj Rolex Datejust', 98: 'Reloj Rolex Submariner',
    99: 'Bocina inteligente Amazon Echo Plus', 100: 'Audífonos Apple AirPods', 101: 'Audífonos Apple AirPods Max plata',
    102: 'Cargador inalámbrico Apple AirPower', 103: 'Bocina Apple HomePod mini', 104: 'Cargador para iPhone',
    105: 'Batería Apple MagSafe', 106: 'Apple Watch Series 4 dorado', 107: 'Audífonos inalámbricos Beats Flex',
    108: 'Funda de silicón iPhone 12 con MagSafe', 109: 'Monopié', 110: 'Aro de luz para selfie',
    111: 'Palo para selfie', 112: 'Pedestal para cámara de estudio', 118: 'Jabón de manos Attitude',
    119: 'Gel de baño Olay manteca de karité', 120: 'Crema Vaseline Men cuerpo y rostro',
    121: 'iPhone 5s', 122: 'iPhone 6', 123: 'iPhone 13 Pro', 124: 'iPhone X', 125: 'Oppo A57',
    126: 'Oppo F19 Pro Plus', 127: 'Oppo K1', 128: 'Realme C35', 129: 'Realme X', 130: 'Realme XT',
    131: 'Samsung Galaxy S7', 132: 'Samsung Galaxy S8', 133: 'Samsung Galaxy S10', 134: 'Vivo S1',
    135: 'Vivo V9', 136: 'Vivo X21', 137: 'Balón de fútbol americano', 138: 'Pelota de béisbol',
    139: 'Guante de béisbol', 140: 'Balón de básquetbol', 141: 'Aro de básquetbol', 142: 'Pelota de críquet',
    143: 'Bate de críquet', 144: 'Casco de críquet', 145: 'Wicket de críquet', 146: 'Gallito de bádminton',
    147: 'Balón de fútbol', 148: 'Pelota de golf', 149: 'Palo de golf (hierro)', 150: 'Bate de béisbol metálico',
    151: 'Pelota de tenis', 152: 'Raqueta de tenis', 153: 'Balón de voleibol', 154: 'Lentes de sol negros',
    155: 'Lentes de sol clásicos', 156: 'Lentes verde con negro', 157: 'Lentes de fiesta', 158: 'Lentes de sol',
    159: 'iPad mini 2021 blanco estelar', 160: 'Samsung Galaxy Tab S8+ gris', 161: 'Samsung Galaxy Tab blanca',
    162: 'Vestido azul', 163: 'Vestido de verano', 164: 'Vestido gris', 165: 'Vestido corto',
    166: 'Vestido escocés', 172: 'Bolsa de mano azul', 173: 'Bolsa de piel Heshe', 174: 'Bolsa Prada',
    175: 'Mochila de piel sintética blanca', 176: 'Bolsa de mano negra', 177: 'Vestido de noche negro',
    178: 'Corsé de piel con falda', 179: 'Corsé con falda negra', 180: 'Vestido verde chícharo',
    181: 'Conjunto Marni rojo y negro', 182: 'Aretes de cristal verde', 183: 'Aretes ovalados verdes',
    184: 'Aretes tropicales', 185: 'Pantuflas negro y café', 186: 'Zapatos de tacón Calvin Klein',
    187: 'Zapatos dorados', 188: 'Zapatos Pampi', 189: 'Zapatos rojos', 190: 'Reloj IWC Ingenieur automático',
    191: 'Reloj Rolex Cellini Moonphase para dama', 192: 'Reloj Rolex Datejust para dama',
    193: 'Reloj dorado para dama', 194: 'Reloj de pulsera para dama',
}

# Frase de cierre de la descripción, por categoría de DummyJSON.
FRASES = {
    'beauty': 'Fórmula de larga duración, ideal para el día a día o una noche especial.',
    'skin-care': 'Hidrata y cuida tu piel; apto para uso diario.',
    'fragrances': 'Una fragancia que deja huella, en presentación original.',
    'tops': 'Tela suave y fresca, fácil de combinar.',
    'womens-dresses': 'Corte favorecedor y tela cómoda para cualquier ocasión.',
    'womens-shoes': 'Comodidad y estilo para todo el día.',
    'womens-bags': 'Amplia, resistente y con compartimentos para lo esencial.',
    'womens-jewellery': 'Acabado brillante, perfectos para regalar.',
    'mens-shirts': 'Algodón suave y corte moderno.',
    'mens-shoes': 'Suela con buen agarre y plantilla acolchada.',
    'mens-watches': 'Mecanismo preciso y acabado premium.',
    'womens-watches': 'Elegante y ligero, para usar todos los días.',
    'sunglasses': 'Protección UV400 y armazón ligero.',
    'smartphones': 'Pantalla nítida, buena batería y cámara para tus mejores fotos.',
    'laptops': 'Potencia para trabajar, estudiar y crear desde cualquier lugar.',
    'tablets': 'Ligera y potente para leer, ver series y tomar notas.',
    'mobile-accessories': 'Compatible con los equipos más populares.',
    'kitchen-accessories': 'Práctico, fácil de limpiar y hecho para durar.',
    'home-decoration': 'Le da un toque cálido a cualquier espacio.',
    'furniture': 'Materiales de calidad y diseño que no pasa de moda.',
    'groceries': 'Producto fresco, seleccionado con cuidado.',
    'sports-accessories': 'Para entrenar o jugar con amigos, con materiales resistentes.',
}

# Variantes por categoría: (sufijo del nombre, factor de precio). Reusan las fotos.
VARIANTES = {
    'ropa': [('rosa', 1.0), ('negro', 1.0), ('talla grande', 1.08)],
    'calzado': [('negro', 1.0), ('edición blanca', 1.05)],
    'accesorio': [('dorado', 1.12), ('plateado', 1.06)],
    'tecnologia': [('128 GB', 1.0), ('256 GB', 1.18), ('reacondicionado', 0.78)],
    'celular': [('paquete de 2', 1.85), ('color negro', 1.0)],
    'belleza': [('tamaño viaje', 0.55), ('set de regalo', 1.6)],
    'cocina': [('paquete de 2', 1.8), ('color crema', 1.0), ('set de 4', 3.3)],
    'hogar': [('mediano', 0.8), ('edición natural', 1.05)],
    'despensa': [('paquete de 3', 2.7), ('presentación familiar', 1.9)],
    'deportes': [('profesional', 1.45), ('paquete de 3', 2.6)],
}

GRUPO_VARIANTE = {
    'tops': 'ropa', 'womens-dresses': 'ropa', 'mens-shirts': 'ropa',
    'womens-shoes': 'calzado', 'mens-shoes': 'calzado',
    'womens-bags': 'accesorio', 'womens-jewellery': 'accesorio', 'mens-watches': 'accesorio',
    'womens-watches': 'accesorio', 'sunglasses': 'accesorio',
    'smartphones': 'tecnologia', 'laptops': 'tecnologia', 'tablets': 'tecnologia',
    'mobile-accessories': 'celular', 'beauty': 'belleza', 'skin-care': 'belleza', 'fragrances': 'belleza',
    'kitchen-accessories': 'cocina', 'home-decoration': 'hogar', 'furniture': 'hogar',
    'groceries': 'despensa', 'sports-accessories': 'deportes',
}

ENVIO = {
    'Ships overnight': 'Llega mañana', 'Ships in 1-2 business days': 'Llega en 1 a 2 días hábiles',
    'Ships in 3-5 business days': 'Llega en 3 a 5 días hábiles', 'Ships in 1 week': 'Llega en 1 semana',
    'Ships in 2 weeks': 'Llega en 2 semanas', 'Ships in 1 month': 'Llega en 1 mes',
}

GARANTIA = {
    'No warranty': 'Sin garantía', '1 week warranty': '1 semana de garantía', '1 month warranty': '1 mes de garantía',
    '3 months warranty': '3 meses de garantía', '6 months warranty': '6 meses de garantía',
    '1 year warranty': '1 año de garantía', '2 year warranty': '2 años de garantía',
    '3 year warranty': '3 años de garantía', '5 year warranty': '5 años de garantía',
    'Lifetime warranty': 'Garantía de por vida',
}

DEVOLUCION = {
    'No return policy': 'Sin devoluciones', '7 days return policy': 'Devolución en 7 días',
    '30 days return policy': 'Devolución en 30 días', '60 days return policy': 'Devolución en 60 días',
    '90 days return policy': 'Devolución en 90 días',
}


def slug(texto):
    texto = unicodedata.normalize('NFKD', texto.lower()).encode('ascii', 'ignore').decode()
    return re.sub(r'[^a-z0-9]+', '-', texto).strip('-')


def a_pesos(dolares):
    """Precio de tienda en centavos que termina en 9: $179, $1,299, $35,999."""
    pesos = dolares * TIPO_DE_CAMBIO
    paso = 10 if pesos < 1000 else 100
    return max(paso - 1, round(pesos / paso) * paso - 1) * 100


def pseudo(n, rango):
    """Número estable a partir de un id (no aleatorio: el archivo no cambia entre corridas)."""
    return (n * 2654435761) % rango


def todo_a_diez(productos):
    """Lo de hasta $99, y uno de cada tres de hasta $249, pasa a costar $10.

    Tres de cada cinco muestran su precio de antes tachado, como oferta; el
    resto se queda sin precio anterior.
    """
    for p in productos:
        if p['precio'] <= PRECIO_UNICO:
            continue
        if p['precio'] <= 9900 or (p['precio'] <= 24900 and pseudo(p['id'], 3) == 0):
            antes = max(p['precio'], p['precioAnterior'] or 0)
            p['precio'] = PRECIO_UNICO
            p['precioAnterior'] = antes if pseudo(p['id'], 5) < 3 else None


def main(entrada, salida):
    datos = json.load(open(entrada, encoding='utf-8'))['products']

    categorias, de_dummy = [], {}
    for orden, (s, nombre, color, origen) in enumerate(CATEGORIAS, start=1):
        categorias.append({'id': orden, 'nombre': nombre, 'slug': s, 'color': color, 'orden': orden, 'activa': True})
        for o in origen:
            de_dummy[o] = orden

    productos, slugs = [], set()
    siguiente_id = 1000

    for p in datos:
        if p['category'] not in de_dummy or p['id'] not in NOMBRES:
            continue

        nombre = NOMBRES[p['id']]
        marca = p.get('brand') or ''
        precio = a_pesos(p['price'])
        descuento = p.get('discountPercentage') or 0
        anterior = a_pesos(p['price'] / (1 - descuento / 100)) if descuento >= 8 else None
        if anterior is not None and anterior <= precio:
            anterior = None

        # El peso de DummyJSON no es realista (un celular de 8 kg): no se usa.
        descripcion = ' '.join([
            f'{nombre}{f" de {marca}" if marca and marca.lower() not in nombre.lower() else ""}.',
            FRASES[p['category']],
        ])

        resenas = 12 + pseudo(p['id'], 2400)
        base = {
            'nombre': nombre,
            'marca': marca,
            'descripcion': descripcion,
            'precio': precio,
            'precioAnterior': anterior,
            'stock': int(p['stock']),
            'stockMinimo': 5,
            'categoriaId': de_dummy[p['category']],
            'imagen': p['thumbnail'],
            'imagenes': p['images'][:5],
            'calificacion': round(p['rating'], 1),
            'resenas': resenas,
            'vendidos': resenas * (3 + pseudo(p['id'], 9)),
            'envio': ENVIO.get(p['shippingInformation'], ''),
            'garantia': GARANTIA.get(p['warrantyInformation'], ''),
            'devoluciones': DEVOLUCION.get(p['returnPolicy'], ''),
            'etiquetas': p.get('tags', []),
        }

        def agregar(id_, nombre_, sku, codigo, precio_, anterior_, stock, destacado, social=None):
            s = slug(nombre_)
            while s in slugs:
                s += '-2'
            slugs.add(s)
            productos.append({
                **base,
                **(social or {}),
                'id': id_,
                'nombre': nombre_,
                'slug': s,
                'sku': sku,
                'codigoBarras': codigo,
                'precio': precio_,
                'precioAnterior': anterior_,
                'stock': stock,
                'destacado': destacado,
            })

        agregar(p['id'], nombre, p['sku'], p['meta'].get('barcode'), precio, anterior, base['stock'],
                p['rating'] >= 4.5 or pseudo(p['id'], 11) == 0)

        for i, (sufijo, factor) in enumerate(VARIANTES[GRUPO_VARIANTE[p['category']]], start=1):
            precio_v = a_pesos(p['price'] * factor)
            anterior_v = a_pesos(p['price'] * factor / (1 - descuento / 100)) if anterior else None
            # Ventas y reseñas propias: si fueran las del original, al ordenar
            # por vendidos o calificación las variantes saldrían todas juntas.
            parte = 0.12 + pseudo(siguiente_id, 60) / 100
            social = {
                'vendidos': int(base['vendidos'] * parte),
                'resenas': max(3, int(base['resenas'] * parte)),
                'calificacion': round(min(5, max(1, p['rating'] + (pseudo(siguiente_id, 9) - 4) / 10)), 1),
            }
            agregar(siguiente_id, f'{nombre} · {sufijo}', f'{p["sku"]}-V{i}', None, precio_v,
                    anterior_v if anterior_v and anterior_v > precio_v else None,
                    pseudo(siguiente_id, 60), False, social)
            siguiente_id += 1

    todo_a_diez(productos)

    salida_datos = {
        'aviso': 'Catálogo de demostración generado con datos de prueba de DummyJSON (https://dummyjson.com). '
                 'No son productos reales de la tienda. Ver datos/generar_catalogo_demo.py.',
        'categorias': categorias,
        'productos': productos,
    }
    with open(salida, 'w', encoding='utf-8', newline='\n') as f:
        json.dump(salida_datos, f, ensure_ascii=False, indent=1)
    print(f'{len(categorias)} categorías, {len(productos)} productos en {salida}')


if __name__ == '__main__':
    main(sys.argv[1], sys.argv[2])
