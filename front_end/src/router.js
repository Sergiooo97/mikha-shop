import { createRouter, createWebHistory } from 'vue-router'
import { sesion, cargarSesion, esAdmin, esPersonal } from './estado/sesion.js'

const routes = [
  {
    path: '/',
    component: () => import('./vistas/tienda/TiendaLayout.vue'),
    children: [
      { path: '', name: 'inicio', component: () => import('./vistas/tienda/Inicio.vue') },
      { path: 'catalogo/:categoria?', name: 'catalogo', component: () => import('./vistas/tienda/Catalogo.vue') },
      // La dirección se queda aunque cambie TIENDA_PRECIO_UNICO: es la que ya se compartió.
      { path: 'todo-a-10', name: 'todo-a-10', component: () => import('./vistas/tienda/TodoA10.vue') },
      { path: 'producto/:slug', name: 'producto', component: () => import('./vistas/tienda/Producto.vue') },
      { path: 'pagar', name: 'pagar', component: () => import('./vistas/tienda/Pagar.vue') },
      { path: 'pedido/:folio', name: 'confirmacion', component: () => import('./vistas/tienda/Confirmacion.vue') },
    ],
  },
  { path: '/acceso', name: 'acceso', component: () => import('./vistas/Acceso.vue') },
  { path: '/pos', name: 'pos', component: () => import('./vistas/pos/Pos.vue'), meta: { requiere: 'personal' } },
  // Pantalla completa para el celular, fuera del menú del panel.
  { path: '/registro', name: 'registro', component: () => import('./vistas/admin/Registro.vue'), meta: { requiere: 'admin' } },
  {
    path: '/admin',
    component: () => import('./vistas/admin/AdminLayout.vue'),
    meta: { requiere: 'admin' },
    children: [
      { path: '', name: 'admin', component: () => import('./vistas/admin/Resumen.vue') },
      { path: 'pedidos', name: 'admin-pedidos', component: () => import('./vistas/admin/Pedidos.vue') },
      { path: 'productos', name: 'admin-productos', component: () => import('./vistas/admin/Productos.vue') },
      { path: 'folios', name: 'admin-folios', component: () => import('./vistas/admin/Folios.vue') },
      { path: 'categorias', name: 'admin-categorias', component: () => import('./vistas/admin/Categorias.vue') },
      { path: 'envios', name: 'admin-envios', component: () => import('./vistas/admin/Envios.vue') },
      { path: 'usuarios', name: 'admin-usuarios', component: () => import('./vistas/admin/Usuarios.vue') },
    ],
  },
  { path: '/:ruta(.*)*', name: 'no-encontrado', component: () => import('./vistas/NoEncontrado.vue') },
]

export const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(to, from, guardado) {
    if (guardado) return guardado
    if (to.path === from.path) return false
    return { top: 0 }
  },
})

// La caja y el panel piden sesión; el resto de la tienda es público.
router.beforeEach(async (to) => {
  const requiere = to.matched.find((r) => r.meta.requiere)?.meta.requiere
  if (!requiere) return true

  if (!sesion.cargada) await cargarSesion()
  if (!sesion.usuario) return { name: 'acceso', query: { volver: to.fullPath } }
  if (requiere === 'admin' && !esAdmin()) return { name: 'pos' }
  if (requiere === 'personal' && !esPersonal()) return { name: 'acceso' }
  return true
})
